<?php

namespace LibreNMS\Tests\Unit;

use LibreNMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class TinycontrolSensorsTest extends TestCase
{
    #[DataProvider('physicalReadingProvider')]
    public function testGeneratedPhysicalUnits(string $suffix, string $class, float $expected): void
    {
        $data = json_decode(file_get_contents(base_path('tests/data/tinycontrol-lc2_v2-home318.json')), true, flags: JSON_THROW_ON_ERROR);
        $sensors = $data['sensors']['discovery']['sensors'];
        $matches = array_values(array_filter($sensors, fn ($s) => $s['sensor_oid'] === '.1.3.6.1.4.1.17095.' . $suffix . '.0'));
        $this->assertCount(1, $matches);
        $this->assertSame($class, $matches[0]['sensor_class']);
        $this->assertEqualsWithDelta($expected, (float) $matches[0]['sensor_current'], 0.00001);
    }

    public static function physicalReadingProvider(): array
    {
        // Independent engineering values, cross-checked with the Control Panel.
        return [
            ['4.1', 'temperature', 41.4],
            ['4.2', 'voltage', 12.5],
            ['4.3', 'voltage', 0.0],
            ['4.4', 'voltage', 0.03],
            ['4.6', 'current', 5.64],
            ['4.7', 'voltage', 2.5],
            ['5.1', 'temperature', 27.6],
            ['7.1', 'power', 14.1],
        ];
    }

    public function testAbsentAndUnverifiedChannelsAreNotDiscovered(): void
    {
        $data = json_decode(file_get_contents(base_path('tests/data/tinycontrol-lc2_v2-home318.json')), true, flags: JSON_THROW_ON_ERROR);
        $sensors = $data['sensors']['discovery']['sensors'];
        $this->assertCount(18, $sensors);
        $oids = array_column($sensors, 'sensor_oid');
        foreach (['5.2', '5.3', '5.4', '5.5', '5.6', '4.5', '6.1', '6.2', '7.2', '7.3', '7.4'] as $suffix) {
            $this->assertNotContains('.1.3.6.1.4.1.17095.' . $suffix . '.0', $oids);
        }
        $states = array_values(array_filter($sensors, fn ($s) => $s['sensor_class'] === 'state'));
        $this->assertCount(10, $states);
        $this->assertSame('0', (string) array_values(array_filter($states, fn ($s) => $s['sensor_oid'] === '.1.3.6.1.4.1.17095.3.1.0'))[0]['sensor_current']);
    }
}
