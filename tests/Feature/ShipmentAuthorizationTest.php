<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $customerA;
    private User $customerB;
    private Carrier $carrier;
    private Location $origin;
    private Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $this->customerA = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->customerB = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->carrier = Carrier::query()->create([
            'code' => 'MAEU',
            'name' => 'Maersk Line',
            'mode' => 'SEA',
        ]);

        $this->origin = Location::query()->create([
            'code' => 'IDJKT',
            'name' => 'Tanjung Priok',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1025,
            'longitude' => 106.8835,
        ]);

        $this->destination = Location::query()->create([
            'code' => 'NLRTM',
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'type' => 'PORT',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
        ]);
    }

    public function test_operator_can_create_shipment_and_validation_enforced(): void
    {
        Sanctum::actingAs($this->operator);

        // Same origin & destination should fail validation (422)
        $this->postJson('/api/shipments', [
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->origin->id,
            'cargo_type' => 'Electronics',
            'expected_arrival_at' => now()->addDays(5)->toIso8601String(),
        ])->assertStatus(422);

        // Valid shipment creation returns 201
        $this->postJson('/api/shipments', [
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Electronics',
            'expected_arrival_at' => now()->addDays(5)->toIso8601String(),
        ])->assertCreated()
            ->assertJsonPath('data.current_status', Shipment::STATUS_CREATED);
    }

    public function test_customer_cannot_create_update_delete_or_view_other_customer_shipment(): void
    {
        Sanctum::actingAs($this->operator);

        $shipmentResponse = $this->postJson('/api/shipments', [
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Coffee Beans',
            'expected_arrival_at' => now()->addDays(7)->toIso8601String(),
        ]);
        $shipmentId = $shipmentResponse->json('data.id');

        // Customer A can view own shipment
        Sanctum::actingAs($this->customerA);
        $this->getJson("/api/shipments/{$shipmentId}")->assertOk();
        $this->postJson('/api/shipments', [])->assertStatus(403);
        $this->putJson("/api/shipments/{$shipmentId}", ['cargo_type' => 'Hacked'])->assertStatus(403);
        $this->deleteJson("/api/shipments/{$shipmentId}")->assertStatus(403);

        // Customer B cannot view Customer A's shipment
        Sanctum::actingAs($this->customerB);
        $this->getJson("/api/shipments/{$shipmentId}")->assertStatus(403);
    }

    public function test_web_dashboard_and_shipment_detail_render_without_blade_errors(): void
    {
        $shipment = Shipment::query()->create([
            'shipment_number' => 'CT-WEB-1',
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Electronics',
            'expected_arrival_at' => now()->addDays(4),
            'estimated_arrival_at' => now()->addDays(4),
        ]);

        $this->actingAs($this->operator)->get('/dashboard')->assertOk();
        $this->actingAs($this->operator)->get('/shipments')->assertOk();
        $this->actingAs($this->operator)->get("/shipments/{$shipment->id}")->assertOk();
        $this->actingAs($this->operator)->getJson('/web-api/dashboard/metrics')->assertOk()->assertJsonPath('success', true);
        $this->actingAs($this->operator)->getJson("/web-api/shipments/{$shipment->id}/live")->assertOk()->assertJsonPath('success', true);
        $this->actingAs($this->customerB)->get("/shipments/{$shipment->id}")->assertStatus(403);
        $this->actingAs($this->customerB)->getJson("/web-api/shipments/{$shipment->id}/live")->assertStatus(403);

        // Creating shipment from web form with blank optional item row must succeed
        $this->actingAs($this->operator)->post('/shipments', [
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Coffee Beans',
            'expected_arrival_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'items' => [
                ['sku' => '', 'name' => '', 'quantity' => 1, 'unit_weight_kg' => ''],
            ],
        ])->assertRedirect();
    }
}
