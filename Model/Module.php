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
 * Module identity, sent as plgVersion with every sale.
 *
 * VERSION must match composer.json's "version" (CI's package job checks
 * both against the release tag): Magento only knows a composer-installed
 * module's version through composer, and a zip install has no composer
 * metadata at all, so the code carries its own copy.
 */
class Module
{
    public const NAME = 'KelkooGroup_SalesTracking';

    public const VERSION = '2.0.0';

    /**
     * The previous, hand-edited Kelkoo integration. Running both sends every sale twice.
     */
    public const LEGACY_MODULE_NAME = 'Kelkoo_Modulekelkoost';
}
