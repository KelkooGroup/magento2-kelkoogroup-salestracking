<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Test\Unit\Model;

use KelkooGroup\SalesTracking\Model\SaleBuilder;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\TestCase;

class SaleBuilderTest extends TestCase
{
    use OrderFixture;

    /**
     * @var array<int, array{0: string, 1: mixed}>
     */
    private array $filters = [];

    /**
     * A SaleBuilder whose order repository finds $customerOrders orders for any customer.
     *
     * @param int $customerOrders
     * @return SaleBuilder
     */
    private function builder(int $customerOrders = 1): SaleBuilder
    {
        $this->filters = [];
        $searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('addFilter')->willReturnCallback(
            function (string $field, $value) use ($searchCriteriaBuilder) {
                $this->filters[] = [$field, $value];
                return $searchCriteriaBuilder;
            }
        );
        $searchCriteriaBuilder->method('setPageSize')->willReturnSelf();
        $searchCriteriaBuilder->method('create')->willReturn(new SearchCriteria());

        $result = $this->createMock(OrderSearchResultInterface::class);
        $result->method('getTotalCount')->willReturn($customerOrders);
        $repository = $this->createMock(OrderRepositoryInterface::class);
        $repository->method('getList')->willReturn($result);

        return new SaleBuilder($repository, $searchCriteriaBuilder);
    }

    public function testMapsASimpleOrder(): void
    {
        $order = $this->order([
            'grand_total' => '34.8000',
            'order_currency_code' => 'EUR',
            'tax_amount' => '5.8000',
            'shipping_incl_tax' => '4.9000',
            'discount_amount' => '-2.5000',
            'coupon_code' => 'WELCOME10',
            'customer_id' => 42,
            'customer_is_guest' => 0,
        ], [
            $this->item([
                'item_id' => 1, 'sku' => 'SKU-1', 'name' => 'Shirt', 'price_incl_tax' => '14.9500',
                'qty_ordered' => '2.0000',
            ]),
        ]);

        $this->assertSame([
            'orderValue' => 34.8,
            'basket' => [['productid' => 'SKU-1', 'productname' => 'Shirt', 'price' => 14.95, 'quantity' => 2]],
            'currency' => 'EUR',
            'vatAmount' => 5.8,
            'shippingCost' => 4.9,
            'discountAmount' => 2.5,
            'coupon' => 'WELCOME10',
            'returningUser' => 'false',
        ], $this->builder(1)->build($order));
        $this->assertSame([['customer_id', 42]], $this->filters);
    }

    public function testBasketKeepsConfigurableAndBundleParentsOnly(): void
    {
        $order = $this->order([], [
            $this->item([
                'item_id' => 1, 'sku' => 'TSHIRT-RED-M', 'name' => 'T-shirt', 'price_incl_tax' => 20,
                'qty_ordered' => 1,
            ]),
            $this->item([
                'item_id' => 2, 'parent_item_id' => 1, 'sku' => 'TSHIRT-RED-M', 'name' => 'T-shirt Red M',
                'price_incl_tax' => 0, 'qty_ordered' => 1,
            ]),
            $this->item([
                'item_id' => 3, 'sku' => 'BUNDLE', 'name' => 'Bundle', 'price_incl_tax' => 50, 'qty_ordered' => 3,
            ]),
            $this->item([
                'item_id' => 4, 'parent_item_id' => 3, 'sku' => 'PART', 'name' => 'Part', 'price_incl_tax' => 25,
                'qty_ordered' => 3,
            ]),
        ]);

        $basket = $this->builder()->build($order)['basket'];

        $this->assertSame(['TSHIRT-RED-M', 'BUNDLE'], array_column($basket, 'productid'));
        $this->assertSame([1, 3], array_column($basket, 'quantity'));
    }

    public function testUnitPriceFallsBackToRowTotalAndIsRounded(): void
    {
        $order = $this->order([], [
            $this->item([
                'sku' => 'A', 'name' => 'A', 'price_incl_tax' => null, 'row_total_incl_tax' => '10.0000',
                'qty_ordered' => '3.0000',
            ]),
            $this->item(['sku' => 'B', 'name' => 'B', 'price_incl_tax' => '19.8999', 'qty_ordered' => '1.0000']),
        ]);

        $this->assertSame([3.33, 19.9], array_column($this->builder()->build($order)['basket'], 'price'));
    }

    public function testReturningUser(): void
    {
        $customer = ['customer_id' => 42, 'customer_is_guest' => 0];

        $this->assertSame('true', $this->builder(3)->build($this->order($customer))['returningUser']);
        $this->assertSame('false', $this->builder(1)->build($this->order($customer))['returningUser']);
    }

    public function testGuestCheckoutSendsNoReturningUser(): void
    {
        $builder = $this->builder(5);

        $guest = $this->order(['customer_id' => null, 'customer_is_guest' => 1]);
        $guestWithCustomerId = $this->order(['customer_id' => 42, 'customer_is_guest' => 1]);

        $this->assertNull($builder->build($guest)['returningUser']);
        $this->assertNull($builder->build($guestWithCustomerId)['returningUser']);
        $this->assertSame([], $this->filters);
    }

    public function testNoCouponIsNull(): void
    {
        $this->assertNull($this->builder()->build($this->order(['coupon_code' => null]))['coupon']);
        $this->assertNull($this->builder()->build($this->order(['coupon_code' => '']))['coupon']);
    }

    public function testAmountsAreRoundedToTheCent(): void
    {
        $sale = $this->builder()->build($this->order([
            'grand_total' => '50.3049',
            'tax_amount' => '8.3851',
            'shipping_incl_tax' => '0.0000',
            'discount_amount' => '0.0000',
        ]));

        $this->assertSame(50.3, $sale['orderValue']);
        $this->assertSame(8.39, $sale['vatAmount']);
        $this->assertSame(0.0, $sale['shippingCost']);
        $this->assertSame(0.0, $sale['discountAmount']);
    }
}
