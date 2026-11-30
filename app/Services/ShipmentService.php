<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Encapsulates shipment creation, updates, lifecycle transition rules, and deletion.
 */
class ShipmentService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService
    ) {
    }

    /**
     * Create a new shipment, optional cargo items, initial tracking event, and ETA evaluation.
     */
    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor): Shipment {
            $origin = Location::query()->findOrFail($data['origin_location_id']);

            if ((int) $data['origin_location_id'] === (int) $data['destination_location_id']) {
                throw new DomainRuleException('Origin and destination locations must be different.');
            }

            $shipmentNumber = $data['shipment_number'] ?? $this->generateShipmentNumber();
            $initialStatus = Shipment::STATUS_CREATED;

            $shipment = Shipment::query()->create([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'created_by' => $actor->id,
                'cargo_type' => $data['cargo_type'],
                'description' => $data['description'] ?? null,
                'total_weight_kg' => $data['total_weight_kg'] ?? 0,
                'total_volume_cbm' => $data['total_volume_cbm'] ?? 0,
                'expected_departure_at' => $data['expected_departure_at'] ?? null,
                'expected_arrival_at' => $data['expected_arrival_at'],
                'estimated_arrival_at' => $data['estimated_arrival_at'] ?? $data['expected_arrival_at'],
                'current_status' => $initialStatus,
                'current_location_name' => $origin->name . ', ' . $origin->country,
                'current_latitude' => $origin->latitude,
                'current_longitude' => $origin->longitude,
            ]);

            if (! empty($data['items']) && is_array($data['items'])) {
                $this->syncItems($shipment, $data['items']);
            }

            TrackingEvent::query()->create([
                'shipment_id' => $shipment->id,
                'location_id' => $origin->id,
                'created_by' => $actor->id,
                'event_type' => $initialStatus,
                'location_name' => $origin->name . ', ' . $origin->city,
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'description' => 'Shipment registered in CargoTrace.',
                'occurred_at' => now(),
                'is_exception' => false,
            ]);

            $this->etaService->recalculateAndSave($shipment);

            $this->auditService->log(
                $actor,
                'SHIPMENT_CREATED',
                Shipment::class,
                $shipment->id,
                null,
                $shipment->toArray()
            );

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                'SHIPMENT_CREATED',
                "Pengiriman {$shipment->shipment_number} Dibuat",
                "Pengiriman Anda {$shipment->shipment_number} telah terdaftar dan dijadwalkan di CargoTrace."
            );

            $this->notificationService->notifyOperators(
                'SHIPMENT_CREATED',
                "Pengiriman Baru {$shipment->shipment_number}",
                "Pengiriman {$shipment->shipment_number} ({$origin->code}) dibuat oleh {$actor->name}.",
                $shipment
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']);
        });
    }

    /**
     * Update shipment metadata and recalculate ETA/delay rules.
     */
    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor): Shipment {
            $oldValues = $shipment->only([
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_type',
                'expected_arrival_at',
                'estimated_arrival_at',
                'current_status',
            ]);

            $originId = $data['origin_location_id'] ?? $shipment->origin_location_id;
            $destId = $data['destination_location_id'] ?? $shipment->destination_location_id;

            if ((int) $originId === (int) $destId) {
                throw new DomainRuleException('Origin and destination locations must be different.');
            }

            if (isset($data['current_status']) && $data['current_status'] !== $shipment->current_status) {
                $this->assertValidTransition($shipment->current_status, $data['current_status']);
            }

            $shipment->fill([
                'customer_id' => $data['customer_id'] ?? $shipment->customer_id,
                'carrier_id' => $data['carrier_id'] ?? $shipment->carrier_id,
                'origin_location_id' => $originId,
                'destination_location_id' => $destId,
                'cargo_type' => $data['cargo_type'] ?? $shipment->cargo_type,
                'description' => $data['description'] ?? $shipment->description,
                'total_weight_kg' => $data['total_weight_kg'] ?? $shipment->total_weight_kg,
                'total_volume_cbm' => $data['total_volume_cbm'] ?? $shipment->total_volume_cbm,
                'expected_departure_at' => $data['expected_departure_at'] ?? $shipment->expected_departure_at,
                'expected_arrival_at' => $data['expected_arrival_at'] ?? $shipment->expected_arrival_at,
                'estimated_arrival_at' => $data['estimated_arrival_at'] ?? $shipment->estimated_arrival_at,
                'current_status' => $data['current_status'] ?? $shipment->current_status,
            ]);

            if ($shipment->current_status === Shipment::STATUS_DELIVERED && $shipment->actual_arrival_at === null) {
                $shipment->actual_arrival_at = now();
            }

            $shipment->save();

            if (isset($data['items']) && is_array($data['items'])) {
                $shipment->items()->delete();
                $this->syncItems($shipment, $data['items']);
            }

            $this->etaService->recalculateAndSave($shipment);

            $this->auditService->log(
                $actor,
                'SHIPMENT_UPDATED',
                Shipment::class,
                $shipment->id,
                $oldValues,
                $shipment->fresh()->only(array_keys($oldValues))
            );

            return $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']);
        });
    }

    /**
     * Soft-delete a shipment while recording an audit log entry.
     */
    public function delete(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor): void {
            $snapshot = $shipment->only(['shipment_number', 'current_status', 'customer_id']);
            $shipment->delete();

            $this->auditService->log(
                $actor,
                'SHIPMENT_DELETED',
                Shipment::class,
                $shipment->id,
                $snapshot,
                null
            );
        });
    }

    /**
     * Enforce backend finite-state machine transitions.
     */
    public function assertValidTransition(string $currentStatus, string $nextStatus): void
    {
        if (in_array($currentStatus, Shipment::TERMINAL_STATUSES, true)) {
            throw new DomainRuleException(
                "Shipment is in terminal status '{$currentStatus}' and cannot transition to '{$nextStatus}'."
            );
        }

        $allowed = Shipment::ALLOWED_TRANSITIONS[$currentStatus] ?? [];

        if (! in_array($nextStatus, $allowed, true)) {
            $allowedText = empty($allowed) ? 'none' : implode(', ', $allowed);

            throw new DomainRuleException(
                "Invalid status transition from '{$currentStatus}' to '{$nextStatus}'. Allowed next statuses: {$allowedText}."
            );
        }
    }

    private function syncItems(Shipment $shipment, array $items): void
    {
        $totalWeight = 0.0;
        $totalVolume = 0.0;

        foreach ($items as $item) {
            if (empty($item['name'])) {
                continue;
            }

            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $unitWeight = (float) ($item['unit_weight_kg'] ?? 0);
            $unitVolume = (float) ($item['unit_volume_cbm'] ?? 0);

            $shipment->items()->create([
                'sku' => $item['sku'] ?? null,
                'name' => $item['name'],
                'quantity' => $qty,
                'unit_weight_kg' => $unitWeight,
                'unit_volume_cbm' => $unitVolume,
                'hs_code' => $item['hs_code'] ?? null,
                'is_hazardous' => (bool) ($item['is_hazardous'] ?? false),
            ]);

            $totalWeight += $qty * $unitWeight;
            $totalVolume += $qty * $unitVolume;
        }

        if ($totalWeight > 0 && (float) $shipment->total_weight_kg <= 0) {
            $shipment->total_weight_kg = round($totalWeight, 2);
        }
        if ($totalVolume > 0 && (float) $shipment->total_volume_cbm <= 0) {
            $shipment->total_volume_cbm = round($totalVolume, 3);
        }
        $shipment->save();
    }

    private function generateShipmentNumber(): string
    {
        do {
            $candidate = 'CT-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
        } while (Shipment::withTrashed()->where('shipment_number', $candidate)->exists());

        return $candidate;
    }
}
