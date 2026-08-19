<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_receive_401_from_supplier_write_routes(): void
    {
        $supplier = Supplier::factory()->create();

        $this->postJson('/api/suppliers', ['name' => 'Acme'])->assertUnauthorized();
        $this->putJson("/api/suppliers/{$supplier->id}", ['name' => 'Acme'])->assertUnauthorized();
        $this->deleteJson("/api/suppliers/{$supplier->id}")->assertUnauthorized();
    }

    public function test_store_creates_a_supplier_and_returns_201(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this
            ->postJson('/api/suppliers', [
                'name' => 'Acme Components',
                'email' => 'sales@acme.test',
                'phone' => '+1 555 0100',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Acme Components')
            ->assertJsonPath('data.email', 'sales@acme.test')
            ->assertJsonPath('data.phone', '+1 555 0100');

        $this->assertDatabaseHas('suppliers', ['name' => 'Acme Components']);
    }

    public function test_store_fails_validation_with_invalid_payload(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this
            ->postJson('/api/suppliers', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_store_requires_a_unique_email(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Supplier::factory()->create(['email' => 'sales@acme.test']);

        $this
            ->postJson('/api/suppliers', ['name' => 'No Email Co'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this
            ->postJson('/api/suppliers', ['name' => 'Copycat Co', 'email' => 'sales@acme.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_update_allows_keeping_own_email_but_rejects_anothers(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $acme = Supplier::factory()->create(['email' => 'sales@acme.test']);
        Supplier::factory()->create(['email' => 'sales@other.test']);

        $this
            ->putJson("/api/suppliers/{$acme->id}", ['email' => 'sales@acme.test'])
            ->assertOk();

        $this
            ->putJson("/api/suppliers/{$acme->id}", ['email' => 'sales@other.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_update_modifies_a_supplier(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $supplier = Supplier::factory()->create();

        $this
            ->putJson("/api/suppliers/{$supplier->id}", ['name' => 'Renamed Co'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed Co');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'name' => 'Renamed Co']);
    }

    public function test_destroy_deletes_supplier_and_detaches_products(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create();
        $product->suppliers()->attach($supplier);

        $this
            ->deleteJson("/api/suppliers/{$supplier->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseMissing('product_supplier', ['supplier_id' => $supplier->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_renaming_a_supplier_invalidates_cached_product_pages(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $supplier = Supplier::factory()->create(['name' => 'Old supplier']);
        $product = Product::factory()->create();
        $product->suppliers()->attach($supplier);

        $this
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.suppliers.0.name', 'Old supplier');

        $this->putJson("/api/suppliers/{$supplier->id}", ['name' => 'New supplier'])->assertOk();

        $this
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.suppliers.0.name', 'New supplier');
    }
}
