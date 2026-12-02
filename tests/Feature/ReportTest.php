<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_does_not_display_demo_credentials(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertDontSee('AKUN DEMO', false);
        $response->assertDontSee('password123');
        $response->assertSee('admin@cargotrace.test');
        $response->assertSee('operator@cargotrace.test');
        $response->assertSee('customer1@cargotrace.test');
        $response->assertSee('selectAccountEmail', false);
    }

    public function test_admin_and_operator_can_access_reports_and_export_csv_while_customer_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $carrier = Carrier::query()->create(['code' => 'RPT1', 'name' => 'Report Express', 'mode' => 'SEA']);
        $origin = Location::query()->create([
            'code' => 'JKT1', 'name' => 'Tanjung Priok', 'city' => 'Jakarta', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -6.1, 'longitude' => 106.8,
        ]);
        $dest = Location::query()->create([
            'code' => 'RTM1', 'name' => 'Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands',
            'type' => 'PORT', 'latitude' => 51.9, 'longitude' => 4.4,
        ]);

        Shipment::query()->create([
            'shipment_number' => 'CT-RPT-001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Electronics',
            'total_weight_kg' => 500,
            'total_volume_cbm' => 2.5,
            'expected_arrival_at' => now()->addDays(5),
            'estimated_arrival_at' => now()->addDays(6),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 24,
            'delay_severity' => 'MEDIUM',
        ]);

        // Admin & Operator can view reports page and see the sidebar link
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Buat Pengiriman');

        $this->actingAs($operator)->get('/dashboard')
            ->assertOk()
            ->assertSee('Buat Pengiriman');

        $this->actingAs($admin)->get('/reports')
            ->assertOk()
            ->assertSee('Laporan Kinerja Pengiriman')
            ->assertSee('CT-RPT-001');

        $this->actingAs($operator)->get('/reports')
            ->assertOk()
            ->assertSee('Laporan Kinerja Pengiriman')
            ->assertSee('CT-RPT-001');

        // Export CSV works for Admin & Operator
        $csvAdmin = $this->actingAs($admin)->get('/reports/export-csv');
        $csvAdmin->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvAdmin->headers->get('content-type'));
        $this->assertStringContainsString('CT-RPT-001', $csvAdmin->streamedContent());

        $csvOperator = $this->actingAs($operator)->get('/reports/export-csv');
        $csvOperator->assertOk();

        // Customer is forbidden (403)
        $this->actingAs($customer)->get('/reports')->assertStatus(403);
        $this->actingAs($customer)->get('/reports/export-csv')->assertStatus(403);
    }
}
