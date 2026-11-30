<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function index(Request $request): View
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return view('dashboard.index', [
            'metrics' => $metrics,
            'scenarioName' => config('cargotrace.scenario_name'),
            'primaryKpi' => config('cargotrace.primary_kpi'),
        ]);
    }

    public function liveMetrics(Request $request): JsonResponse
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return response()->json([
            'success' => true,
            'updated_at' => now()->format('H:i:s'),
            'kpis' => $metrics['kpis'],
            'map_shipments' => $metrics['map_shipments'] ?? [],
        ]);
    }
}
