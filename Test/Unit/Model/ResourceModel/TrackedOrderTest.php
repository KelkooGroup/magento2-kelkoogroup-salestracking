<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Test\Unit\Model\ResourceModel;

use KelkooGroup\SalesTracking\Model\ResourceModel\TrackedOrder;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;

class TrackedOrderTest extends TestCase
{
    /**
     * A TrackedOrder whose INSERT IGNORE reports $affectedRows.
     *
     * @param int $affectedRows
     * @return TrackedOrder
     */
    private function trackedOrder(int $affectedRows): TrackedOrder
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())->method('insertArray')
            ->willReturnCallback(function (...$args) use ($affectedRows): int {
                $this->assertSame(
                    [
                        'prefix_kelkoogroup_salestracking_tracked_order',
                        ['order_id'],
                        [[7]],
                        AdapterInterface::INSERT_IGNORE,
                    ],
                    $args
                );
                return $affectedRows;
            });
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnCallback(fn (string $table) => 'prefix_' . $table);

        return new TrackedOrder($resource);
    }

    public function testFirstCallerProceeds(): void
    {
        $this->assertTrue($this->trackedOrder(1)->markAsTrackedIfNew(7));
    }

    public function testAlreadyTrackedOrderIsSkipped(): void
    {
        $this->assertFalse($this->trackedOrder(0)->markAsTrackedIfNew(7));
    }
}
