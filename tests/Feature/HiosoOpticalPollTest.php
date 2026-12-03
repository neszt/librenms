<?php

namespace LibreNMS\Tests\Feature;

use App\Models\Device;
use App\Models\Sensor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LibreNMS\OS\Hioso;
use LibreNMS\Tests\DBTestCase;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;

class HiosoOpticalPollTest extends DBTestCase
{
    use DatabaseTransactions;

    #[DataProvider('previousReadingProvider')]
    public function testMissingDdmIsUnknownInTheDatabaseAndDatastore(float $previous): void
    {
        $device = Device::factory()->create(['os' => 'hioso']);
        $model = Sensor::factory()->create([
            'device_id' => $device->device_id,
            'sensor_class' => 'dbm',
            'sensor_type' => 'hioso',
            'sensor_current' => $previous,
            'sensor_multiplier' => 1,
            'sensor_divisor' => 1,
        ]);
        $sensor = $model->refresh()->toArray();
        $sensor['sensor_alert'] = 1;
        Hioso::guardOpticalPoll($sensor, 'na');
        $this->assertNull($model->refresh()->sensor_current);
        $this->assertEquals($previous, (float) $model->sensor_prev);
        $this->assertFalse($sensor['sensor_alert']);
        $sensor['new_value'] = 'na';

        $store = Mockery::mock();
        $store->shouldReceive('put')->once()->withArgs(fn ($d, $measurement, $tags, $fields) => $measurement === 'sensor' && array_key_exists('sensor', $fields) && $fields['sensor'] === null);
        $this->app->instance('Datastore', $store);
        require_once base_path('includes/polling/functions.inc.php');
        record_sensor_data($device->toArray(), [$sensor]);
        $this->assertNull($model->refresh()->sensor_current);
    }

    public static function previousReadingProvider(): array
    {
        return [[-13.18], [0.0]];
    }

    public function testValidZeroAndNegativeReadingsAreKept(): void
    {
        foreach (['0', '-13.18', '2.17'] as $value) {
            $sensor = ['sensor_current' => 1.0, 'sensor_alert' => 1];
            $original = $sensor;
            Hioso::guardOpticalPoll($sensor, $value);
            $this->assertSame($original, $sensor);
        }
    }
}
