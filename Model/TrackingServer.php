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

/**
 * Where the tags are loaded from and where the server-to-server call goes.
 */
class TrackingServer
{
    /**
     * Unset on merchant shops, so they always hit production. Kelkoo Group's
     * test shops set it to send the tags and the server-to-server call to a
     * non-production tracking server, which serves the same scripts under
     * /assets/javascripts.
     */
    public const BASE_URL_ENV = 'KELKOOGROUP_SALESTRACKING_BASE_URL';

    private const SCRIPT_BASE_URL = 'https://s.kk-resources.com/';

    private const TRACKING_BASE_URL = 'https://s.kelkoogroup.net';

    /**
     * URL of a tracking script (leadtag.js, ks.js).
     *
     * @param string $script
     * @return string
     */
    public function getScriptUrl(string $script): string
    {
        $baseUrl = $this->getBaseUrlOverride();

        return $baseUrl !== null
            ? $baseUrl . '/assets/javascripts/' . $script
            : self::SCRIPT_BASE_URL . $script;
    }

    /**
     * URL of the sale endpoint the server-to-server call hits.
     *
     * @return string
     */
    public function getSaleEndpoint(): string
    {
        return ($this->getBaseUrlOverride() ?? self::TRACKING_BASE_URL) . '/st';
    }

    /**
     * The override, without trailing slash, or null on merchant shops.
     *
     * @return string|null
     */
    private function getBaseUrlOverride(): ?string
    {
        // An environment variable rather than a setting: a merchant can't
        // point their shop at a test server by mistake from the admin.
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $baseUrl = getenv(self::BASE_URL_ENV);

        return is_string($baseUrl) && $baseUrl !== '' ? rtrim($baseUrl, '/') : null;
    }
}
