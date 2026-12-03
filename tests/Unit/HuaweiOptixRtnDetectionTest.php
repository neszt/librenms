<?php

namespace LibreNMS\Tests\Unit;

use App\Facades\LibrenmsConfig;
use App\Models\Device;
use LibreNMS\Modules\Core;
use LibreNMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class HuaweiOptixRtnDetectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Exercise the actual definition without unrelated fallback SNMP probes.
        LibrenmsConfig::set('os', [
            'huawei-optixrtn' => LibrenmsConfig::get('os.huawei-optixrtn'),
        ]);
    }

    #[DataProvider('recordingProvider')]
    public function testCapturedDevicesAreDetected(string $recording): void
    {
        $values = [];
        foreach (file(base_path("tests/snmpsim/$recording.snmprec"), FILE_IGNORE_NEW_LINES) as $line) {
            $fields = explode('|', $line, 3);
            if (count($fields) === 3) {
                $values[$fields[0]] = $fields[2];
            }
        }

        $device = new Device([
            'sysDescr' => $values['1.3.6.1.2.1.1.1.0'],
            'sysObjectID' => '.' . ltrim($values['1.3.6.1.2.1.1.2.0'], '.'),
        ]);

        $this->assertSame('huawei-optixrtn', Core::detectOS($device, false));
    }

    public static function recordingProvider(): array
    {
        return [
            'RTN380 with empty sysDescr' => ['huawei-optixrtn_rtn380'],
            'existing RTN905' => ['huawei-optixrtn_optixrtn905'],
        ];
    }

    #[DataProvider('nonMatchingIdentityProvider')]
    public function testFallbackDoesNotClaimOtherIdentities(string $sysObjectID, string $sysDescr): void
    {
        $device = new Device(compact('sysObjectID', 'sysDescr'));

        $this->assertSame('generic', Core::detectOS($device, false));
    }

    public static function nonMatchingIdentityProvider(): array
    {
        return [
            'neighboring product' => ['.1.3.6.1.4.1.2011.2.25.2', ''],
            'prefix lookalike' => ['.1.3.6.1.4.1.2011.2.25.10', ''],
            'product subidentifier' => ['.1.3.6.1.4.1.2011.2.25.1.1', ''],
            'different Huawei family' => ['.1.3.6.1.4.1.2011.2.23.1', ''],
            'non-RTN description' => ['.1.3.6.1.4.1.2011.2.25.1', 'Another product'],
        ];
    }
}
