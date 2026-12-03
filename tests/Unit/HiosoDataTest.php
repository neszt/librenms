<?php

namespace LibreNMS\Tests\Unit;

use LibreNMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class HiosoDataTest extends TestCase
{
    #[DataProvider('readingProvider')]
    public function testActualEngineeringValues(string $suffix, string $class, float $expected): void
    {
        $data = json_decode(file_get_contents(base_path('tests/data/hioso_ha7302c-804.json')), true, flags: JSON_THROW_ON_ERROR);
        $matches = array_values(array_filter($data['sensors']['discovery']['sensors'], fn ($s) => $s['sensor_oid'] === '.1.3.6.1.4.1.25355.3.2.6.14.' . $suffix));
        $this->assertCount(1, $matches);
        $this->assertSame($class, $matches[0]['sensor_class']);
        $this->assertEqualsWithDelta($expected, (float) $matches[0]['sensor_current'], 0.000001);
    }

    public static function readingProvider(): array
    {
        return [
            ['1.1.4.1.1', 'voltage', 3.37],
            ['1.1.5.1.1', 'current', 0.01446],
            ['1.1.6.1.1', 'temperature', 29.56],
            ['2.1.4.1.1.1', 'dbm', 2.17],
            ['2.1.5.1.1.1', 'voltage', 3.32],
            ['2.1.6.1.1.1', 'current', 0.015],
            ['2.1.7.1.1.1', 'temperature', 52.0],
            ['2.1.8.1.1.1', 'dbm', -13.19],
        ];
    }

    public function testIdentityAndUnavailableData(): void
    {
        $data = json_decode(file_get_contents(base_path('tests/data/hioso_ha7302c-804.json')), true, flags: JSON_THROW_ON_ERROR);
        $device = $data['os']['discovery']['devices'][0];
        $this->assertSame('HA7302C', $device['hardware']);
        $this->assertSame('v8.04', $device['version']);
        $this->assertSame('LAB0001', $device['serial']);
        $sensors = $data['sensors']['discovery']['sensors'];
        $this->assertCount(73, $sensors);
        $oids = array_column($sensors, 'sensor_oid');
        foreach (['1.1.3.1.1', '1.1.3.1.2', '2.1.4.1.2.3', '2.1.5.1.2.3', '2.1.6.1.2.3', '2.1.7.1.2.3', '2.1.8.1.2.3'] as $suffix) {
            $this->assertNotContains('.1.3.6.1.4.1.25355.3.2.6.14.' . $suffix, $oids);
        }
        $states = array_values(array_filter($sensors, fn ($s) => $s['sensor_class'] === 'state'));
        $this->assertCount(12, $states);
        $this->assertCount(11, array_filter($states, fn ($s) => (int) $s['sensor_current'] === 1));
        $this->assertCount(1, array_filter($states, fn ($s) => (int) $s['sensor_current'] === 2));
        $this->assertTrue(collect($sensors)->contains(fn ($s) => $s['sensor_class'] === 'dbm' && $s['sensor_current'] < 0));
    }
}
