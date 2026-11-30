<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Computes live operational KPIs and chart breakdowns directly from database records.
 */
class DashboardService
{
    public function __construct(private readonly EtaService $etaService)
    {
    }

    public function getMetrics(User $user): array
    {
        $shipmentQuery = Shipment::query();
        $exceptionQuery = ShipmentException::query();

        if ($user->isCustomer()) {
            $shipmentQuery->where('customer_id', $user->id);
            $exceptionQuery->whereHas('shipment', static fn ($q) => $q->where('customer_id', $user->id));
        }

        $totalShipments = (clone $shipmentQuery)->count();
        $inTransit = (clone $shipmentQuery)->where('current_status', Shipment::STATUS_IN_TRANSIT)->count();
        $delivered = (clone $shipmentQuery)->where('current_status', Shipment::STATUS_DELIVERED)->count();
        $delayed = (clone $shipmentQuery)->where('is_delayed', true)->count();

        $openExceptions = (clone $exceptionQuery)
            ->whereIn('status', [ShipmentException::STATUS_OPEN, ShipmentException::STATUS_INVESTIGATING])
            ->count();

        $delayRate = $totalShipments > 0 ? round(($delayed / $totalShipments) * 100, 1) : 0.0;
        $shipmentsWithExceptions = (clone $shipmentQuery)->has('exceptions')->count();
        $exceptionRate = $totalShipments > 0 ? round(($shipmentsWithExceptions / $totalShipments) * 100, 1) : 0.0;
        $onTimeDelivered = (clone $shipmentQuery)
            ->where('current_status', Shipment::STATUS_DELIVERED)
            ->where('is_delayed', false)
            ->count();
        $onTimeRate = $delivered > 0 ? round(($onTimeDelivered / $delivered) * 100, 1) : 100.0;

        $byStatus = (clone $shipmentQuery)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        $byCarrier = (clone $shipmentQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name as carrier_name', DB::raw('COUNT(shipments.id) as total'))
            ->groupBy('carriers.name')
            ->orderByDesc('total')
            ->pluck('total', 'carrier_name')
            ->toArray();

        $recentShipments = (clone $shipmentQuery)
            ->with(['carrier', 'originLocation', 'destinationLocation', 'customer'])
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $recentExceptions = (clone $exceptionQuery)
            ->with(['shipment'])
            ->latest('detected_at')
            ->limit(6)
            ->get();

        $mapShipments = (clone $shipmentQuery)
            ->with(['carrier:id,name', 'originLocation:id,code,latitude,longitude', 'destinationLocation:id,code,latitude,longitude'])
            ->get()
            ->map(static function (Shipment $s): ?array {
                $lat = $s->current_latitude ?? $s->originLocation?->latitude;
                $lng = $s->current_longitude ?? $s->originLocation?->longitude;
                if ($lat === null || $lng === null) {
                    return null;
                }

                return [
                    'id' => $s->id,
                    'shipment_number' => $s->shipment_number,
                    'status' => $s->current_status,
                    'location' => $s->current_location_name ?? 'Asal',
                    'route' => ($s->originLocation?->code ?? '?') . ' -> ' . ($s->destinationLocation?->code ?? '?'),
                    'carrier' => $s->carrier?->name ?? '-',
                    'is_delayed' => (bool) $s->is_delayed,
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'origin_lat' => $s->originLocation?->latitude !== null ? (float) $s->originLocation->latitude : null,
                    'origin_lng' => $s->originLocation?->longitude !== null ? (float) $s->originLocation->longitude : null,
                    'dest_lat' => $s->destinationLocation?->latitude !== null ? (float) $s->destinationLocation->latitude : null,
                    'dest_lng' => $s->destinationLocation?->longitude !== null ? (float) $s->destinationLocation->longitude : null,
                    'url' => route('shipments.show', $s),
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [
            'kpis' => [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransit,
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $openExceptions,
                'delay_rate_percent' => $delayRate,
                'exception_rate_percent' => $exceptionRate,
                'on_time_delivery_rate_percent' => $onTimeRate,
                'delay_threshold_hours' => $this->etaService->getDelayThresholdHours(),
            ],
            'charts' => [
                'by_status' => $byStatus,
                'by_carrier' => $byCarrier,
            ],
            'recent_shipments' => $recentShipments,
            'recent_exceptions' => $recentExceptions,
            'map_shipments' => $mapShipments,
        ];
    }
}
