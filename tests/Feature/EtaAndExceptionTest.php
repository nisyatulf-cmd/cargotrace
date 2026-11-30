<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExternalApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EtaAndExceptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_eta_delay_classification_and_configurable_threshold(): void
    {
        SystemSetting::setValue('delay_threshold_hours', '12');

        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::query()->create(['code' => 'DHL', 'name' => 'DHL', 'mode' => 'MULTIMODAL']);
        $origin = Location::query()->create([
            'code' => 'IDJKT', 'name' => 'Jakarta', 'city' => 'Jakarta', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -6.1, 'longitude' => 106.8,
        ]);
        $dest = Location::query()->create([
            'code' => 'NLRTM', 'name' => 'Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands',
            'type' => 'PORT', 'latitude' => 51.9, 'longitude' => 4.4,
        ]);

        $expected = now()->addDays(5);
        $shipment = Shipment::query()->create([
            'shipment_number' => 'CT-TEST-ETA1',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $operator->id,
            'cargo_type' => 'Machinery',
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(15),
        ]);

        $etaService = app(EtaService::class);
        $evaluated = $etaService->recalculateAndSave($shipment);

        $this->assertTrue($evaluated->is_delayed);
        $this->assertTrue($evaluated->exceeds_delay_threshold);
        $this->assertEquals('MEDIUM', $evaluated->delay_severity);
        $this->assertEquals(15.0, $evaluated->delay_hours);
    }

    public function test_exception_workflow_and_external_api_error_handling(): void
    {
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::query()->create(['code' => 'MSC', 'name' => 'MSC', 'mode' => 'SEA']);
        $origin = Location::query()->create([
            'code' => 'IDJKT', 'name' => 'Jakarta', 'city' => 'Jakarta', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -6.1, 'longitude' => 106.8,
        ]);
        $dest = Location::query()->create([
            'code' => 'NLRTM', 'name' => 'Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands',
            'type' => 'PORT', 'latitude' => 51.9, 'longitude' => 4.4,
        ]);

        Sanctum::actingAs($operator);

        $shipmentId = $this->postJson('/api/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Coffee',
            'expected_arrival_at' => now()->addDays(4)->toIso8601String(),
        ])->json('data.id');

        $exceptionId = $this->postJson("/api/shipments/{$shipmentId}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'title' => 'Customs Hold',
            'description' => 'Pending certificate of origin.',
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/exceptions/{$exceptionId}", [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Document verified and cleared.',
        ])->assertOk()->assertJsonPath('data.status', 'RESOLVED');

        // External API failure must fail gracefully without crashing
        Http::fake([
            '*' => Http::response(null, 503),
        ]);

        $external = app(ExternalApiService::class)->getWeather(51.9244, 4.4777);
        $this->assertFalse($external['ok']);
        $this->assertNotEmpty($external['error']);
    }
}
