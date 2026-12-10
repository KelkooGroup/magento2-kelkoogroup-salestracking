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

use KelkooGroup\SalesTracking\Model\ClickIdentifiers;
use KelkooGroup\SalesTracking\Model\Config;
use KelkooGroup\SalesTracking\Model\ConversionRegistry;
use KelkooGroup\SalesTracking\Model\ResourceModel\TrackedOrder;
use KelkooGroup\SalesTracking\Model\SaleBuilder;
use KelkooGroup\SalesTracking\Model\SaleTracker;
use KelkooGroup\SalesTracking\Model\ServerToServerClient;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Sales\Api\Data\OrderInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SaleTrackerTest extends TestCase
{
    use OrderFixture;

    private const SALE = [
        'orderValue' => 34.8,
        'basket' => [['productid' => 'SKU-1', 'productname' => 'Shirt', 'price' => 34.8, 'quantity' => 1]],
        'currency' => 'EUR',
        'vatAmount' => 5.8,
        'shippingCost' => 0.0,
        'discountAmount' => 0.0,
        'coupon' => null,
        'returningUser' => null,
    ];

    /**
     * @var string[]
     */
    private array $sentUrls = [];

    /**
     * @var int[]
     */
    private array $trackedOrderIds = [];

    /**
     * @var ConversionRegistry
     */
    private ConversionRegistry $registry;

    /**
     * A tracker for store 1 with the given settings; dedup table and HTTP calls faked.
     *
     * @param bool $enabled
     * @param array<string, array{merchant_id: string, country: string}> $campaigns
     * @return SaleTracker
     */
    private function tracker(bool $enabled, array $campaigns): SaleTracker
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            fn ($path, $scope, $storeId) => $enabled && $storeId === 1
        );
        $scopeConfig->method('getValue')->willReturnCallback(
            fn ($path, $scope, $storeId) => $storeId === 1 ? json_encode($campaigns) : null
        );

        $trackedOrder = $this->createMock(TrackedOrder::class);
        $trackedOrder->method('markAsTrackedIfNew')->willReturnCallback(function (int $orderId): bool {
            if (in_array($orderId, $this->trackedOrderIds, true)) {
                return false;
            }
            $this->trackedOrderIds[] = $orderId;
            return true;
        });

        $saleBuilder = $this->createMock(SaleBuilder::class);
        $saleBuilder->method('build')->willReturn(self::SALE);

        $cookieManager = $this->createMock(CookieManagerInterface::class);
        $cookieManager->method('getCookie')->willReturnCallback(
            fn (string $name) => $name === 'kelkooId' ? 'kk-id' : null
        );

        /** @var ServerToServerClient&MockObject $client */
        $client = $this->getMockBuilder(ServerToServerClient::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['send', 'generateSaleId', 'buildTrackingUrl'])
            ->getMock();
        $client->method('generateSaleId')->willReturn(0.42);
        $client->method('buildTrackingUrl')->willReturnCallback(
            fn (array $params) => 'https://s.kelkoogroup.net/st?' . http_build_query(array_filter(
                $params,
                static fn ($value) => !is_array($value) && $value !== null
            ))
        );
        $client->method('send')->willReturnCallback(function (string $url): void {
            $this->sentUrls[] = $url;
        });

        $this->registry = new ConversionRegistry();

        return new SaleTracker(
            new Config($scopeConfig, new Json()),
            $trackedOrder,
            $saleBuilder,
            new ClickIdentifiers($cookieManager),
            $client,
            $this->registry
        );
    }

    /**
     * An order of store $storeId.
     *
     * @param int $storeId
     * @return OrderInterface
     */
    private function placedOrder(int $storeId = 1): OrderInterface
    {
        return $this->order(['entity_id' => 7, 'increment_id' => '000000123', 'store_id' => $storeId]);
    }

    public function testSendsOneCallPerCampaignWithOneSaleIdThenHandsTheSaleToTheConversionTag(): void
    {
        $this->tracker(true, [
            '_1' => ['merchant_id' => '123', 'country' => 'fr'],
            '_2' => ['merchant_id' => '456', 'country' => ''],
        ])->track($this->placedOrder());

        $this->assertCount(2, $this->sentUrls);
        parse_str((string) parse_url($this->sentUrls[0], PHP_URL_QUERY), $first);
        parse_str((string) parse_url($this->sentUrls[1], PHP_URL_QUERY), $second);
        $this->assertSame(['fr', '123', '000000123', '0.42', 'kk-id'], [
            $first['country'], $first['merchantId'], $first['orderId'], $first['saleId'], $first['kelkooId'],
        ]);
        $this->assertArrayNotHasKey('country', $second);
        $this->assertSame(['456', '0.42'], [$second['merchantId'], $second['saleId']]);
        $this->assertSame([7], $this->trackedOrderIds);

        $this->assertSame([
            'orderValue' => 34.8,
            'basket' => self::SALE['basket'],
            'currency' => 'EUR',
            'vatAmount' => 5.8,
            'shippingCost' => 0.0,
            'discountAmount' => 0.0,
            'merchantInfo' => [['country' => 'fr', 'merchantId' => '123'], ['merchantId' => '456']],
            'orderId' => '000000123',
        ], $this->registry->get());
    }

    public function testAnOrderIsOnlySentOnce(): void
    {
        $tracker = $this->tracker(true, ['_1' => ['merchant_id' => '123', 'country' => 'fr']]);

        $tracker->track($this->placedOrder());
        $this->registry->set([]);
        $tracker->track($this->placedOrder());

        $this->assertCount(1, $this->sentUrls);
        $this->assertSame([], $this->registry->get());
    }

    public function testNothingIsSentWhenDisabledForTheOrdersStore(): void
    {
        $this->tracker(false, ['_1' => ['merchant_id' => '123', 'country' => 'fr']])->track($this->placedOrder());

        $this->assertSame([], $this->sentUrls);
        $this->assertSame([], $this->trackedOrderIds);
        $this->assertNull($this->registry->get());
    }

    public function testNothingIsSentWithoutCampaignForTheOrdersStore(): void
    {
        $tracker = $this->tracker(true, ['_1' => ['merchant_id' => '123', 'country' => 'fr']]);

        $tracker->track($this->placedOrder(2));

        $this->assertSame([], $this->sentUrls);
        $this->assertSame([], $this->trackedOrderIds);
        $this->assertNull($this->registry->get());
    }
}
