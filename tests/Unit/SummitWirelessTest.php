<?php

namespace LibreNMS\Tests\Unit;

use LibreNMS\OS;
use LibreNMS\OS\Summit;
use LibreNMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class SummitWirelessTest extends TestCase
{
    #[DataProvider('capturedReadingProvider')]
    public function testDocumentedPhysicalUnitsFromActualCaptures(string $variant, array $expected): void
    {
        $values = [];
        foreach (file(base_path("tests/snmpsim/summit_$variant.snmprec"), FILE_IGNORE_NEW_LINES) as $line) {
            [$oid, $type, $value] = explode('|', $line, 3);
            $values['.' . $oid] = $value;
        }

        $device = ['device_id' => 1, 'os' => 'summit'];
        $os = OS::make($device);
        $this->assertInstanceOf(Summit::class, $os);
        $models = [];
        foreach (['Rssi', 'Snr', 'Power', 'Frequency', 'Rate', 'Errors'] as $class) {
            foreach ($os->{'discoverWireless' . $class}() as $sensor) {
                $model = $sensor->toModel();
                $model->fillValue(array_intersect_key($values, array_flip($model->sensor_oids)));
                $models[$model->sensor_index] = $model;
            }
        }

        $this->assertCount(10, $models);
        foreach ($expected as $index => $physicalValue) {
            $this->assertEqualsWithDelta($physicalValue, $models[$index]->sensor_current, 0.000001, $index);
        }
        $this->assertSame('COUNTER', $models['berr']->rrd_type);
        $this->assertSame('Radio Eb/No', $models['ebno']->sensor_descr);
    }

    public static function capturedReadingProvider(): array
    {
        return [
            'captured BTH2 24' => ['bth2-24', [
                'rssi' => -56, 'ebno' => 11.3, 'txPower' => 10,
                'txFreq' => 24125, 'rxFreq' => 17200,
                'maxENspeed' => 1020000000, 'currentRadioSpeed' => 1020000000,
                'txRadioDataSpeed' => 10000000, 'rxRadioDataSpeed' => 5000000,
                'berr' => 54996,
            ]],
            'captured BTH2 17' => ['bth2-17', [
                'rssi' => -52, 'ebno' => 11.6, 'txPower' => 10,
                'txFreq' => 17200, 'rxFreq' => 24125,
                'maxENspeed' => 1020000000, 'currentRadioSpeed' => 1020000000,
                'txRadioDataSpeed' => 4000000, 'rxRadioDataSpeed' => 24000000,
                'berr' => 18315046,
            ]],
        ];
    }
}
