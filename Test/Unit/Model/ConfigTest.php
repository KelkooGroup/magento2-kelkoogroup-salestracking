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

use KelkooGroup\SalesTracking\Model\Config;
use Magento\Cookie\Helper\Cookie;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    /**
     * Builds a Config reading the given values (path => value) for store 3.
     *
     * @param array<string, mixed> $values
     * @return Config
     */
    private function config(array $values): Config
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            fn (string $path, string $scope, $storeId) => $scope === ScopeInterface::SCOPE_STORE && $storeId === 3
                ? ($values[$path] ?? null)
                : null
        );
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            fn (string $path, string $scope, $storeId) => $scope === ScopeInterface::SCOPE_STORE && $storeId === 3
                && (bool) ($values[$path] ?? false)
        );

        return new Config($scopeConfig, new Json());
    }

    public function testCampaignsAreReadForTheGivenStoreAndEmptyCountryIsLeftOut(): void
    {
        $config = $this->config([
            Config::XML_PATH_ENABLED => '1',
            Config::XML_PATH_CAMPAIGNS => json_encode([
                '_1' => ['merchant_id' => '123', 'country' => 'fr'],
                '_2' => ['merchant_id' => '456', 'country' => ''],
            ]),
        ]);

        $this->assertSame(
            [['country' => 'fr', 'merchantId' => '123'], ['merchantId' => '456']],
            $config->getCampaigns(3)
        );
        $this->assertTrue($config->isActive(3));
        $this->assertSame([], $config->getCampaigns(4));
        $this->assertFalse($config->isActive(4));
    }

    public function testDisabledStoreIsNotActiveEvenWithCampaigns(): void
    {
        $config = $this->config([
            Config::XML_PATH_ENABLED => '0',
            Config::XML_PATH_CAMPAIGNS => json_encode(['_1' => ['merchant_id' => '123', 'country' => 'fr']]),
        ]);

        $this->assertFalse($config->isActive(3));
    }

    public function testCookieRestrictionModeIsReadForTheGivenStore(): void
    {
        $config = $this->config([Cookie::XML_PATH_COOKIE_RESTRICTION => '1']);

        $this->assertTrue($config->isCookieRestrictionModeEnabled(3));
        $this->assertFalse($config->isCookieRestrictionModeEnabled(4));
        $this->assertFalse($this->config([])->isCookieRestrictionModeEnabled(3));
    }

    public function testEnabledStoreWithoutCampaignIsNotActive(): void
    {
        $this->assertFalse($this->config([Config::XML_PATH_ENABLED => '1'])->isActive(3));
    }

    public function testHandWrittenInvalidValuesAreIgnored(): void
    {
        $this->assertSame([], $this->config([Config::XML_PATH_CAMPAIGNS => 'not json'])->getCampaigns(3));
        $this->assertSame(
            [['country' => 'de', 'merchantId' => '789']],
            $this->config([Config::XML_PATH_CAMPAIGNS => json_encode([
                ['merchant_id' => 'abc&comId=1'],
                'oops',
                ['merchant_id' => ' 789 ', 'country' => ' DE '],
            ])])->getCampaigns(3)
        );
    }
}
