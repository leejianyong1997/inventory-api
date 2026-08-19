<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_receive_401_from_protected_product_routes(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
        $this->postJson('/api/products', [])->assertUnauthorized();
    }

    public function test_login_returns_a_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'jane@example.com',
            'password' => 'password',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email'],
            ]);

        $this
            ->withToken($response->json('token'))
            ->getJson('/api/products')
            ->assertOk();
    }

    public function test_api_responds_with_json_even_without_accept_header(): void
    {
        // API routes must answer JSON even without an Accept header.
        $this->get('/api/products')->assertUnauthorized();
        $this->post('/api/login', [])->assertUnprocessable();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $this
            ->postJson('/api/login', [
                'email' => 'jane@example.com',
                'password' => 'wrong-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }
}
