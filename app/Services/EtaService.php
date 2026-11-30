<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use Carbon\CarbonInterface;

/**
 * Deterministic rule engine for ETA comparison, delay calculation, and severity classification.
 */
class EtaService
{
    /**
     * Resolve the active delay threshold (in hours) from system settings or config.
     */
    public function getDelayThresholdHours(): float
    {
        $dbValue = SystemSetting::getValue('delay_threshold_hours');

        if ($dbValue !== null && is_numeric($dbValue)) {
            return max(0.0, (float) $dbValue);
        }

        return max(0.0, (float) config('cargotrace.delay_threshold_hours', 12));
    }

    /**
     * Evaluate delay status and severity deterministically for a shipment.
     *
     * Rules:
     * - Reference arrival = actual_arrival_at (if delivered) else estimated_arrival_at else expected_arrival_at.
     * - If reference arrival > expected_arrival_at, shipment is delayed.
     * - Severity: 0-6h => LOW, >6-24h => MEDIUM, >24h => HIGH.
     * - Group threshold flag is evaluated against configurable delay_threshold_hours.
     *
     * @return array{is_delayed: bool, exceeds_delay_threshold: bool, delay_hours: float, delay_severity: string, delay_reason: string}
     */
    public function evaluate(Shipment $shipment): array
    {
        $expected = $shipment->expected_arrival_at;
        $reference = $shipment->actual_arrival_at ?? $shipment->estimated_arrival_at ?? $expected;
        $thresholdHours = $this->getDelayThresholdHours();

        if (! $expected instanceof CarbonInterface || ! $reference instanceof CarbonInterface) {
            return [
                'is_delayed' => false,
                'exceeds_delay_threshold' => false,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'delay_reason' => 'Expected arrival timestamp unavailable; evaluated as on-time.',
            ];
        }

        if ($reference->lte($expected)) {
            $earlyHours = round($reference->diffInMinutes($expected) / 60, 2);

            return [
                'is_delayed' => false,
                'exceeds_delay_threshold' => false,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'delay_reason' => sprintf(
                    'On schedule: ETA (%s) is within expected arrival (%s, %s h margin; threshold: %s h).',
                    $reference->toDateTimeString(),
                    $expected->toDateTimeString(),
                    number_format($earlyHours, 2),
                    number_format($thresholdHours, 1)
                ),
            ];
        }

        $delayHours = round($expected->diffInMinutes($reference) / 60, 2);
        $severity = $this->classifySeverity($delayHours);
        $exceedsThreshold = $delayHours >= $thresholdHours;

        return [
            'is_delayed' => true,
            'exceeds_delay_threshold' => $exceedsThreshold,
            'delay_hours' => $delayHours,
            'delay_severity' => $severity,
            'delay_reason' => sprintf(
                'Delayed by %.2f hours (ETA %s vs Expected %s). Severity: %s. Group threshold (%s h): %s.',
                $delayHours,
                $reference->toDateTimeString(),
                $expected->toDateTimeString(),
                $severity,
                number_format($thresholdHours, 1),
                $exceedsThreshold ? 'EXCEEDED' : 'WITHIN TOLERANCE'
            ),
        ];
    }

    /**
     * Apply deterministic ETA evaluation and persist changes onto the shipment.
     */
    public function recalculateAndSave(Shipment $shipment): Shipment
    {
        $result = $this->evaluate($shipment);
        $shipment->fill($result);
        $shipment->save();

        return $shipment;
    }

    public function classifySeverity(float $delayHours): string
    {
        if ($delayHours <= 0) {
            return 'NONE';
        }

        $lowMax = (float) config('cargotrace.severity_bands.low_max_hours', 6);
        $mediumMax = (float) config('cargotrace.severity_bands.medium_max_hours', 24);

        if ($delayHours <= $lowMax) {
            return 'LOW';
        }

        if ($delayHours <= $mediumMax) {
            return 'MEDIUM';
        }

        return 'HIGH';
    }
}
