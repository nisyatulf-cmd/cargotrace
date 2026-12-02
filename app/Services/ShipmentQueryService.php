<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Shared server-side search, filtering, sorting, and pagination query builder for shipments.
 */
class ShipmentQueryService
{
    private const SORTABLE_COLUMNS = [
        'created_at',
        'shipment_number',
        'expected_arrival_at',
        'estimated_arrival_at',
        'current_status',
        'delay_hours',
    ];

    public function paginateForUser(User $user, Request $request, int $defaultPerPage = 10): LengthAwarePaginator
    {
        $query = Shipment::query()
            ->with(['customer:id,name,email,company_name', 'carrier:id,code,name,mode', 'originLocation', 'destinationLocation'])
            ->withCount(['exceptions as open_exceptions_count' => function (Builder $q): void {
                $q->whereIn('status', ['OPEN', 'INVESTIGATING']);
            }]);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%")
                    ->orWhere('current_location_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('current_status', $status);
        }

        if ($carrierId = $request->input('carrier_id')) {
            $query->where('carrier_id', $carrierId);
        }

        if ($carrierMode = $request->input('carrier_mode')) {
            $query->whereHas('carrier', fn (Builder $q) => $q->where('mode', $carrierMode));
        }

        if ($originId = $request->input('origin_location_id')) {
            $query->where('origin_location_id', $originId);
        }

        if ($destinationId = $request->input('destination_location_id')) {
            $query->where('destination_location_id', $destinationId);
        }

        if ($request->filled('is_delayed')) {
            $isDelayed = filter_var($request->input('is_delayed'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isDelayed !== null) {
                $query->where('is_delayed', $isDelayed);
            }
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('expected_arrival_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('expected_arrival_at', '<=', $dateTo);
        }

        $sortBy = $request->input('sort_by', 'created_at');
        if (! in_array($sortBy, self::SORTABLE_COLUMNS, true)) {
            $sortBy = 'created_at';
        }

        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        $perPage = min(50, max(5, (int) $request->input('per_page', $defaultPerPage)));

        return $query->paginate($perPage)->withQueryString();
    }
}
