<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Test\Unit\Model\Config\Backend;

use KelkooGroup\SalesTracking\Model\Config\Backend\Campaigns;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

class CampaignsTest extends TestCase
{
    /**
     * The backend model with $value posted.
     *
     * @param mixed $value
     * @return Campaigns
     */
    private function backend(mixed $value): Campaigns
    {
        $context = $this->createMock(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createMock(ManagerInterface::class));

        $backend = new Campaigns(
            $context,
            $this->createMock(Registry::class),
            $this->createMock(ScopeConfigInterface::class),
            $this->createMock(TypeListInterface::class),
            null,
            null,
            [],
            new Json()
        );
        $backend->setValue($value);

        return $backend;
    }

    public function testRowsAreNormalizedAndRowsWithoutMerchantIdDropped(): void
    {
        $backend = $this->backend([
            '_1' => ['merchant_id' => ' 123 ', 'country' => ' FR '],
            '_2' => ['merchant_id' => '456', 'country' => ''],
            '_3' => ['merchant_id' => '  ', 'country' => 'de'],
            '__empty' => '',
        ]);

        $backend->beforeSave();

        $this->assertSame(
            '{"_1":{"merchant_id":"123","country":"fr"},"_2":{"merchant_id":"456","country":""}}',
            $backend->getValue()
        );
    }

    public function testRemovingEveryRowStoresAnEmptyList(): void
    {
        $backend = $this->backend(['__empty' => '']);

        $backend->beforeSave();

        $this->assertSame('[]', $backend->getValue());
    }

    public function testInvalidRowsRejectTheWholeSave(): void
    {
        $backend = $this->backend([
            '_1' => ['merchant_id' => '123', 'country' => 'france'],
            '_2' => ['merchant_id' => '<b>abc</b>', 'country' => 'de'],
        ]);

        try {
            $backend->beforeSave();
            $this->fail('Invalid campaigns were accepted');
        } catch (LocalizedException $e) {
            $this->assertStringContainsString('"france" is not a valid country', $e->getMessage());
            $this->assertStringContainsString('"<b>abc</b>" is not a valid Merchant Identifier', $e->getMessage());
        }
    }

    public function testJsonFromConfigSetIsValidatedToo(): void
    {
        $backend = $this->backend('{"_1":{"merchant_id":"123456789","country":"FR"}}');
        $backend->beforeSave();
        $this->assertSame('{"_1":{"merchant_id":"123456789","country":"fr"}}', $backend->getValue());

        $this->expectException(LocalizedException::class);
        $this->backend('{"_1":{"merchant_id":"12a","country":"fr"}}')->beforeSave();
    }

    public function testInvalidJsonIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->backend('not json')->beforeSave();
    }
}
