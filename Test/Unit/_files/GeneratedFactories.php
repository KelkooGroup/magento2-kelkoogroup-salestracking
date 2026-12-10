<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace Magento\Framework\HTTP\Client;

/**
 * Stand-in for the factory Magento generates at runtime (generated/code):
 * unit tests run without a Magento instance, so without generated code.
 */
if (!class_exists(CurlFactory::class)) {
    // phpcs:ignore Magento2.Legacy.ClassReferencesInConfigurationFiles,PSR1.Classes.ClassDeclaration.MultipleClasses
    class CurlFactory
    {
        /**
         * Creates a Curl client.
         *
         * @param array $data
         * @return Curl
         */
        public function create(array $data = []): Curl
        {
            return new Curl();
        }
    }
}
