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
 * JSON for the conversion tag and the basket of the server-to-server call.
 */
class JsonEncoder
{
    /**
     * JSON printed as is inside the conversion tag's inline <script>.
     *
     * Escapes < > & ' " as \uXXXX, so a product name holding "</script>"
     * can't close the tag and inject markup. Same value once parsed by the
     * browser.
     *
     * @param mixed $value
     * @return string
     */
    public function forInlineScript(mixed $value): string
    {
        return $this->encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /**
     * JSON with amounts written as typed (19.9, not 19.899999999999999).
     *
     * The json_encode() function follows the serialize_precision ini setting,
     * which many hosts set to 17; -1 is the shortest form that reads back as
     * the same float. The previous value is restored, so the rest of the request is
     * unaffected.
     *
     * @param mixed $value
     * @param int $flags
     * @return string
     */
    public function encode(mixed $value, int $flags = 0): string
    {
        // phpcs:disable Magento2.Functions.DiscouragedFunction -- no other way to set json_encode()'s float precision
        $serializePrecision = ini_get('serialize_precision');
        ini_set('serialize_precision', '-1');
        try {
            return json_encode($value, $flags | JSON_THROW_ON_ERROR);
        } finally {
            ini_set('serialize_precision', (string) $serializePrecision);
        }
        // phpcs:enable Magento2.Functions.DiscouragedFunction
    }
}
