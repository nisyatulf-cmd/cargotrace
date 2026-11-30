<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingAndStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_transitions_append_history_and_invalid_transitions_are_rejected(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::query()->create(['code' => 'SQC', 'name' => 'SQ Cargo', 'mode' => 'AIR']);
        $origin = Location::query()->create([
            'code' => 'SGSIN', 'name' => 'Singapore Hub', 'city' => 'Singapore', 'country' => 'Singapore',
            'type' => 'AIRPORT', 'latitude' => 1.3644, 'longitude' => 103.9915,
        ]);
        $dest = Location::query()->create([
            'code' => 'DEHAM', 'name' => 'Hamburg Hub', 'city' => 'Hamburg', 'country' => 'Germany',
            'type' => 'AIRPORT', 'latitude' => 53.6304, 'longitude' => 9.9882,
        ]);

        Sanctum::actingAs($operator);

        $shipmentId = $this->postJson('/api/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Medical Goods',
            'expected_arrival_at' => now()->addDays(3)->toIso8601String(),
        ])->json('data.id');

        // Cannot jump directly from CREATED -> DELIVERED
        $this->postJson("/api/shipments/{$shipmentId}/tracking", [
            'event_type' => Shipment::STATUS_DELIVERED,
            'location_name' => 'Hamburg',
            'description' => 'Invalid skip.',
        ])->assertStatus(422);

        // Valid sequential lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        foreach ([Shipment::STATUS_BOOKED, Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_DELIVERED] as $idx => $status) {
            $this->postJson("/api/shipments/{$shipmentId}/tracking", [
                'event_type' => $status,
                'location_name' => $status === Shipment::STATUS_DELIVERED ? 'Hamburg Hub' : 'Singapore Hub',
                'description' => "Step {$status}",
                'occurred_at' => now()->addMinutes($idx + 1)->toIso8601String(),
            ])->assertCreated();
        }

        // Historical events must be preserved (1 initial CREATED + 4 added = 5)
        $this->getJson("/api/shipments/{$shipmentId}/tracking")
            ->assertOk()
            ->assertJsonCount(5, 'data.events');

        // Terminal DELIVERED cannot revert to IN_TRANSIT
        $this->postJson("/api/shipments/{$shipmentId}/tracking", [
            'event_type' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => 'Hamburg Hub',
            'description' => 'Illegal rollback',
            'occurred_at' => now()->addMinutes(10)->toIso8601String(),
        ])->assertStatus(422);
    }
}
