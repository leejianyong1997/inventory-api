<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_store_creates_a_product_and_returns_201(): void
    {
        $category = Category::factory()->create();
        $suppliers = Supplier::factory(2)->create();

        $response = $this->postJson('/api/products', [
            'name' => 'Mechanical Keyboard',
            'sku' => 'kb-mech-0100',
            'description' => 'A tactile mechanical keyboard.',
            'price' => 129.99,
            'stock' => 25,
            'category_id' => $category->id,
            'supplier_ids' => $suppliers->pluck('id')->all(),
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Mechanical Keyboard')
            ->assertJsonPath('data.sku', 'KB-MECH-0100')
            ->assertJsonPath('data.formatted_price', '$129.99')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonCount(2, 'data.suppliers');

        $this->assertDatabaseHas('products', [
            'name' => 'Mechanical Keyboard',
            'sku' => 'KB-MECH-0100',
            'category_id' => $category->id,
        ]);

        foreach ($suppliers as $supplier) {
            $this->assertDatabaseHas('product_supplier', [
                'product_id' => $response->json('data.id'),
                'supplier_id' => $supplier->id,
            ]);
        }
    }

    public function test_store_fails_validation_with_invalid_payload(): void
    {
        $this
            ->postJson('/api/products', [
                'price' => -5,
                'stock' => 'many',
                'category_id' => 9999,
                'supplier_ids' => [9999],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'sku',
                'price',
                'stock',
                'category_id',
                'supplier_ids.0',
            ]);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_store_rejects_duplicate_sku(): void
    {
        $category = Category::factory()->create();

        $this->postJson('/api/products', [
            'name' => 'Original',
            'sku' => 'SKU-DUP-0001',
            'price' => 10,
            'stock' => 1,
            'category_id' => $category->id,
        ])->assertCreated();

        $this
            ->postJson('/api/products', [
                'name' => 'Copycat',
                'sku' => 'sku-dup-0001',
                'price' => 10,
                'stock' => 1,
                'category_id' => $category->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sku');
    }
}
