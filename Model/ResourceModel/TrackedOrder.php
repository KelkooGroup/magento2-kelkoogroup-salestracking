<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * One row per order already sent to Kelkoo Group.
 */
class TrackedOrder
{
    public const TABLE = 'kelkoogroup_salestracking_tracked_order';

    /**
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * Marks the order as tracked, unless it already was.
     *
     * INSERT IGNORE on the primary key rather than a SELECT then an INSERT:
     * when the success page is requested twice at once (double reload, two
     * tabs), only one request gets the row inserted, with no race window
     * between a check and a set.
     *
     * @param int $orderId the order's entity_id
     * @return bool true if this call newly tracked the order (proceed), false if it already was (skip)
     */
    public function markAsTrackedIfNew(int $orderId): bool
    {
        $connection = $this->resourceConnection->getConnection();

        $inserted = $connection->insertArray(
            $this->resourceConnection->getTableName(self::TABLE),
            ['order_id'],
            [[$orderId]],
            AdapterInterface::INSERT_IGNORE
        );

        return $inserted > 0;
    }
}
