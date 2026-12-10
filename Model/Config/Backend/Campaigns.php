<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Model\Config\Backend;

use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\Exception\LocalizedException;

/**
 * Campaigns field (one row per campaign: merchant id + optional country), normalized and validated on save.
 *
 * Any invalid row rejects the whole save, so a typo never silently stops
 * sales from being tracked; the admin shows the error and keeps what was
 * stored before.
 */
class Campaigns extends ArraySerialized
{
    /**
     * Trims, lowercases the country, drops rows without merchant id, then validates.
     *
     * @return $this
     * @throws LocalizedException when a row is invalid; nothing is saved
     */
    public function beforeSave()
    {
        $rows = $this->getValue();
        if (is_string($rows) && $rows !== '') {
            // bin/magento config:set goes through this backend model too, with
            // the JSON a save from the admin would store: validate it the same way.
            try {
                $rows = json_decode($rows, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $e) {
                throw new LocalizedException(__('Campaigns must be a JSON object of rows.'), $e);
            }
        }
        $campaigns = [];
        $errors = [];

        foreach (is_array($rows) ? $rows : [] as $key => $row) {
            if (!is_array($row)) {
                // The "__empty" marker the dynamic-rows field posts when every row is removed.
                continue;
            }
            $merchantId = trim((string) ($row['merchant_id'] ?? ''));
            if ($merchantId === '') {
                continue;
            }
            $country = strtolower(trim((string) ($row['country'] ?? '')));

            // Merchant identifiers (comId) are numeric. The country is
            // optional - the tracking server can tell the campaign from the
            // merchant id alone - but when given it must be a 2-letter code.
            if (!preg_match('/^\d+$/D', $merchantId)) {
                $errors[] = __('"%1" is not a valid Merchant Identifier: digits only.', $merchantId);
            }
            if ($country !== '' && !preg_match('/^[a-z]{2}$/D', $country)) {
                $errors[] = __('"%1" is not a valid country: use its 2-letter code (fr, de...).', $country);
            }

            $campaigns[$key] = ['merchant_id' => $merchantId, 'country' => $country];
        }

        if ($errors) {
            throw new LocalizedException(__('%1', implode(' ', array_map('strval', $errors))));
        }

        $this->setValue($campaigns);

        return parent::beforeSave();
    }
}
