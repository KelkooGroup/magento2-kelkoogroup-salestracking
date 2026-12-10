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

use KelkooGroup\SalesTracking\Model\Config;
use KelkooGroup\SalesTracking\Model\JsonEncoder;
use KelkooGroup\SalesTracking\Model\TrackingServer;
use KelkooGroup\SalesTracking\ViewModel\LeadTag;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class LeadTagTest extends TestCase
{
    use SecureHtmlRendererStub;

    protected function tearDown(): void
    {
        putenv(TrackingServer::BASE_URL_ENV);
    }

    /**
     * The lead tag of current store 5 (website 2), with tracking $active there or not.
     *
     * @param bool $active
     * @param bool $cookieRestriction whether Magento's Cookie Restriction Mode is on for store 5
     * @return LeadTag
     */
    private function leadTag(bool $active, bool $cookieRestriction = false): LeadTag
    {
        $config = $this->createMock(Config::class);
        $config->method('isActive')->willReturnCallback(fn (?int $storeId) => $active && $storeId === 5);
        $config->method('isCookieRestrictionModeEnabled')->willReturnCallback(
            fn (?int $storeId) => $cookieRestriction && $storeId === 5
        );
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn('5');
        $store->method('getWebsiteId')->willReturn('2');
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return new LeadTag(
            $config,
            new TrackingServer(),
            $storeManager,
            $this->secureHtmlRenderer(),
            new JsonEncoder()
        );
    }

    public function testRendersTheAsyncLeadTag(): void
    {
        putenv(TrackingServer::BASE_URL_ENV);

        $this->assertSame(
            '<script async="async" src="https://s.kk-resources.com/leadtag.js"></script>',
            $this->leadTag(true)->getHtml()
        );
    }

    public function testFollowsTheBaseUrlOverride(): void
    {
        putenv(TrackingServer::BASE_URL_ENV . '=https://tracking.example.test');

        $this->assertStringContainsString(
            'src="https://tracking.example.test/assets/javascripts/leadtag.js"',
            $this->leadTag(true)->getHtml()
        );
    }

    public function testNoLeadTagWhenTrackingIsOffForTheStore(): void
    {
        $this->assertSame('', $this->leadTag(false)->getHtml());
        $this->assertSame('', $this->leadTag(false, true)->getHtml());
        $this->assertSame([], $this->renderedTags);
    }

    public function testWaitsForCookieConsentWhenCookieRestrictionModeIsOn(): void
    {
        putenv(TrackingServer::BASE_URL_ENV);

        $html = $this->leadTag(true, true)->getHtml();

        $this->assertCount(1, $this->renderedTags);
        [$tag, $attributes, $content, $textContent] = $this->renderedTags[0];
        $this->assertSame('script', $tag);
        $this->assertSame([], $attributes, 'inline script, no src');
        $this->assertFalse($textContent);
        $this->assertStringNotContainsString('src=', $html);
        $this->assertStringEndsWith(
            '}("user_allowed_save_cookie", 2, "https:\/\/s.kk-resources.com\/leadtag.js"));' . "\n",
            $content
        );
        $this->assertStringContainsString("'user:allowed:save:cookie'", $content, 'Luma (jQuery) event');
        $this->assertStringContainsString("'user-allowed-save-cookie'", $content, 'Hyvä (window) event');
    }
}
