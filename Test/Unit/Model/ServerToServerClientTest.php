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

use KelkooGroup\SalesTracking\Model\JsonEncoder;
use KelkooGroup\SalesTracking\Model\Module;
use KelkooGroup\SalesTracking\Model\ServerToServerClient;
use KelkooGroup\SalesTracking\Model\TrackingServer;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ServerToServerClientTest extends TestCase
{
    /**
     * @var Curl&MockObject
     */
    private Curl $curl;

    /**
     * @var LoggerInterface&MockObject
     */
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        putenv(TrackingServer::BASE_URL_ENV);
    }

    protected function tearDown(): void
    {
        putenv(TrackingServer::BASE_URL_ENV);
    }

    /**
     * The client under test, with a mocked curl and request.
     *
     * @return ServerToServerClient
     */
    private function client(): ServerToServerClient
    {
        $this->curl = $this->createMock(Curl::class);
        $curlFactory = $this->createMock(CurlFactory::class);
        $curlFactory->method('create')->willReturn($this->curl);
        $request = $this->createMock(HttpRequest::class);
        $request->method('getServer')->with('HTTP_REFERER')->willReturn('https://shop.example.test/checkout/');
        $this->logger = $this->createMock(LoggerInterface::class);

        return new ServerToServerClient(
            new TrackingServer(),
            new JsonEncoder(),
            $curlFactory,
            $request,
            $this->logger
        );
    }

    /**
     * The query parameters of $url.
     *
     * @param string $url
     * @return array<string, string>
     */
    private function params(string $url): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $params);

        return $params;
    }

    public function testBuildTrackingUrlContainsExpectedParamsInOrder(): void
    {
        $url = $this->client()->buildTrackingUrl([
            'orderId' => '000000123',
            'orderValue' => 45.6,
            'country' => 'fr',
            'merchantId' => '789',
            'basket' => [['productid' => '1', 'productname' => 'A', 'price' => 1.0, 'quantity' => 1]],
            'saleId' => 0.42,
            'currency' => 'EUR',
            'vatAmount' => 5.0,
            'shippingCost' => 0.0,
            'discountAmount' => 2.5,
            'coupon' => 'WELCOME10',
            'returningUser' => 'false',
            'kelkooId' => 'kk-id',
            'gclid' => null,
            'msclkid' => '',
        ]);

        $this->assertStringStartsWith('https://s.kelkoogroup.net/st?', $url);
        $params = $this->params($url);
        $this->assertSame([
            'country', 'orderId', 'comId', 'orderValue', 'productsInfos', 'saleId', 'currency', 'vatAmount',
            'shippingCost', 'discountAmount', 'coupon', 'returningUser', 'kelkooId', 'source', 'ecommercePlatform',
            'plgVersion',
        ], array_keys($params));
        $this->assertSame('fr', $params['country']);
        $this->assertSame('000000123', $params['orderId']);
        $this->assertSame('789', $params['comId']);
        $this->assertSame('45.6', $params['orderValue']);
        $this->assertSame('0.42', $params['saleId']);
        $this->assertSame('5', $params['vatAmount']);
        $this->assertSame('0', $params['shippingCost']);
        $this->assertSame('2.5', $params['discountAmount']);
        $this->assertSame('kk-id', $params['kelkooId']);
        $this->assertSame('serverToServer', $params['source']);
        $this->assertSame('magento', $params['ecommercePlatform']);
        $this->assertSame(Module::VERSION, $params['plgVersion']);
    }

    /**
     * Decodes productsInfos the way the tracking server does: URL-decodes the
     * query string twice, then a strict standard-alphabet base64 decode.
     * '?', '>' and '~' make base64_encode() emit '+' or '/' depending on
     * their offset - hence the three product ids of different lengths.
     */
    public function testServerDecodesBasketWhateverItsCharacters(): void
    {
        $client = $this->client();

        foreach (['R', 'RR', 'RRR'] as $productId) {
            foreach (['Jeans 42?', 'Cable USB > 2m', 'T-shirt ~ promo', 'Bol à café'] as $productName) {
                $basket = [['productid' => $productId, 'productname' => $productName, 'price' => 9.9, 'quantity' => 1]];

                $params = $this->params($client->buildTrackingUrl(['basket' => $basket]));
                $decoded = base64_decode(urldecode($params['productsInfos']), true);

                $this->assertNotFalse($decoded, "productsInfos for '$productName' is not standard base64");
                $this->assertSame($basket, json_decode($decoded, true));
            }
        }
    }

    public function testBasketAmountsAreEncodedAsTypedWhateverSerializePrecision(): void
    {
        $serializePrecision = ini_get('serialize_precision');
        ini_set('serialize_precision', '17');
        try {
            $params = $this->params($this->client()->buildTrackingUrl(['basket' => [['price' => 19.9]]]));
        } finally {
            ini_set('serialize_precision', (string) $serializePrecision);
        }

        $this->assertSame('[{"price":19.9}]', base64_decode(urldecode($params['productsInfos'])));
    }

    public function testBaseUrlOverrideRedirectsTheServerToServerCall(): void
    {
        putenv(TrackingServer::BASE_URL_ENV . '=https://tracking.example.test/');

        $this->assertStringStartsWith(
            'https://tracking.example.test/st?',
            $this->client()->buildTrackingUrl(['orderId' => '1', 'merchantId' => '789'])
        );
    }

    public function testSendUsesShortTimeoutsAndTheReferer(): void
    {
        $client = $this->client();
        $options = [];
        $this->curl->method('setOption')->willReturnCallback(
            function ($name, $value) use (&$options) {
                $options[$name] = $value;
            }
        );
        $this->curl->expects($this->once())->method('addHeader')
            ->with('Referer', 'https://shop.example.test/checkout/');
        $this->curl->expects($this->once())->method('get')->with('https://s.kelkoogroup.net/st?orderId=1');

        $client->send('https://s.kelkoogroup.net/st?orderId=1');

        $this->assertSame([CURLOPT_TIMEOUT_MS => 700, CURLOPT_CONNECTTIMEOUT_MS => 300], $options);
    }

    public function testSendNeverThrows(): void
    {
        $client = $this->client();
        $this->curl->method('get')->willThrowException(new \Exception('Operation timed out after 700 milliseconds'));
        $this->logger->expects($this->once())->method('warning');

        $client->send('https://s.kelkoogroup.net/st?orderId=1');
    }

    public function testGenerateSaleIdReturnsFloatBetweenZeroAndOne(): void
    {
        $saleId = $this->client()->generateSaleId();

        $this->assertGreaterThanOrEqual(0, $saleId);
        $this->assertLessThanOrEqual(1, $saleId);
    }
}
