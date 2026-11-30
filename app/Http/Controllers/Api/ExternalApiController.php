<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExternalApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalApiController extends Controller
{
    public function __construct(private readonly ExternalApiService $externalApiService)
    {
    }

    public function geocode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:150'],
        ]);

        $result = $this->externalApiService->geocode($validated['q']);

        return response()->json([
            'success' => $result['ok'],
            'source' => $result['source'],
            'data' => $result['data'],
            'message' => $result['error'] ?? 'Geocoding lookup successful.',
        ], $result['ok'] ? 200 : 502);
    }

    public function weather(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->externalApiService->getWeather(
            (float) $validated['lat'],
            (float) $validated['lon']
        );

        return response()->json([
            'success' => $result['ok'],
            'source' => $result['source'],
            'data' => $result['data'],
            'message' => $result['error'] ?? 'Weather lookup successful.',
        ], $result['ok'] ? 200 : 502);
    }
}
