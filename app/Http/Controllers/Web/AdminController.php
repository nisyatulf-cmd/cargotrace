<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Http\Requests\StoreLocationRequest;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EtaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly EtaService $etaService
    ) {
    }

    public function carriers(): View
    {
        return view('admin.carriers', [
            'carriers' => Carrier::query()->withCount('shipments')->orderBy('name')->paginate(15),
            'modes' => Carrier::MODES,
        ]);
    }

    public function storeCarrier(StoreCarrierRequest $request): RedirectResponse
    {
        $carrier = Carrier::query()->create($request->validated());
        $this->auditService->log($request->user(), 'CARRIER_CREATED', Carrier::class, $carrier->id, null, $carrier->toArray(), $request);

        return redirect()->route('carriers.index')->with('success', "Ekspedisi {$carrier->name} berhasil ditambahkan.");
    }

    public function updateCarrier(Request $request, Carrier $carrier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'string', Rule::in(Carrier::MODES)],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'is_active' => ['required', 'boolean'],
        ]);

        $old = $carrier->only(['name', 'mode', 'is_active']);
        $carrier->update($validated);
        $this->auditService->log($request->user(), 'CARRIER_UPDATED', Carrier::class, $carrier->id, $old, $validated, $request);

        return redirect()->route('carriers.index')->with('success', "Ekspedisi {$carrier->name} diperbarui.");
    }

    public function destroyCarrier(Request $request, Carrier $carrier): RedirectResponse
    {
        if (Shipment::withTrashed()->where('carrier_id', $carrier->id)->exists()) {
            return redirect()->route('carriers.index')->withErrors([
                'carrier' => "Ekspedisi {$carrier->name} tidak dapat dihapus karena masih digunakan pada data pengiriman. Silakan nonaktifkan saja.",
            ]);
        }

        $snapshot = $carrier->toArray();
        $carrier->delete();
        $this->auditService->log($request->user(), 'CARRIER_DELETED', Carrier::class, $carrier->id, $snapshot, null, $request);

        return redirect()->route('carriers.index')->with('success', "Ekspedisi {$carrier->name} dihapus.");
    }

    public function locations(): View
    {
        return view('admin.locations', [
            'locations' => Location::query()
                ->withCount(['originShipments', 'destinationShipments'])
                ->orderBy('country')
                ->orderBy('name')
                ->paginate(15),
            'types' => Location::TYPES,
        ]);
    }

    public function storeLocation(StoreLocationRequest $request): RedirectResponse
    {
        $location = Location::query()->create($request->validated());
        $this->auditService->log($request->user(), 'LOCATION_CREATED', Location::class, $location->id, null, $location->toArray(), $request);

        return redirect()->route('locations.index')->with('success', "Lokasi {$location->name} berhasil ditambahkan.");
    }

    public function updateLocation(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::in(Location::TYPES)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $old = $location->only(['name', 'city', 'country', 'type', 'latitude', 'longitude']);
        $location->update($validated);
        $this->auditService->log($request->user(), 'LOCATION_UPDATED', Location::class, $location->id, $old, $validated, $request);

        return redirect()->route('locations.index')->with('success', "Lokasi {$location->name} diperbarui.");
    }

    public function destroyLocation(Request $request, Location $location): RedirectResponse
    {
        $inUse = Shipment::withTrashed()
            ->where('origin_location_id', $location->id)
            ->orWhere('destination_location_id', $location->id)
            ->exists();

        if ($inUse) {
            return redirect()->route('locations.index')->withErrors([
                'location' => "Lokasi {$location->name} tidak dapat dihapus karena masih digunakan pada rute pengiriman.",
            ]);
        }

        $snapshot = $location->toArray();
        $location->delete();
        $this->auditService->log($request->user(), 'LOCATION_DELETED', Location::class, $location->id, $snapshot, null, $request);

        return redirect()->route('locations.index')->with('success', "Lokasi {$location->name} dihapus.");
    }

    public function exceptions(Request $request): View
    {
        $query = ShipmentException::query()
            ->with(['shipment:id,shipment_number,current_status', 'reporter:id,name', 'resolver:id,name'])
            ->latest('detected_at');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($type = $request->input('exception_type')) {
            $query->where('exception_type', $type);
        }
        if ($severity = $request->input('severity')) {
            $query->where('severity', $severity);
        }
        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', "%{$search}%"));
            });
        }

        return view('admin.exceptions', [
            'exceptions' => $query->paginate(15)->withQueryString(),
            'statuses' => ShipmentException::STATUSES,
            'types' => ShipmentException::TYPES,
            'severities' => ShipmentException::SEVERITIES,
            'filters' => $request->all(),
        ]);
    }

    public function users(): View
    {
        return view('admin.users', [
            'users' => User::query()->orderBy('role')->orderBy('name')->paginate(15),
            'roles' => User::ROLES,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        $this->auditService->log($request->user(), 'USER_CREATED', User::class, $user->id, null, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ], $request);

        return redirect()->route('admin.users')->with('success', "Pengguna {$user->name} berhasil dibuat.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
            'is_active' => ['required', 'boolean'],
            'new_password' => ['nullable', 'string', 'min:8'],
        ]);

        if ((int) $user->id === (int) $request->user()->id && ! (bool) $validated['is_active']) {
            return redirect()->route('admin.users')->withErrors([
                'user' => 'Anda tidak dapat menonaktifkan akun Admin yang sedang digunakan.',
            ]);
        }

        $old = $user->only(['name', 'company_name', 'role', 'is_active']);
        $updates = [
            'role' => $validated['role'],
            'is_active' => $validated['is_active'],
        ];
        if (! empty($validated['name'])) {
            $updates['name'] = $validated['name'];
        }
        if (array_key_exists('company_name', $validated)) {
            $updates['company_name'] = $validated['company_name'];
        }
        if (! empty($validated['new_password'])) {
            $updates['password'] = Hash::make($validated['new_password']);
        }

        $user->update($updates);

        $auditNew = $user->fresh()->only(['name', 'company_name', 'role', 'is_active']);
        $this->auditService->log($request->user(), 'USER_UPDATED', User::class, $user->id, $old, $auditNew, $request);

        return redirect()->route('admin.users')->with('success', "Pengguna {$user->name} diperbarui.");
    }

    public function auditLogs(Request $request): View
    {
        $query = AuditLog::query()->with('user:id,name,email,role')->latest('id');

        if ($action = trim((string) $request->input('action', ''))) {
            $query->where('action', 'like', "%{$action}%");
        }
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        return view('admin.audit-logs', [
            'logs' => $query->paginate(25)->withQueryString(),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'role']),
            'filters' => $request->all(),
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'delayThresholdHours' => $this->etaService->getDelayThresholdHours(),
            'scenarioName' => SystemSetting::getValue('scenario_name', config('cargotrace.scenario_name')),
            'primaryKpi' => SystemSetting::getValue('primary_kpi', config('cargotrace.primary_kpi')),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delay_threshold_hours' => ['required', 'numeric', 'min:0', 'max:168'],
            'scenario_name' => ['required', 'string', 'max:150'],
            'primary_kpi' => ['required', 'string', 'max:150'],
        ]);

        SystemSetting::setValue('delay_threshold_hours', (string) $validated['delay_threshold_hours'], 'Group delay threshold in hours');
        SystemSetting::setValue('scenario_name', $validated['scenario_name'], 'Active group demonstration scenario');
        SystemSetting::setValue('primary_kpi', $validated['primary_kpi'], 'Primary operational KPI');

        $this->auditService->log($request->user(), 'SETTINGS_UPDATED', SystemSetting::class, null, null, $validated, $request);

        return redirect()->route('admin.settings')->with('success', 'Pengaturan skenario & batas keterlambatan diperbarui.');
    }
}
