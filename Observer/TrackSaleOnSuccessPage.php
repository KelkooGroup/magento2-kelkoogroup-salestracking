<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Observer;

use KelkooGroup\SalesTracking\Model\SaleTracker;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Tracks the order(s) shown on the one-page checkout success page.
 *
 * checkout_onepage_controller_success_action is dispatched by the success
 * controller before the page is rendered, so the conversion tag block,
 * rendered afterwards in the same request, finds the sale in
 * ConversionRegistry. Same event Magento's own Google Analytics module uses.
 */
class TrackSaleOnSuccessPage implements ObserverInterface
{
    /**
     * @param OrderRepositoryInterface $orderRepository
     * @param SaleTracker $saleTracker
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly SaleTracker $saleTracker,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Never throws: a tracking failure must not break the order success page.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $orderIds = $observer->getEvent()->getData('order_ids');

        foreach (is_array($orderIds) ? $orderIds : [] as $orderId) {
            if (!$orderId) {
                continue;
            }
            try {
                $this->saleTracker->track($this->orderRepository->get((int) $orderId));
            } catch (\Throwable $e) {
                $this->logger->error('Kelkoo Group Sales Tracking: could not track order ' . $orderId, [
                    'exception' => $e,
                ]);
            }
        }
    }
}
