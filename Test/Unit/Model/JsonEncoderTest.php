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

use KelkooGroup\SalesTracking\Model\JsonEncoder;
use PHPUnit\Framework\TestCase;

class JsonEncoderTest extends TestCase
{
    public function testInlineScriptJsonCannotCloseTheScriptTag(): void
    {
        $basket = [['productname' => '</script><script>alert("x") & \'y\'</script>']];

        $json = (new JsonEncoder())->forInlineScript($basket);

        $this->assertStringNotContainsString('<', $json);
        $this->assertStringNotContainsString('>', $json);
        $this->assertStringNotContainsString('&', $json);
        $this->assertStringNotContainsString("'", $json);
        $this->assertSame($basket, json_decode($json, true));
    }

    public function testAmountsAreEncodedAsTypedWhateverSerializePrecision(): void
    {
        $serializePrecision = ini_get('serialize_precision');
        ini_set('serialize_precision', '17');

        try {
            $json = (new JsonEncoder())->forInlineScript(['orderValue' => 34.8, 'basket' => [['price' => 19.9]]]);
            $restored = ini_get('serialize_precision');
        } finally {
            ini_set('serialize_precision', (string) $serializePrecision);
        }

        $this->assertSame('{"orderValue":34.8,"basket":[{"price":19.9}]}', $json);
        $this->assertSame('17', $restored);
    }
}
