<?php

namespace LibreNMS\Tests\Unit;

use LibreNMS\OS\Summit;
use LibreNMS\Tests\TestCase;

final class SummitPortsTest extends TestCase
{
    public function testMismatchedIfTableAndIfXTableIndexesAreMergedByName(): void
    {
        $portStats = [
            1 => [
                'ifName' => 'BT Eth1/SFP1',
                'ifHighSpeed' => 1000,
                'ifHCInOctets' => '37347824016693',
                'ifHCOutOctets' => '15862119386341',
            ],
            5 => [
                'ifDescr' => 'BT Eth1/SFP1',
                'ifOperStatus' => 'up',
                'ifType' => 'ethernetCsmacd',
            ],
        ];

        $normalized = Summit::normalizePortStats($portStats);

        $this->assertArrayNotHasKey(1, $normalized);
        $this->assertSame('BT Eth1/SFP1', $normalized[5]['ifDescr']);
        $this->assertSame('up', $normalized[5]['ifOperStatus']);
        $this->assertSame(1000, $normalized[5]['ifHighSpeed']);
        $this->assertSame('37347824016693', $normalized[5]['ifHCInOctets']);
        $this->assertSame('15862119386341', $normalized[5]['ifHCOutOctets']);
    }
}
