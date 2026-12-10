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

use Magento\Cookie\Helper\Cookie;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;

/**
 * Module settings (Stores > Configuration > Kelkoo Group > Sales Tracking),
 * always read for a given store view: a multi-website install usually has
 * one merchant id per website, and an order must be sent with the campaigns
 * of the store it was placed on, not of the current request's store.
 */
class Config
{
    public const XML_PATH_ENABLED = 'kelkoogroup_salestracking/general/enabled';

    public const XML_PATH_CAMPAIGNS = 'kelkoogroup_salestracking/general/campaigns';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param Json $json
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Json $json
    ) {
    }

    /**
     * True when sales must be tracked on the store: enabled, with at least one campaign.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isActive(?int $storeId): bool
    {
        return $this->isEnabled($storeId) && $this->getCampaigns($storeId) !== [];
    }

    /**
     * Whether the "Enabled" switch is on for the store.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Whether Magento's Cookie Restriction Mode (Magento_Cookie's consent banner) is on for the store.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isCookieRestrictionModeEnabled(?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(
            Cookie::XML_PATH_COOKIE_RESTRICTION,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * The store's campaigns, as ks.js's merchantInfo entries ({country, merchantId}).
     *
     * The backend model (Model\Config\Backend\Campaigns) already dropped rows
     * without a merchant id and validated the rest on save; the checks here
     * only guard against a value written by hand (bin/magento config:set).
     * Country is left out when empty: the tracking server can tell the
     * campaign from the merchant id alone.
     *
     * @param int|null $storeId
     * @return array<int, array{country?: string, merchantId: string}>
     */
    public function getCampaigns(?int $storeId): array
    {
        $value = (string) $this->scopeConfig->getValue(
            self::XML_PATH_CAMPAIGNS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        if ($value === '') {
            return [];
        }

        try {
            $rows = $this->json->unserialize($value);
        } catch (\InvalidArgumentException $e) {
            return [];
        }

        $campaigns = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $merchantId = is_array($row) ? trim((string) ($row['merchant_id'] ?? '')) : '';
            if (!preg_match('/^\d+$/D', $merchantId)) {
                continue;
            }
            $country = strtolower(trim((string) ($row['country'] ?? '')));
            $campaigns[] = $country === ''
                ? ['merchantId' => $merchantId]
                : ['country' => $country, 'merchantId' => $merchantId];
        }

        return $campaigns;
    }
}
