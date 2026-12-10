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

use KelkooGroup\SalesTracking\Model\ConversionRegistry;
use KelkooGroup\SalesTracking\Model\JsonEncoder;
use KelkooGroup\SalesTracking\Model\TrackingServer;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * Conversion tag (ks.js), on the order success page.
 *
 * Plain inline <script>, no RequireJS or Knockout, so it works the same on
 * Luma and Hyvä themes. Rendered through SecureHtmlRenderer so Magento's
 * Content Security Policy allows the inline script (it gets whitelisted by
 * hash).
 */
class ConversionTag implements ArgumentInterface
{
    /**
     * @param ConversionRegistry $conversionRegistry
     * @param JsonEncoder $jsonEncoder
     * @param TrackingServer $trackingServer
     * @param SecureHtmlRenderer $secureHtmlRenderer
     */
    public function __construct(
        private readonly ConversionRegistry $conversionRegistry,
        private readonly JsonEncoder $jsonEncoder,
        private readonly TrackingServer $trackingServer,
        private readonly SecureHtmlRenderer $secureHtmlRenderer
    ) {
    }

    /**
     * The conversion tag, or '' when no sale was tracked in this request (tracking off, or a reload).
     *
     * @return string
     */
    public function getHtml(): string
    {
        $kkstrack = $this->conversionRegistry->get();
        if ($kkstrack === null) {
            return '';
        }

        $script = 'window._kkstrack = ' . $this->jsonEncoder->forInlineScript($kkstrack) . ";\n"
            . "(function () {\n"
            . "    var s = document.createElement('script');\n"
            . "    s.type = 'text/javascript';\n"
            . "    s.async = true;\n"
            . '    s.src = ' . $this->jsonEncoder->forInlineScript($this->trackingServer->getScriptUrl('ks.js'))
            . ";\n"
            . "    var x = document.getElementsByTagName('script')[0];\n"
            . "    x.parentNode.insertBefore(s, x);\n"
            . "})();\n";

        return $this->secureHtmlRenderer->renderTag('script', ['type' => 'text/javascript'], $script, false);
    }
}
