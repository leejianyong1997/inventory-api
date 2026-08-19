<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_update_modifies_product_fields_and_suppliers(): void
    {
        $product = Product::factory()
            ->hasAttached(Supplier::factory())
            ->create(['price' => 20, 'stock' => 5]);

        $newSuppliers = Supplier::factory(2)->create();

        $this
            ->putJson("/api/products/{$product->id}", [
                'name' => 'Renamed Product',
                'price' => 42.50,
                'stock' => 12,
                'supplier_ids' => $newSuppliers->pluck('id')->all(),
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed Product')
            ->assertJsonPath('data.formatted_price', '$42.50')
            ->assertJsonPath('data.stock', 12)
            ->assertJsonCount(2, 'data.suppliers');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Renamed Product',
            'price' => 42.50,
            'stock' => 12,
        ]);

        $this->assertSame(
            $newSuppliers->pluck('id')->sort()->values()->all(),
            $product->suppliers()->pluck('suppliers.id')->sort()->values()->all()
        );
    }

    public function test_update_rejects_a_nonexistent_category(): void
    {
        $product = Product::factory()->create();

        $this
            ->putJson("/api/products/{$product->id}", ['category_id' => 9999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }
}
