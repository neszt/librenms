<?php

namespace LibreNMS\OS;

use App\Models\Sensor;
use LibreNMS\OS;

class Hioso extends OS
{
    /**
     * The agent returns decimal strings or "na" for DDM values. The legacy
     * sensor recorder extracts a number before running user functions, which
     * would turn "na" into zero. Preserve unknown data and suppress threshold
     * events for this missing sample without changing the configured alert.
     */
    public static function guardOpticalPoll(array &$sensor, mixed $raw): void
    {
        if (is_numeric($raw)) {
            return;
        }

        Sensor::whereKey($sensor['sensor_id'])->update([
            'sensor_current' => null,
            'sensor_prev' => $sensor['sensor_current'],
            'lastupdate' => now(),
        ]);
        $sensor['sensor_alert'] = false;
        $sensor['sensor_current'] = null;
        $sensor['user_func'] = static fn (mixed $value): ?float => null;
    }
}
