<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Block\Adminhtml\System\Config;

use KelkooGroup\SalesTracking\Model\Module;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Module\Manager as ModuleManager;

/**
 * Warns, on the settings page, when the previous Kelkoo integration is still enabled.
 *
 * That module (Kelkoo_Modulekelkoost, installed by hand in app/code) prints
 * its own conversion tag on the success page: with both enabled, every sale
 * is sent twice. Renders nothing otherwise.
 */
class LegacyModuleWarning extends Field
{
    /**
     * @param Context $context
     * @param ModuleManager $moduleManager
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly ModuleManager $moduleManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * The warning row, or '' when the legacy module isn't enabled.
     *
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element)
    {
        if (!$this->moduleManager->isEnabled(Module::LEGACY_MODULE_NAME)) {
            return '';
        }

        $message = __(
            'The previous Kelkoo integration (module %1) is still enabled: every sale is sent twice. '
            . 'Disable and remove it: bin/magento module:disable %1, delete app/code/Kelkoo/Modulekelkoost, '
            . 'then run bin/magento setup:upgrade.',
            Module::LEGACY_MODULE_NAME
        );

        return '<tr id="row_' . $this->escapeHtmlAttr($element->getHtmlId()) . '"><td colspan="4">'
            . '<div class="message message-warning">' . $this->escapeHtml($message) . '</div>'
            . '</td></tr>';
    }
}
