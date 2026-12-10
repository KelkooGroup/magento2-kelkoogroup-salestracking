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
 * Hands the sale over from the success-page observer to the conversion tag block, within one request.
 *
 * Shared DI instance (Magento's default), so the observer and the
 * view model get the same object. Empty unless the observer tracked an
 * order during this very request: a reload of the success page renders no
 * conversion tag, the sale having already been sent.
 */
class ConversionRegistry
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $kkstrack = null;

    /**
     * Records the _kkstrack payload of the order tracked in this request.
     *
     * The one-page checkout success page shows one order, so the last one set wins.
     *
     * @param array $kkstrack
     * @return void
     */
    public function set(array $kkstrack): void
    {
        $this->kkstrack = $kkstrack;
    }

    /**
     * The _kkstrack payload to render, or null when nothing was tracked in this request.
     *
     * @return array<string, mixed>|null
     */
    public function get(): ?array
    {
        return $this->kkstrack;
    }
}
