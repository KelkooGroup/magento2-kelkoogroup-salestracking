<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Test\Unit\ViewModel;

use KelkooGroup\SalesTracking\Model\ConversionRegistry;
use KelkooGroup\SalesTracking\Model\JsonEncoder;
use KelkooGroup\SalesTracking\Model\TrackingServer;
use KelkooGroup\SalesTracking\ViewModel\ConversionTag;
use PHPUnit\Framework\TestCase;

class ConversionTagTest extends TestCase
{
    use SecureHtmlRendererStub;

    protected function setUp(): void
    {
        putenv(TrackingServer::BASE_URL_ENV);
    }

    /**
     * The conversion tag, after the observer tracked $kkstrack (or nothing).
     *
     * @param array<string, mixed>|null $kkstrack
     * @return ConversionTag
     */
    private function conversionTag(?array $kkstrack): ConversionTag
    {
        $registry = new ConversionRegistry();
        if ($kkstrack !== null) {
            $registry->set($kkstrack);
        }

        return new ConversionTag($registry, new JsonEncoder(), new TrackingServer(), $this->secureHtmlRenderer());
    }

    public function testRendersKkstrackAndLoadsKsJsThroughTheCspAwareRenderer(): void
    {
        $kkstrack = [
            'orderValue' => 34.8,
            'merchantInfo' => [['country' => 'fr', 'merchantId' => '123']],
            'orderId' => '000000123',
        ];

        $html = $this->conversionTag($kkstrack)->getHtml();

        $this->assertCount(1, $this->renderedTags);
        [$tag, $attributes, $content, $textContent] = $this->renderedTags[0];
        $this->assertSame('script', $tag);
        $this->assertSame(['type' => 'text/javascript'], $attributes);
        $this->assertFalse($textContent);
        $this->assertStringContainsString(
            'window._kkstrack = {"orderValue":34.8,"merchantInfo":[{"country":"fr","merchantId":"123"}],'
            . '"orderId":"000000123"};',
            $content
        );
        $this->assertStringContainsString('s.src = "https:\/\/s.kk-resources.com\/ks.js";', $content);
        $this->assertStringContainsString('s.async = true;', $content);
        $this->assertStringStartsWith('<script', $html);
    }

    public function testAProductNameCannotCloseTheScriptTag(): void
    {
        $html = $this->conversionTag([
            'basket' => [['productname' => '</script><script>alert(1)</script>']],
        ])->getHtml();

        $this->assertSame(1, substr_count($html, '</script>'));
        $this->assertStringContainsString('"productname":"\\u003C\\/script\\u003E', $html);
    }

    public function testNothingRenderedWhenNoSaleWasTrackedInThisRequest(): void
    {
        $this->assertSame('', $this->conversionTag(null)->getHtml());
    }
}
