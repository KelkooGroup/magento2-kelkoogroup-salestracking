<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Test\Unit\Observer;

use KelkooGroup\SalesTracking\Model\SaleTracker;
use KelkooGroup\SalesTracking\Observer\TrackSaleOnSuccessPage;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class TrackSaleOnSuccessPageTest extends TestCase
{
    /**
     * The event of the success page, for $orderIds.
     *
     * @param mixed $orderIds
     * @return Observer
     */
    private function event(mixed $orderIds): Observer
    {
        return new Observer(['event' => new Event(['order_ids' => $orderIds])]);
    }

    public function testTracksEachOrderOfTheEvent(): void
    {
        $order = $this->createMock(OrderInterface::class);
        $repository = $this->createMock(OrderRepositoryInterface::class);
        $repository->expects($this->once())->method('get')->with(7)->willReturn($order);
        $tracker = $this->createMock(SaleTracker::class);
        $tracker->expects($this->once())->method('track')->with($order);

        (new TrackSaleOnSuccessPage($repository, $tracker, $this->createMock(LoggerInterface::class)))
            ->execute($this->event(['7', null]));
    }

    public function testNeverBreaksTheSuccessPage(): void
    {
        $repository = $this->createMock(OrderRepositoryInterface::class);
        $repository->method('get')->willThrowException(new \RuntimeException('database is gone'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        (new TrackSaleOnSuccessPage($repository, $this->createMock(SaleTracker::class), $logger))
            ->execute($this->event([7]));
    }

    public function testIgnoresAnEventWithoutOrderIds(): void
    {
        $tracker = $this->createMock(SaleTracker::class);
        $tracker->expects($this->never())->method('track');

        (new TrackSaleOnSuccessPage(
            $this->createMock(OrderRepositoryInterface::class),
            $tracker,
            $this->createMock(LoggerInterface::class)
        ))->execute($this->event(null));
    }
}
