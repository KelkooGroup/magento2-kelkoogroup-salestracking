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

use KelkooGroup\SalesTracking\Model\TrackingServer;
use PHPUnit\Framework\TestCase;

class TrackingServerTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv(TrackingServer::BASE_URL_ENV);
    }

    public function testProductionByDefault(): void
    {
        putenv(TrackingServer::BASE_URL_ENV);
        $server = new TrackingServer();

        $this->assertSame('https://s.kk-resources.com/leadtag.js', $server->getScriptUrl('leadtag.js'));
        $this->assertSame('https://s.kk-resources.com/ks.js', $server->getScriptUrl('ks.js'));
        $this->assertSame('https://s.kelkoogroup.net/st', $server->getSaleEndpoint());
    }

    public function testBaseUrlOverride(): void
    {
        putenv(TrackingServer::BASE_URL_ENV . '=https://tracking.example.test/');
        $server = new TrackingServer();

        $this->assertSame('https://tracking.example.test/assets/javascripts/ks.js', $server->getScriptUrl('ks.js'));
        $this->assertSame('https://tracking.example.test/st', $server->getSaleEndpoint());
    }
}
