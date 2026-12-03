<?php

namespace LibreNMS\Tests\Unit;

use App\Facades\LibrenmsConfig;
use App\Models\Device;
use LibreNMS\Modules\Core;
use LibreNMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class SummitDetectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        LibrenmsConfig::set('os', ['summit' => LibrenmsConfig::get('os.summit')]);
    }

    #[DataProvider('recordingProvider')]
    public function testCapturedRadiosAreDetected(string $variant): void
    {
        $values = [];
        foreach (file(base_path("tests/snmpsim/summit_$variant.snmprec"), FILE_IGNORE_NEW_LINES) as $line) {
            [$oid, $type, $value] = explode('|', $line, 3);
            $values[$oid] = $value;
        }

        $device = new Device([
            'sysDescr' => $values['1.3.6.1.2.1.1.1.0'],
            'sysObjectID' => '.' . ltrim($values['1.3.6.1.2.1.1.2.0'], '.'),
        ]);
        $this->assertSame('summit', Core::detectOS($device, false));
    }

    public static function recordingProvider(): array
    {
        return [['bth2-24'], ['bth2-17']];
    }

    #[DataProvider('otherIdentityProvider')]
    public function testUnrelatedDevicesRemainUnmatched(string $sysObjectID, string $sysDescr): void
    {
        $device = new Device(compact('sysObjectID', 'sysDescr'));
        $this->assertSame('generic', Core::detectOS($device, false));
    }

    public static function otherIdentityProvider(): array
    {
        return [
            'prefix lookalike' => ['.1.3.6.1.4.1.23688.1.10', 'SUMMIT DEVELOPMENT'],
            'child identifier' => ['.1.3.6.1.4.1.23688.1.1.1', 'SUMMIT DEVELOPMENT'],
            'other vendor product' => ['.1.3.6.1.4.1.23688.2.1', 'SUMMIT DEVELOPMENT'],
            'Extreme Summit switch' => ['.1.3.6.1.4.1.1916.2.1', 'Summit switch'],
            'different description' => ['.1.3.6.1.4.1.23688.1.1', 'Another product'],
        ];
    }
}
