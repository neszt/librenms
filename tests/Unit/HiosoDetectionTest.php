<?php

namespace LibreNMS\Tests\Unit;

use App\Facades\LibrenmsConfig;
use App\Models\Device;
use LibreNMS\Modules\Core;
use LibreNMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class HiosoDetectionTest extends TestCase
{
    #[DataProvider('unrelatedIdentifiers')]
    public function testNamesAndPrefixLookalikesDoNotSelectHioso(string $oid): void
    {
        LibrenmsConfig::set('os', ['hioso' => LibrenmsConfig::get('os.hioso')]);
        $device = new Device(['sysObjectID' => $oid, 'sysDescr' => 'HA7302C HiOSO EPON']);
        $this->assertSame('generic', Core::detectOS($device, false));
    }

    public static function unrelatedIdentifiers(): array
    {
        return [['.1.3.6.1.4.1.8072.3.2.100'], ['.1.3.6.1.4.1.253550'], ['.1.3.6.1.4.1.99999']];
    }
}
