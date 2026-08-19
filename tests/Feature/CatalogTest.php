<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_receive_401_from_catalog_routes(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->getJson('/api/suppliers')->assertUnauthorized();
    }

    public function test_categories_index_lists_all_categories_with_product_counts(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $categories = Category::factory(4)->create();
        Product::factory(2)->create(['category_id' => $categories->first()->id]);

        $this
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure(['data' => ['*' => ['id', 'name', 'products_count']]])
            ->assertJsonFragment(['id' => $categories->first()->id, 'products_count' => 2]);
    }

    public function test_suppliers_index_lists_all_suppliers_with_product_counts(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $suppliers = Supplier::factory(3)->create();
        Product::factory()->create()->suppliers()->attach($suppliers->first());

        $this
            ->getJson('/api/suppliers')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => ['*' => ['id', 'name', 'email', 'products_count']]])
            ->assertJsonFragment(['id' => $suppliers->first()->id, 'products_count' => 1]);
    }

    public function test_panel_page_is_served(): void
    {
        $this->get('/')->assertOk()->assertSee('Stockroom Console');
    }
}
