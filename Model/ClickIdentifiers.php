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

use Magento\Framework\Stdlib\CookieManagerInterface;

/**
 * Kelkoo, Google and Microsoft click ids, for the server-to-server call.
 *
 * No capture of our own: the lead tag (leadtag.js) already stores them in
 * first-party cookies when the visitor lands from a Kelkoo link, and the
 * conversion tag reads the same cookies client-side.
 */
class ClickIdentifiers
{
    /**
     * Cookie written by the lead tag => parameter of the sale endpoint.
     */
    private const COOKIES = [
        'kelkooId' => 'kelkooId',
        'kk_gclid' => 'gclid',
        'kk_msclkid' => 'msclkid',
    ];

    /**
     * @param CookieManagerInterface $cookieManager
     */
    public function __construct(
        private readonly CookieManagerInterface $cookieManager
    ) {
    }

    /**
     * The click ids of the current visitor, null when absent or invalid.
     *
     * @return array{kelkooId: ?string, gclid: ?string, msclkid: ?string}
     */
    public function get(): array
    {
        $identifiers = [];
        foreach (self::COOKIES as $cookie => $param) {
            $identifiers[$param] = $this->sanitize($this->cookieManager->getCookie($cookie));
        }

        return $identifiers;
    }

    /**
     * Rejects anything that isn't a plausible click id.
     *
     * Cookies are visitor-controlled and the value ends up in the tracking
     * request's query string: nothing that could inject extra parameters
     * (D: a trailing newline is rejected too).
     *
     * @param mixed $value
     * @return string|null
     */
    public function sanitize(mixed $value): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        return preg_match('/^[\w.-]+$/D', $value) ? $value : null;
    }
}
