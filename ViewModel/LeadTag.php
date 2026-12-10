<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\ViewModel;

use KelkooGroup\SalesTracking\Model\Config;
use KelkooGroup\SalesTracking\Model\JsonEncoder;
use KelkooGroup\SalesTracking\Model\TrackingServer;
use Magento\Cookie\Helper\Cookie;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Lead tag, in the <head> of every storefront page.
 *
 * Nothing visitor-specific in its output, so pages stay full-page-cacheable.
 * leadtag.js itself stores the click ids (kk, gclid, msclkid) in
 * first-party cookies when the visitor lands from a Kelkoo link, so it must
 * not run before the visitor consents:
 * - with Magento's Cookie Restriction Mode on, an inline loader adds
 *   leadtag.js only once the visitor has accepted cookies for this website,
 *   right away on later pages, or as soon as they click "Allow Cookies" -
 *   on the landing page itself, the only one whose URL holds the kk param;
 * - with it off, the merchant's consent management platform (CMP) blocks
 *   the plain leadtag.js <script> by its URL until consent.
 */
class LeadTag implements ArgumentInterface
{
    /**
     * Loader used with Cookie Restriction Mode on, called with the consent
     * cookie's name, the website id and leadtag.js's URL.
     *
     * The consent cookie is Magento_Cookie's user_allowed_save_cookie, a
     * URL-encoded JSON object of the website ids the visitor accepted
     * cookies for ({"1":1}). Consent given on the page is announced by
     * Magento_Cookie/js/notices.js (Luma) as the jQuery document event
     * user:allowed:save:cookie - a jQuery-only event, hence the listener
     * through RequireJS, only when RequireJS is there - and by Hyvä's
     * Magento_Cookie notices template as the window event
     * user-allowed-save-cookie. Either way the cookie is checked again, and
     * leadtag.js is added at most once.
     */
    private const LOADER = <<<'JS'
(function (cookieName, websiteId, src) {
    'use strict';
    var loaded = false;

    function consentGiven() {
        var match = document.cookie.match('(?:^|;\\s*)' + cookieName + '=([^;]*)');
        try {
            return !!match && !!JSON.parse(decodeURIComponent(match[1]))[websiteId];
        } catch (e) {
            return false;
        }
    }

    function load() {
        var script;
        if (loaded || !consentGiven()) {
            return;
        }
        loaded = true;
        script = document.createElement('script');
        script.async = true;
        script.src = src;
        document.head.appendChild(script);
    }

    function listenToLuma() {
        if (typeof window.require !== 'function') {
            return false;
        }
        window.require(['jquery'], function ($) {
            $(document).on('user:allowed:save:cookie', load);
        }, function () {});
        return true;
    }

    load();
    if (!loaded) {
        window.addEventListener('user-allowed-save-cookie', load);
        if (!listenToLuma()) {
            document.addEventListener('DOMContentLoaded', listenToLuma);
        }
    }
}
JS;

    /**
     * @param Config $config
     * @param TrackingServer $trackingServer
     * @param StoreManagerInterface $storeManager
     * @param SecureHtmlRenderer $secureHtmlRenderer
     * @param JsonEncoder $jsonEncoder
     */
    public function __construct(
        private readonly Config $config,
        private readonly TrackingServer $trackingServer,
        private readonly StoreManagerInterface $storeManager,
        private readonly SecureHtmlRenderer $secureHtmlRenderer,
        private readonly JsonEncoder $jsonEncoder
    ) {
    }

    /**
     * The lead tag's <script>, or '' when tracking is off for the current store.
     *
     * @return string
     */
    public function getHtml(): string
    {
        $store = $this->storeManager->getStore();
        $storeId = (int) $store->getId();
        if (!$this->config->isActive($storeId)) {
            return '';
        }

        $src = $this->trackingServer->getScriptUrl('leadtag.js');
        if (!$this->config->isCookieRestrictionModeEnabled($storeId)) {
            return $this->secureHtmlRenderer->renderTag('script', ['async' => 'async', 'src' => $src], null, false);
        }

        $loader = self::LOADER . '(' . implode(', ', [
            $this->jsonEncoder->forInlineScript(Cookie::IS_USER_ALLOWED_SAVE_COOKIE),
            $this->jsonEncoder->forInlineScript((int) $store->getWebsiteId()),
            $this->jsonEncoder->forInlineScript($src),
        ]) . "));\n";

        return $this->secureHtmlRenderer->renderTag('script', [], $loader, false);
    }
}
