<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Shipment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$startDate, $endDate, $status, $carrierId, $delayFilter] = $this->extractFilters($request);

        $shipments = $this->buildFilteredQuery($startDate, $endDate, $status, $carrierId, $delayFilter)
            ->latest('created_at')
            ->get();

        $totalShipments = $shipments->count();
        $deliveredCount = $shipments->where('current_status', Shipment::STATUS_DELIVERED)->count();
        $delayedCount = $shipments->where('is_delayed', true)->count();
        $onTimeCount = $totalShipments - $delayedCount;
        $onTimeRate = $totalShipments > 0 ? round(($onTimeCount / $totalShipments) * 100, 1) : 100;
        $totalExceptions = $shipments->sum(fn (Shipment $shipment) => $shipment->exceptions->count());
        $avgDelayHours = $delayedCount > 0 ? round($shipments->where('is_delayed', true)->avg('delay_hours'), 1) : 0;

        $carriers = Carrier::query()->orderBy('name')->get();
        $statuses = Shipment::STATUSES;

        return view('reports.index', compact(
            'shipments',
            'startDate',
            'endDate',
            'status',
            'carrierId',
            'delayFilter',
            'totalShipments',
            'deliveredCount',
            'delayedCount',
            'onTimeCount',
            'onTimeRate',
            'totalExceptions',
            'avgDelayHours',
            'carriers',
            'statuses'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$startDate, $endDate, $status, $carrierId, $delayFilter] = $this->extractFilters($request);

        $shipments = $this->buildFilteredQuery($startDate, $endDate, $status, $carrierId, $delayFilter)
            ->latest('created_at')
            ->get();

        $fileName = 'CargoTrace_Laporan_Pengiriman_' . Carbon::now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            // Add UTF-8 BOM for Excel compatibility
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No. Pengiriman',
                'Pelanggan',
                'Ekspedisi',
                'Pelabuhan Asal',
                'Pelabuhan Tujuan',
                'Jenis Kargo',
                'Berat (KG)',
                'Volume (CBM)',
                'Tanggal Dibuat',
                'Estimasi Tiba (ETA)',
                'Jadwal Tiba (Expected)',
                'Status Pengiriman',
                'Status Delay',
                'Keterlambatan (Jam)',
                'Tingkat Keparahan',
                'Jumlah Kendala',
            ]);

            foreach ($shipments as $s) {
                fputcsv($handle, [
                    $s->shipment_number,
                    $s->customer?->name ?? '-',
                    $s->carrier?->name ?? '-',
                    $s->originLocation?->name ?? '-',
                    $s->destinationLocation?->name ?? '-',
                    $s->cargo_type ?? '-',
                    $s->total_weight_kg ?? 0,
                    $s->total_volume_cbm ?? 0,
                    $s->created_at?->format('d/m/Y H:i') ?? '-',
                    $s->estimated_arrival_at?->format('d/m/Y H:i') ?? '-',
                    $s->expected_arrival_at?->format('d/m/Y H:i') ?? '-',
                    $s->current_status,
                    $s->is_delayed ? 'TERLAMBAT' : 'TEPAT WAKTU',
                    $s->delay_hours ?? 0,
                    $s->delay_severity ?? '-',
                    $s->exceptions->count(),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function extractFilters(Request $request): array
    {
        $startDate = $request->filled('start_date')
            ? $request->input('start_date')
            : Carbon::now()->subDays(60)->format('Y-m-d');
        $endDate = $request->filled('end_date')
            ? $request->input('end_date')
            : Carbon::now()->addDays(30)->format('Y-m-d');

        return [
            $startDate,
            $endDate,
            $request->input('status'),
            $request->input('carrier_id'),
            $request->input('delay_status'),
        ];
    }

    private function buildFilteredQuery(
        string $startDate,
        string $endDate,
        ?string $status,
        mixed $carrierId,
        ?string $delayFilter
    ): Builder {
        $query = Shipment::query()
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation', 'exceptions'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if (! empty($status)) {
            $query->where('current_status', $status);
        }

        if (! empty($carrierId)) {
            $query->where('carrier_id', $carrierId);
        }

        if ($delayFilter === 'delayed') {
            $query->where('is_delayed', true);
        } elseif ($delayFilter === 'on_time') {
            $query->where('is_delayed', false);
        }

        return $query;
    }
}
