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

use KelkooGroup\SalesTracking\Model\ResourceModel\TrackedOrder;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Sends a placed order to Kelkoo Group: once per campaign server to server,
 * then hands it to the conversion tag.
 */
class SaleTracker
{
    /**
     * @param Config $config
     * @param TrackedOrder $trackedOrder
     * @param SaleBuilder $saleBuilder
     * @param ClickIdentifiers $clickIdentifiers
     * @param ServerToServerClient $client
     * @param ConversionRegistry $conversionRegistry
     */
    public function __construct(
        private readonly Config $config,
        private readonly TrackedOrder $trackedOrder,
        private readonly SaleBuilder $saleBuilder,
        private readonly ClickIdentifiers $clickIdentifiers,
        private readonly ServerToServerClient $client,
        private readonly ConversionRegistry $conversionRegistry
    ) {
    }

    /**
     * Tracks the order, unless tracking is off for its store or it was already tracked.
     *
     * The dedup row is written before anything is sent: a reload of the
     * success page, or a second success page request racing this one, must
     * not send the sale twice. The order's entity_id is the dedup key (never
     * reused); its increment_id is the orderId sent, being the order number
     * the customer and the merchant see.
     *
     * @param OrderInterface $order
     * @return void
     */
    public function track(OrderInterface $order): void
    {
        $storeId = $order->getStoreId() !== null ? (int) $order->getStoreId() : null;
        if (!$order->getEntityId() || !$this->config->isActive($storeId)) {
            return;
        }

        if (!$this->trackedOrder->markAsTrackedIfNew((int) $order->getEntityId())) {
            return;
        }

        $sale = $this->saleBuilder->build($order);
        $campaigns = $this->config->getCampaigns($storeId);
        $orderId = (string) $order->getIncrementId();
        // One saleId for every campaign's call: the tracking server uses it to
        // count the sale once. ks.js draws its own for the conversion tag.
        $saleId = $this->client->generateSaleId();
        $identifiers = $this->clickIdentifiers->get();

        foreach ($campaigns as $campaign) {
            $this->client->send($this->client->buildTrackingUrl([
                ...$identifiers,
                ...$sale,
                'orderId' => $orderId,
                'country' => $campaign['country'] ?? null,
                'merchantId' => $campaign['merchantId'],
                'saleId' => $saleId,
            ]));
        }

        $this->conversionRegistry->set(array_filter(
            array_merge($sale, [
                'merchantInfo' => $campaigns,
                'orderId' => $orderId,
            ]),
            static fn ($value): bool => $value !== null
        ));
    }
}
