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

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;

/**
 * Campaigns field: one row per Kelkoo Group campaign, added and removed in the page.
 */
class Campaigns extends AbstractFieldArray
{
    /**
     * Declares the columns of a row.
     *
     * @return void
     */
    protected function _prepareToRender()
    {
        $this->addColumn('merchant_id', [
            'label' => __('Merchant Identifier'),
            'class' => 'required-entry validate-digits',
        ]);
        $this->addColumn('country', [
            'label' => __('Country'),
            'class' => 'validate-length maximum-length-2',
            'style' => 'width:60px',
        ]);
        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add Campaign');
    }
}
