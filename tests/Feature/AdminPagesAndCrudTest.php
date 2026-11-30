<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesAndCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_all_pages_and_manage_users_carriers_locations(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        // All admin & staff pages render 200 OK
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/shipments')->assertOk();
        $this->actingAs($admin)->get('/shipments/create')->assertOk();
        $this->actingAs($admin)->get('/exceptions')->assertOk();
        $this->actingAs($admin)->get('/carriers')->assertOk();
        $this->actingAs($admin)->get('/locations')->assertOk();
        $this->actingAs($admin)->get('/notifications')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();

        // Operator cannot access Admin-only pages
        $this->actingAs($operator)->get('/exceptions')->assertOk();
        $this->actingAs($operator)->get('/admin/users')->assertStatus(403);
        $this->actingAs($operator)->get('/admin/audit-logs')->assertStatus(403);
        $this->actingAs($operator)->get('/admin/settings')->assertStatus(403);

        // Customer cannot access Staff or Admin pages
        $this->actingAs($customer)->get('/exceptions')->assertStatus(403);
        $this->actingAs($customer)->get('/carriers')->assertStatus(403);
        $this->actingAs($customer)->get('/locations')->assertStatus(403);
        $this->actingAs($customer)->get('/admin/users')->assertStatus(403);

        // Admin can create a new user
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Operator',
            'email' => 'newop@cargotrace.test',
            'password' => 'password123',
            'role' => User::ROLE_OPERATOR,
        ])->assertRedirect('/admin/users');
        $this->assertDatabaseHas('users', ['email' => 'newop@cargotrace.test', 'role' => 'operator']);

        // Carrier & Location safe delete protection when used by a shipment
        $carrier = Carrier::query()->create(['code' => 'TESTC', 'name' => 'Test Carrier', 'mode' => 'SEA']);
        $origin = Location::query()->create([
            'code' => 'ORG1', 'name' => 'Origin Port', 'city' => 'Jakarta', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -6.1, 'longitude' => 106.8,
        ]);
        $dest = Location::query()->create([
            'code' => 'DST1', 'name' => 'Dest Port', 'city' => 'Rotterdam', 'country' => 'Netherlands',
            'type' => 'PORT', 'latitude' => 51.9, 'longitude' => 4.4,
        ]);

        Shipment::query()->create([
            'shipment_number' => 'CT-GUARD-1',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'created_by' => $admin->id,
            'cargo_type' => 'General Cargo',
            'expected_arrival_at' => now()->addDays(5),
        ]);

        // Deleting in-use carrier/location fails gracefully with session error, not 500
        $this->actingAs($admin)->delete("/carriers/{$carrier->id}")->assertSessionHasErrors('carrier');
        $this->actingAs($admin)->delete("/locations/{$origin->id}")->assertSessionHasErrors('location');
        $this->assertDatabaseHas('carriers', ['id' => $carrier->id]);
        $this->assertDatabaseHas('locations', ['id' => $origin->id]);

        // Unused carrier & location delete cleanly
        $unusedCarrier = Carrier::query()->create(['code' => 'FREE', 'name' => 'Unused Carrier', 'mode' => 'AIR']);
        $this->actingAs($admin)->delete("/carriers/{$unusedCarrier->id}")->assertRedirect('/carriers');
        $this->assertDatabaseMissing('carriers', ['id' => $unusedCarrier->id]);
    }

    public function test_notifications_are_created_for_customer_and_staff_and_can_be_marked_read(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $operator = User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $carrier = Carrier::query()->create(['code' => 'NTF1', 'name' => 'Notify Carrier', 'mode' => 'SEA']);
        $origin = Location::query()->create([
            'code' => 'NORG', 'name' => 'Origin', 'city' => 'Jakarta', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -6.1, 'longitude' => 106.8,
        ]);
        $dest = Location::query()->create([
            'code' => 'NDST', 'name' => 'Dest', 'city' => 'Singapore', 'country' => 'Singapore',
            'type' => 'PORT', 'latitude' => 1.26, 'longitude' => 103.8,
        ]);

        // Creating a shipment triggers notifications for customer, operator, and admin
        $this->actingAs($operator)->post('/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Electronics',
            'expected_arrival_at' => now()->addDays(4)->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'type' => 'SHIPMENT_CREATED']);
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'type' => 'SHIPMENT_CREATED']);
        $this->assertDatabaseHas('notifications', ['user_id' => $operator->id, 'type' => 'SHIPMENT_CREATED']);

        $adminNotif = $admin->notifications()->first();
        $this->assertNull($adminNotif->read_at);

        // Customer cannot mark admin's notification as read
        $this->actingAs($customer)->patch("/notifications/{$adminNotif->id}/read")->assertStatus(403);

        // Admin marks notification as read
        $this->actingAs($admin)->patch("/notifications/{$adminNotif->id}/read")->assertRedirect();
        $this->assertNotNull($adminNotif->fresh()->read_at);

        // Mark all read works cleanly
        $this->actingAs($customer)->post('/notifications/read-all')->assertRedirect();
        $this->assertEquals(0, $customer->notifications()->whereNull('read_at')->count());
    }
}
