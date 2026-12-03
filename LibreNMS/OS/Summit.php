<?php

namespace LibreNMS\OS;

use LibreNMS\Device\WirelessSensor;
use LibreNMS\Enum\WirelessSensorType;
use LibreNMS\Interfaces\Discovery\Sensors\WirelessErrorsDiscovery;
use LibreNMS\Interfaces\Discovery\Sensors\WirelessFrequencyDiscovery;
use LibreNMS\Interfaces\Discovery\Sensors\WirelessPowerDiscovery;
use LibreNMS\Interfaces\Discovery\Sensors\WirelessRateDiscovery;
use LibreNMS\Interfaces\Discovery\Sensors\WirelessRssiDiscovery;
use LibreNMS\Interfaces\Discovery\Sensors\WirelessSnrDiscovery;
use LibreNMS\OS;

class Summit extends OS implements
    WirelessErrorsDiscovery,
    WirelessFrequencyDiscovery,
    WirelessPowerDiscovery,
    WirelessRateDiscovery,
    WirelessRssiDiscovery,
    WirelessSnrDiscovery
{
    /**
     * Summit firmware uses different indexes for ifTable and ifXTable.
     *
     * @param array<int|string, array<string, mixed>> $portStats
     * @return array<int|string, array<string, mixed>>
     */
    public static function normalizePortStats(array $portStats): array
    {
        $statsByName = [];

        foreach ($portStats as $index => $stats) {
            $name = trim((string) ($stats['ifName'] ?? ''));
            if ($name === '' || ! isset($stats['ifHCInOctets'], $stats['ifHCOutOctets'])) {
                continue;
            }

            $statsByName[strtolower($name)][] = [$index, $stats];
        }

        foreach ($portStats as $index => $stats) {
            $descr = trim((string) ($stats['ifDescr'] ?? ''));
            if ($descr === '' || isset($stats['ifHCInOctets'], $stats['ifHCOutOctets'])) {
                continue;
            }

            foreach ($statsByName[strtolower($descr)] ?? [] as [$sourceIndex, $sourceStats]) {
                if ((string) $sourceIndex === (string) $index) {
                    continue;
                }

                $portStats[$index] = array_replace($stats, $sourceStats);
                unset($portStats[$sourceIndex]);
                break;
            }
        }

        return $portStats;
    }

    public function discoverWirelessRssi(): array
    {
        // Summitd::rssi is an unsigned magnitude of the negative receive level.
        return [new WirelessSensor(WirelessSensorType::Rssi, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.5.0', 'summit', 'rssi', 'Radio RSSI', null, -1)];
    }

    public function discoverWirelessSnr(): array
    {
        // Summitd::ebno is Eb/No, in tenths of a dB, not an SNR percentage.
        return [new WirelessSensor(WirelessSensorType::Snr, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.6.0', 'summit', 'ebno', 'Radio Eb/No', null, 1, 10)];
    }

    public function discoverWirelessPower(): array
    {
        // Summitd::txPower
        return [new WirelessSensor(WirelessSensorType::Power, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.19.0', 'summit', 'txPower', 'TX Power')];
    }

    public function discoverWirelessFrequency(): array
    {
        return [
            // Summitd::txFreq and Summitd::rxFreq contain MHz, including a unit suffix.
            new WirelessSensor(WirelessSensorType::Frequency, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.12.0', 'summit', 'txFreq', 'TX Frequency'),
            new WirelessSensor(WirelessSensorType::Frequency, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.13.0', 'summit', 'rxFreq', 'RX Frequency'),
        ];
    }

    public function discoverWirelessRate(): array
    {
        return [
            // These four Summitd objects are documented in Mbit/s (decimal).
            new WirelessSensor(WirelessSensorType::Rate, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.9.0', 'summit', 'maxENspeed', 'Maximum Enabled Capacity', null, 1000000),
            new WirelessSensor(WirelessSensorType::Rate, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.10.0', 'summit', 'currentRadioSpeed', 'Current Link Capacity', null, 1000000),
            new WirelessSensor(WirelessSensorType::Rate, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.26.0', 'summit', 'txRadioDataSpeed', 'TX Radio Traffic', null, 1000000),
            new WirelessSensor(WirelessSensorType::Rate, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.27.0', 'summit', 'rxRadioDataSpeed', 'RX Radio Traffic', null, 1000000),
        ];
    }

    public function discoverWirelessErrors(): array
    {
        // Summitd::berr is a cumulative Counter, so LibreNMS uses a COUNTER RRD.
        return [new WirelessSensor(WirelessSensorType::Errors, $this->getDeviceId(), '.1.3.6.1.4.1.23688.1.1.7.0', 'summit', 'berr', 'RX Radio Errors')];
    }
}
