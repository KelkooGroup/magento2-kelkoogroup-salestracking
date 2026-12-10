<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Test\Unit\Model;

use KelkooGroup\SalesTracking\Model\ClickIdentifiers;
use Magento\Framework\Stdlib\CookieManagerInterface;
use PHPUnit\Framework\TestCase;

class ClickIdentifiersTest extends TestCase
{
    public function testReadsTheLeadTagCookies(): void
    {
        $cookieManager = $this->createMock(CookieManagerInterface::class);
        $cookieManager->method('getCookie')->willReturnCallback(fn (string $name) => [
            'kelkooId' => 'kk-123.abc',
            'kk_gclid' => 'Cj0KCQ_gclid',
            'kk_msclkid' => 'bad&comId=999',
        ][$name] ?? null);

        $this->assertSame(
            ['kelkooId' => 'kk-123.abc', 'gclid' => 'Cj0KCQ_gclid', 'msclkid' => null],
            (new ClickIdentifiers($cookieManager))->get()
        );
    }

    public function testSanitizeRejectsInjectionAttempts(): void
    {
        $identifiers = new ClickIdentifiers($this->createMock(CookieManagerInterface::class));

        $this->assertSame('abc123-def.456', $identifiers->sanitize('abc123-def.456'));
        $this->assertSame('0', $identifiers->sanitize('0'));
        $this->assertNull($identifiers->sanitize('abc&comId=999'));
        $this->assertNull($identifiers->sanitize("abc\n"));
        $this->assertNull($identifiers->sanitize('<script>'));
        $this->assertNull($identifiers->sanitize(null));
        $this->assertNull($identifiers->sanitize(''));
    }
}
