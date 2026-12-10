<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Maps a Magento order to a KST sale.
 */
class SaleBuilder
{
    /**
     * @param OrderRepositoryInterface $orderRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     */
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
    }

    /**
     * The sale fields shared by the conversion tag's _kkstrack and the server-to-server call.
     *
     * Keys are the KST field names. Amounts are in the order's currency, tax
     * included like orderValue (the grand total the customer paid).
     * coupon/returningUser are null when there is nothing to send.
     *
     * @param OrderInterface $order
     * @return array{
     *     orderValue: float,
     *     basket: array<int, array{productid: string, productname: string, price: float, quantity: int}>,
     *     currency: ?string,
     *     vatAmount: float,
     *     shippingCost: float,
     *     discountAmount: float,
     *     coupon: ?string,
     *     returningUser: ?string
     * }
     */
    public function build(OrderInterface $order): array
    {
        $coupon = (string) $order->getCouponCode();

        return [
            'orderValue' => $this->amount($order->getGrandTotal()),
            'basket' => $this->buildBasket($order),
            'currency' => $order->getOrderCurrencyCode() ?: null,
            'vatAmount' => $this->amount($order->getTaxAmount()),
            'shippingCost' => $this->amount($order->getShippingInclTax()),
            // Magento stores discounts as negative amounts.
            'discountAmount' => abs($this->amount($order->getDiscountAmount())),
            'coupon' => $coupon !== '' ? $coupon : null,
            'returningUser' => $this->isReturningCustomer($order),
        ];
    }

    /**
     * One line per product the customer picked, in the current basket shape (productid/productname/price/quantity).
     *
     * Child items (the simple product behind a configurable, the parts of a
     * bundle) are skipped, like Order::getAllVisibleItems() does: their
     * parent line already carries the name, price and quantity the customer
     * saw. productid is the SKU - for a configurable, Magento stores the
     * chosen variant's SKU on the parent line.
     *
     * @param OrderInterface $order
     * @return array<int, array{productid: string, productname: string, price: float, quantity: int}>
     */
    public function buildBasket(OrderInterface $order): array
    {
        $basket = [];

        foreach ($order->getItems() ?? [] as $item) {
            if ($item->getParentItemId() || $item->getParentItem()) {
                continue;
            }

            $basket[] = [
                'productid' => (string) $item->getSku(),
                'productname' => (string) $item->getName(),
                'price' => $this->unitPrice($item),
                'quantity' => (int) $item->getQtyOrdered(),
            ];
        }

        return $basket;
    }

    /**
     * Unit price, tax included, falling back to the row total when price_incl_tax isn't filled in.
     *
     * @param OrderItemInterface $item
     * @return float
     */
    private function unitPrice(OrderItemInterface $item): float
    {
        if ($item->getPriceInclTax() !== null) {
            return $this->amount($item->getPriceInclTax());
        }

        $quantity = (float) $item->getQtyOrdered();

        return $quantity > 0 ? $this->amount((float) $item->getRowTotalInclTax() / $quantity) : 0.0;
    }

    /**
     * Value 'true'/'false' as ks.js expects, or null for guest checkouts, which can't be told apart.
     *
     * The order being tracked is already saved, hence "more than one".
     *
     * @param OrderInterface $order
     * @return string|null
     */
    private function isReturningCustomer(OrderInterface $order): ?string
    {
        $customerId = (int) $order->getCustomerId();
        if ($order->getCustomerIsGuest() || $customerId === 0) {
            return null;
        }

        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter(OrderInterface::CUSTOMER_ID, $customerId)
            ->setPageSize(2)
            ->create();

        return $this->orderRepository->getList($searchCriteria)->getTotalCount() > 1 ? 'true' : 'false';
    }

    /**
     * Amount rounded to the cent; Magento keeps 4 decimals.
     *
     * @param mixed $value
     * @return float
     */
    private function amount(mixed $value): float
    {
        return round((float) $value, 2);
    }
}
