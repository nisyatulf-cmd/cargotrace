<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;

class TrackingController extends Controller
{
    public function __construct(private readonly TrackingService $trackingService)
    {
    }

    public function index(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $events = $shipment->trackingEvents()
            ->with(['location', 'creator:id,name,role'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'shipment_id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'current_status' => $shipment->current_status,
                'current_location_name' => $shipment->current_location_name,
                'events' => $events,
            ],
        ]);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('addTracking', $shipment);

        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Tracking event recorded successfully.',
            'data' => $event,
        ], 201);
    }
}
