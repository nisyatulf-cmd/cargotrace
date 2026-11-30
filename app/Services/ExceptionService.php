<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Manages shipment exceptions, workflow transitions, and customer/staff alerts.
 */
class ExceptionService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService
    ) {
    }

    /**
     * Report a new exception on a shipment and record a matching historical exception event.
     */
    public function report(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor): ShipmentException {
            $detectedAt = isset($data['detected_at'])
                ? Carbon::parse($data['detected_at'])
                : now();

            $exception = ShipmentException::query()->create([
                'shipment_id' => $shipment->id,
                'reported_by' => $actor->id,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => ShipmentException::STATUS_OPEN,
                'title' => $data['title'],
                'description' => $data['description'],
                'detected_at' => $detectedAt,
            ]);

            TrackingEvent::query()->create([
                'shipment_id' => $shipment->id,
                'created_by' => $actor->id,
                'event_type' => $shipment->current_status,
                'location_name' => $shipment->current_location_name ?? $shipment->originLocation->name,
                'latitude' => $shipment->current_latitude,
                'longitude' => $shipment->current_longitude,
                'description' => "[EXCEPTION: {$exception->exception_type}] {$exception->title} - {$exception->description}",
                'occurred_at' => $detectedAt,
                'is_exception' => true,
            ]);

            if (! empty($data['estimated_arrival_at'])) {
                $shipment->estimated_arrival_at = Carbon::parse($data['estimated_arrival_at']);
                $shipment->save();
                $this->etaService->recalculateAndSave($shipment);
            }

            $this->auditService->log(
                $actor,
                'EXCEPTION_REPORTED',
                ShipmentException::class,
                $exception->id,
                null,
                $exception->only(['shipment_id', 'exception_type', 'severity', 'status', 'title'])
            );

            $this->notificationService->notifyShipmentCustomer(
                $shipment,
                'SHIPMENT_EXCEPTION',
                "Peringatan Pengiriman {$shipment->shipment_number}: {$exception->title}",
                "{$exception->exception_type} ({$exception->severity}): {$exception->description}"
            );

            $this->notificationService->notifyOperators(
                'SHIPMENT_EXCEPTION',
                "Kendala Baru {$shipment->shipment_number}: {$exception->title}",
                "{$exception->exception_type} ({$exception->severity}) dilaporkan oleh {$actor->name}: {$exception->description}",
                $shipment
            );

            return $exception->fresh(['reporter', 'shipment']);
        });
    }

    /**
     * Transition exception status (OPEN -> INVESTIGATING -> RESOLVED).
     */
    public function updateStatus(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor): ShipmentException {
            $nextStatus = $data['status'];
            $oldStatus = $exception->status;

            if ($nextStatus !== $oldStatus) {
                $allowed = ShipmentException::ALLOWED_STATUS_TRANSITIONS[$oldStatus] ?? [];
                if (! in_array($nextStatus, $allowed, true)) {
                    throw new DomainRuleException(
                        "Cannot transition exception from '{$oldStatus}' to '{$nextStatus}'."
                    );
                }
            }

            $exception->status = $nextStatus;
            if (isset($data['severity'])) {
                $exception->severity = $data['severity'];
            }
            if (array_key_exists('resolution_notes', $data)) {
                $exception->resolution_notes = $data['resolution_notes'];
            }

            if ($nextStatus === ShipmentException::STATUS_RESOLVED) {
                $exception->resolved_by = $actor->id;
                $exception->resolved_at = now();
            }

            $exception->save();

            $this->auditService->log(
                $actor,
                'EXCEPTION_UPDATED',
                ShipmentException::class,
                $exception->id,
                ['status' => $oldStatus],
                ['status' => $exception->status, 'resolution_notes' => $exception->resolution_notes]
            );

            if ($nextStatus === ShipmentException::STATUS_RESOLVED) {
                $this->notificationService->notifyShipmentCustomer(
                    $exception->shipment,
                    'EXCEPTION_RESOLVED',
                    "Kendala Selesai untuk {$exception->shipment->shipment_number}",
                    "Kendala '{$exception->title}' telah diselesaikan. Catatan: " . ($exception->resolution_notes ?: 'Tidak ada catatan tambahan.')
                );

                $this->notificationService->notifyOperators(
                    'EXCEPTION_RESOLVED',
                    "Kendala Selesai {$exception->shipment->shipment_number}",
                    "Kendala '{$exception->title}' diselesaikan oleh {$actor->name}.",
                    $exception->shipment
                );
            }

            return $exception->fresh(['reporter', 'resolver', 'shipment']);
        });
    }
}
