<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Manages append-only historical tracking events and chronological/state validation.
 */
class TrackingService
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService
    ) {
    }

    /**
     * Append a new historical tracking event without mutating prior tracking records.
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor): TrackingEvent {
            $nextStatus = $data['event_type'];
            $this->shipmentService->assertValidTransition($shipment->current_status, $nextStatus);

            $occurredAt = isset($data['occurred_at'])
                ? Carbon::parse($data['occurred_at'])
                : now();

            $latestEvent = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->orderByDesc('id')->first();
            if ($latestEvent && $occurredAt->lt($latestEvent->occurred_at)) {
                throw new DomainRuleException(
                    "Tracking event timestamp ({$occurredAt->toDateTimeString()}) cannot be earlier than the latest recorded event ({$latestEvent->occurred_at->toDateTimeString()})."
                );
            }

            $location = ! empty($data['location_id'])
                ? Location::query()->find($data['location_id'])
                : null;

            $locationName = $data['location_name'] ?? ($location ? "{$location->name}, {$location->city}" : 'Unknown Location');
            $latitude = $data['latitude'] ?? $location?->latitude;
            $longitude = $data['longitude'] ?? $location?->longitude;

            $event = TrackingEvent::query()->create([
                'shipment_id' => $shipment->id,
                'location_id' => $location?->id,
                'created_by' => $actor->id,
                'event_type' => $nextStatus,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $data['description'],
                'occurred_at' => $occurredAt,
                'is_exception' => (bool) ($data['is_exception'] ?? false),
            ]);

            $previousStatus = $shipment->current_status;
            $shipment->current_status = $nextStatus;
            $shipment->current_location_name = $locationName;

            if ($latitude !== null && $longitude !== null) {
                $shipment->current_latitude = $latitude;
                $shipment->current_longitude = $longitude;
            }

            if ($nextStatus === Shipment::STATUS_PICKED_UP && $shipment->actual_departure_at === null) {
                $shipment->actual_departure_at = $occurredAt;
            }

            if ($nextStatus === Shipment::STATUS_DELIVERED) {
                $shipment->actual_arrival_at = $occurredAt;
            }

            if (! empty($data['estimated_arrival_at'])) {
                $shipment->estimated_arrival_at = Carbon::parse($data['estimated_arrival_at']);
            }

            $shipment->save();
            $this->etaService->recalculateAndSave($shipment);

            $this->auditService->log(
                $actor,
                'TRACKING_EVENT_ADDED',
                Shipment::class,
                $shipment->id,
                ['current_status' => $previousStatus],
                [
                    'current_status' => $shipment->current_status,
                    'event_id' => $event->id,
                    'location_name' => $locationName,
                ]
            );

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                'TRACKING_UPDATED',
                "Pengiriman {$shipment->shipment_number}: {$nextStatus}",
                "Pembaruan posisi di {$locationName}: {$data['description']}"
            );

            $this->notificationService->notifyOperators(
                'TRACKING_UPDATED',
                "Update Pelacakan {$shipment->shipment_number}: {$nextStatus}",
                "Status diperbarui di {$locationName} oleh {$actor->name}: {$data['description']}",
                $shipment
            );

            return $event->fresh(['location', 'creator']);
        });
    }
}
