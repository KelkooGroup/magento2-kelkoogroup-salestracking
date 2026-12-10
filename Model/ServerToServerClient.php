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

use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Psr\Log\LoggerInterface;

/**
 * The server-to-server copy of the sale, so it is still tracked when the
 * visitor's browser blocks the conversion tag.
 */
class ServerToServerClient
{
    /**
     * Bounded wait rather than a truly asynchronous call or a queue: a short
     * timeout keeps the order success page fast, with nothing to set up on
     * the merchant's side (no cron, no message queue consumer).
     */
    private const TIMEOUT_MS = 700;

    private const CONNECT_TIMEOUT_MS = 300;

    /**
     * @param TrackingServer $trackingServer
     * @param JsonEncoder $jsonEncoder
     * @param CurlFactory $curlFactory
     * @param RequestInterface $request
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly TrackingServer $trackingServer,
        private readonly JsonEncoder $jsonEncoder,
        private readonly CurlFactory $curlFactory,
        private readonly RequestInterface $request,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Builds the sale endpoint URL for one campaign.
     *
     * $params: orderId, country, merchantId, saleId, the fields of
     * SaleBuilder::build() (basket as an array, encoded here), kelkooId,
     * gclid, msclkid. Missing, null and empty values are left out.
     *
     * @param array $params
     * @return string
     */
    public function buildTrackingUrl(array $params): string
    {
        $query = [
            'country' => $params['country'] ?? null,
            'orderId' => $params['orderId'] ?? null,
            'comId' => $params['merchantId'] ?? null,
            'orderValue' => $params['orderValue'] ?? null,
            'productsInfos' => $this->encodeBasket($params['basket'] ?? []),
            'saleId' => $params['saleId'] ?? null,
            'currency' => $params['currency'] ?? null,
            'vatAmount' => $params['vatAmount'] ?? null,
            'shippingCost' => $params['shippingCost'] ?? null,
            'discountAmount' => $params['discountAmount'] ?? null,
            'coupon' => $params['coupon'] ?? null,
            'returningUser' => $params['returningUser'] ?? null,
            'kelkooId' => $params['kelkooId'] ?? null,
            'gclid' => $params['gclid'] ?? null,
            'msclkid' => $params['msclkid'] ?? null,
            'source' => 'serverToServer',
            'ecommercePlatform' => 'magento',
            'plgVersion' => Module::VERSION,
        ];

        $query = array_filter($query, static fn ($value): bool => $value !== null && $value !== '');

        return $this->trackingServer->getSaleEndpoint() . '?' . http_build_query($query);
    }

    /**
     * Base64 of the basket JSON, for the productsInfos parameter.
     *
     * Standard base64 alphabet, like ks.js's btoa(): the tracking server
     * rejects the URL-safe '-' and '_' and then drops the whole basket.
     * urlencode() although http_build_query() encodes it again: the tracking
     * server URL-decodes the parameter twice, which would otherwise turn a
     * '+' into a space.
     *
     * @param array $basket
     * @return string
     */
    public function encodeBasket(array $basket): string
    {
        return urlencode(base64_encode($this->jsonEncoder->encode($basket)));
    }

    /**
     * Sends the sale; never throws, so a tracking failure can't break the order success page.
     *
     * @param string $url
     * @return void
     */
    public function send(string $url): void
    {
        try {
            $curl = $this->curlFactory->create();
            $curl->setOption(CURLOPT_TIMEOUT_MS, self::TIMEOUT_MS);
            $curl->setOption(CURLOPT_CONNECTTIMEOUT_MS, self::CONNECT_TIMEOUT_MS);
            $curl->addHeader('Referer', (string) $this->request->getServer('HTTP_REFERER'));
            $curl->get($url);
        } catch (\Throwable $e) {
            $this->logger->warning('Kelkoo Group Sales Tracking: server-to-server call failed', [
                'exception' => $e,
            ]);
        }
    }

    /**
     * Random id shared by the server-to-server calls and the conversion tag of one sale, to deduplicate them.
     *
     * A float in [0, 1], the format ks.js generates when none is given.
     *
     * @return float
     */
    public function generateSaleId(): float
    {
        return random_int(0, PHP_INT_MAX) / PHP_INT_MAX;
    }
}
