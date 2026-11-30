<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_via_api_as_customer(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'company_name' => 'PT Nusantara',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', User::ROLE_CUSTOMER)
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type']]);
    }

    public function test_valid_login_returns_token_and_invalid_login_returns_401(): void
    {
        User::factory()->create([
            'email' => 'operator@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_OPERATOR,
        ]);

        $this->postJson('/api/login', [
            'email' => 'operator@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401)
            ->assertJsonPath('success', false);

        $this->postJson('/api/login', [
            'email' => 'operator@example.com',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_unauthenticated_access_to_protected_endpoints_returns_401(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/shipments')->assertStatus(401);
    }
}
