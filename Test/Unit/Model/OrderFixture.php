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

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use PHPUnit\Framework\TestCase;

/**
 * Builds order and order item mocks from plain arrays.
 */
trait OrderFixture
{
    /**
     * An order mock answering $data's getters (snake_case keys), with $items.
     *
     * @param array<string, mixed> $data
     * @param OrderItemInterface[] $items
     * @return OrderInterface
     */
    private function order(array $data, array $items = []): OrderInterface
    {
        /** @var TestCase $this */
        $order = $this->createMock(OrderInterface::class);
        $data += ['items' => $items];
        foreach ($data as $key => $value) {
            $order->method('get' . str_replace('_', '', ucwords($key, '_')))->willReturn($value);
        }

        return $order;
    }

    /**
     * An order item mock answering $data's getters (snake_case keys).
     *
     * @param array<string, mixed> $data
     * @return OrderItemInterface
     */
    private function item(array $data): OrderItemInterface
    {
        /** @var TestCase $this */
        $item = $this->createMock(OrderItemInterface::class);
        foreach ($data as $key => $value) {
            $item->method('get' . str_replace('_', '', ucwords($key, '_')))->willReturn($value);
        }

        return $item;
    }
}
