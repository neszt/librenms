<?php

namespace LibreNMS\Tests\Unit;

use App\Facades\LibrenmsConfig;
use App\Models\Device;
use LibreNMS\Modules\Core;
use LibreNMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class TinycontrolDetectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Preserve the real ordering: ServersCheck precedes Tinycontrol.
        LibrenmsConfig::set('os', collect(LibrenmsConfig::get('os'))->only(['controlbox', 'serverscheck', 'tinycontrol-lc2'])->all());
    }

    #[DataProvider('identityProvider')]
    public function testSharedEnterpriseIdentities(string $oid, string $description, string $expected): void
    {
        $device = new Device(['sysObjectID' => $oid, 'sysDescr' => $description]);
        $this->assertSame($expected, Core::detectOS($device, false));
    }

    public static function identityProvider(): array
    {
        return [
            'captured HOME318' => ['.1.3.6.1.4.1.17095', '3.18', 'tinycontrol-lc2'],
            'documented HOME313' => ['.1.3.6.1.4.1.17095', '3.13', 'tinycontrol-lc2'],
            'real ServersCheck root' => ['.1.3.6.1.4.1.17095', 'Temperature & Sensor Gateway', 'serverscheck'],
            'real Controlbox child' => ['.1.3.6.1.4.1.17095.2', 'TH-332B', 'controlbox'],
            'other ServersCheck child retained' => ['.1.3.6.1.4.1.17095.9', '3.18', 'serverscheck'],
            'unrelated enterprise' => ['.1.3.6.1.4.1.99999', '3.18', 'generic'],
            'non-version description' => ['.1.3.6.1.4.1.17095', 'prefix 3.18 suffix', 'serverscheck'],
            'unverified ISP firmware' => ['.1.3.6.1.4.1.17095', '2.09', 'serverscheck'],
        ];
    }
}
