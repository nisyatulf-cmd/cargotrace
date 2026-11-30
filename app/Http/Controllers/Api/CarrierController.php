<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Carrier::query()->orderBy('name');

        if ($request->filled('mode')) {
            $query->where('mode', $request->input('mode'));
        }

        return response()->json([
            'success' => true,
            'data' => $query->paginate(20),
        ]);
    }

    public function store(StoreCarrierRequest $request): JsonResponse
    {
        $carrier = Carrier::query()->create($request->validated());

        $this->auditService->log(
            $request->user(),
            'CARRIER_CREATED',
            Carrier::class,
            $carrier->id,
            null,
            $carrier->toArray(),
            $request
        );

        return response()->json([
            'success' => true,
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }
}
