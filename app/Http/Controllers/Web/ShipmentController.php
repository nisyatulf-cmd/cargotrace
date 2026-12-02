<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\ExternalApiService;
use App\Services\ShipmentQueryService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly ShipmentQueryService $queryService,
        private readonly TrackingService $trackingService,
        private readonly ExceptionService $exceptionService,
        private readonly ExternalApiService $externalApiService
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $shipments = $this->queryService->paginateForUser($request->user(), $request, 10);

        $mapShipments = $shipments->getCollection()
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
                    'time' => optional($s->updated_at)->format('Y-m-d H:i'),
                    'route' => ($s->originLocation?->code ?? '?') . ' -> ' . ($s->destinationLocation?->code ?? '?'),
                    'carrier' => $s->carrier?->name ?? '-',
                    'carrier_mode' => $s->carrier?->mode ?? 'SEA',
                    'carrier_mode_label' => $s->carrier?->modeLabel() ?? 'Jalur Laut',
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

        return view('shipments.index', [
            'shipments' => $shipments,
            'mapShipments' => $mapShipments,
            'carriers' => Carrier::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
            'statuses' => Shipment::STATUSES,
            'modes' => Carrier::MODE_LABELS,
            'filters' => $request->all(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::query()->where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::query()->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('country')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);

        $shipment = $this->shipmentService->create($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Pengiriman {$shipment->shipment_number} berhasil dibuat.");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        return view('shipments.show', [
            'shipment' => $shipment,
            'locations' => Location::query()->orderBy('country')->orderBy('name')->get(),
            'allowedNextStatuses' => $shipment->allowedNextStatuses(),
            'exceptionTypes' => ShipmentException::TYPES,
            'exceptionSeverities' => ShipmentException::SEVERITIES,
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);
        $shipment->load('items');

        return view('shipments.edit', [
            'shipment' => $shipment,
            'customers' => User::query()->where('role', User::ROLE_CUSTOMER)->orderBy('name')->get(),
            'carriers' => Carrier::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('country')->orderBy('name')->get(),
            'allowedNextStatuses' => array_unique(array_merge([$shipment->current_status], $shipment->allowedNextStatuses())),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $this->shipmentService->update($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Pengiriman {$shipment->shipment_number} berhasil diperbarui.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->delete($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', "Pengiriman {$number} berhasil dihapus.");
    }

    public function addTracking(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('addTracking', $shipment);

        $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Riwayat pelacakan berhasil ditambahkan ke linimasa.');
    }

    public function storeException(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('manageExceptions', $shipment);

        $this->exceptionService->report($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Kendala berhasil dilaporkan dan pelanggan telah diberi notifikasi.');
    }

    public function updateException(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        $this->authorize('update', $exception);

        $updated = $this->exceptionService->updateStatus($exception, $request->validated(), $request->user());

        return back()
            ->with('success', "Status kendala diperbarui menjadi {$updated->status}.");
    }

    public function liveTracking(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $shipment->load(['carrier', 'originLocation', 'destinationLocation', 'trackingEvents']);

        $events = $shipment->trackingEvents
            ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
            ->values()
            ->map(fn ($e) => [
                'status' => $e->event_type,
                'location' => $e->location_name,
                'time' => $e->occurred_at->format('Y-m-d H:i'),
                'lat' => (float) $e->latitude,
                'lng' => (float) $e->longitude,
                'is_exception' => (bool) $e->is_exception,
            ])
            ->all();

        return response()->json([
            'success' => true,
            'updated_at' => now()->format('H:i:s'),
            'carrier_mode' => $shipment->carrier?->mode ?? 'SEA',
            'carrier_mode_label' => $shipment->carrier?->modeLabel() ?? 'Jalur Laut',
            'current_status' => $shipment->current_status,
            'current_location_name' => $shipment->current_location_name ?? 'Asal',
            'current_latitude' => $shipment->current_latitude !== null ? (float) $shipment->current_latitude : null,
            'current_longitude' => $shipment->current_longitude !== null ? (float) $shipment->current_longitude : null,
            'events' => $events,
        ]);
    }
}
