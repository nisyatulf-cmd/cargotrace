<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RouteModeMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_web_login_requires_valid_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-secure@cargotrace.test',
            'password' => Hash::make('supersecret99'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        // Empty password rejected
        $this->post('/login', [
            'email' => $admin->email,
            'password' => '',
        ])->assertSessionHasErrors('password');
        $this->assertGuest();

        // Wrong password rejected
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Correct password succeeds
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'supersecret99',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_shipments_map_and_filter_display_route_modes_laut_darat_udara(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $seaCarrier = Carrier::query()->create(['code' => 'SEA1', 'name' => 'Oceanic Sea', 'mode' => 'SEA']);
        $airCarrier = Carrier::query()->create(['code' => 'AIR1', 'name' => 'Sky Freight', 'mode' => 'AIR']);
        $landCarrier = Carrier::query()->create(['code' => 'LND1', 'name' => 'Trans Trucking', 'mode' => 'LAND']);

        $origin = Location::query()->create([
            'code' => 'IDJKT', 'name' => 'Tanjung Priok', 'city' => 'Jakarta', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -6.1025, 'longitude' => 106.8835,
        ]);
        $dest = Location::query()->create([
            'code' => 'SGSIN', 'name' => 'Singapore Hub', 'city' => 'Singapore', 'country' => 'Singapore',
            'type' => 'PORT', 'latitude' => 1.2644, 'longitude' => 103.8220,
        ]);

        $seaShipment = Shipment::query()->create([
            'shipment_number' => 'CT-SEA-101',
            'customer_id' => $customer->id,
            'carrier_id' => $seaCarrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Container',
            'expected_arrival_at' => now()->addDays(3),
        ]);

        $airShipment = Shipment::query()->create([
            'shipment_number' => 'CT-AIR-102',
            'customer_id' => $customer->id,
            'carrier_id' => $airCarrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Medical',
            'expected_arrival_at' => now()->addDays(1),
        ]);

        $landShipment = Shipment::query()->create([
            'shipment_number' => 'CT-LND-103',
            'customer_id' => $customer->id,
            'carrier_id' => $landCarrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Retail',
            'expected_arrival_at' => now()->addDays(2),
        ]);

        // Index renders all route modes and legend
        $this->actingAs($operator)->get('/shipments')
            ->assertOk()
            ->assertSee('CT-SEA-101')
            ->assertSee('CT-AIR-102')
            ->assertSee('CT-LND-103')
            ->assertSee('Jalur Laut')
            ->assertSee('Jalur Udara')
            ->assertSee('Jalur Darat');

        // Filtering by carrier_mode=AIR returns only air shipment
        $this->actingAs($operator)->get('/shipments?carrier_mode=AIR')
            ->assertOk()
            ->assertSee('CT-AIR-102')
            ->assertDontSee('CT-SEA-101')
            ->assertDontSee('CT-LND-103');

        // Detail map displays route mode label and live endpoint returns carrier_mode
        $this->actingAs($operator)->get("/shipments/{$landShipment->id}")
            ->assertOk()
            ->assertSee('Rute Diambil: Jalur Darat (LAND)');

        $this->actingAs($operator)->getJson("/web-api/shipments/{$seaShipment->id}/live")
            ->assertOk()
            ->assertJsonPath('carrier_mode', 'SEA')
            ->assertJsonPath('carrier_mode_label', 'Jalur Laut');
    }
}
