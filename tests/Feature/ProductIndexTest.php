<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_index_returns_paginated_products_with_category_and_suppliers(): void
    {
        Product::factory(3)
            ->hasAttached(Supplier::factory()->count(2))
            ->create();

        $this
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'sku',
                        'price',
                        'formatted_price',
                        'stock',
                        'category' => ['id', 'name'],
                        'suppliers' => ['*' => ['id', 'name', 'email']],
                    ],
                ],
                'links',
                'meta' => ['current_page', 'per_page', 'total'],
            ]);
    }

    public function test_index_paginates_results(): void
    {
        Product::factory(20)->recycle(Category::factory()->create())->create();

        $this
            ->getJson('/api/products?per_page=5&page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 20);
    }

    public function test_index_filters_by_category(): void
    {
        $electronics = Category::factory()->create();
        $furniture = Category::factory()->create();

        Product::factory(2)->recycle($electronics)->create();
        Product::factory(3)->recycle($furniture)->create();

        $this
            ->getJson("/api/products?category_id={$electronics->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.category.id', $electronics->id)
            ->assertJsonPath('data.1.category.id', $electronics->id);
    }

    public function test_index_filters_by_price_range(): void
    {
        $category = Category::factory()->create();

        Product::factory()->recycle($category)->create(['price' => 5]);
        $match = Product::factory()->recycle($category)->create(['price' => 50]);
        Product::factory()->recycle($category)->create(['price' => 500]);

        $this
            ->getJson('/api/products?min_price=10&max_price=100')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.formatted_price', '$50.00');
    }

    public function test_index_filters_by_stock_level(): void
    {
        $category = Category::factory()->create();

        $outOfStock = Product::factory()->recycle($category)->create(['stock' => 0]);
        $lowStock = Product::factory()->recycle($category)->create(['stock' => 5]);
        $inStock = Product::factory()->recycle($category)->create(['stock' => 50]);

        $this
            ->getJson('/api/products?stock_level=out_of_stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $outOfStock->id);

        $this
            ->getJson('/api/products?stock_level=low')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $lowStock->id);

        $this
            ->getJson('/api/products?stock_level=in_stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inStock->id);
    }

    public function test_index_rejects_invalid_filter_and_pagination_params(): void
    {
        $this->getJson('/api/products?per_page=-1')->assertUnprocessable()->assertJsonValidationErrors('per_page');
        $this->getJson('/api/products?per_page=200')->assertUnprocessable()->assertJsonValidationErrors('per_page');
        $this->getJson('/api/products?page=2abc')->assertUnprocessable()->assertJsonValidationErrors('page');
        $this->getJson('/api/products?search[]=x')->assertUnprocessable()->assertJsonValidationErrors('search');
        $this->getJson('/api/products?category_id[]=1')->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->getJson('/api/products?min_price=abc')->assertUnprocessable()->assertJsonValidationErrors('min_price');
        $this->getJson('/api/products?stock_level=banana')->assertUnprocessable()->assertJsonValidationErrors('stock_level');
    }

    public function test_index_applies_zero_valued_filters(): void
    {
        $category = Category::factory()->create();

        $free = Product::factory()->recycle($category)
            ->create(['name' => 'Free Sample', 'sku' => 'FREE-SMPL-A', 'price' => 0]);
        Product::factory()->recycle($category)
            ->create(['name' => 'Paid Item', 'sku' => 'PAID-ITEM-B', 'price' => 25]);

        $this
            ->getJson('/api/products?max_price=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $free->id);
    }

    public function test_index_search_accepts_the_literal_string_zero(): void
    {
        $category = Category::factory()->create();

        $zero = Product::factory()->recycle($category)
            ->create(['name' => 'Gauge 0 Wire', 'sku' => 'WIRE-GA-ZERO']);
        Product::factory()->recycle($category)
            ->create(['name' => 'Gauge Two Wire', 'sku' => 'WIRE-GA-TWO']);

        $this
            ->getJson('/api/products?search=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $zero->id);
    }

    public function test_index_reports_stock_level_per_product(): void
    {
        $category = Category::factory()->create();
        Product::factory()->recycle($category)->create(['stock' => 0]);

        $this
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.stock_level', 'out_of_stock')
            ->assertJsonPath('data.0.low_stock_threshold', Product::LOW_STOCK_THRESHOLD);
    }

    public function test_index_searches_by_name_or_sku(): void
    {
        $category = Category::factory()->create();

        $keyboard = Product::factory()->recycle($category)
            ->create(['name' => 'Mechanical Keyboard', 'sku' => 'KB-MECH-0100']);
        $mouse = Product::factory()->recycle($category)
            ->create(['name' => 'Wireless Mouse', 'sku' => 'MS-WIRE-0200']);
        Product::factory()->recycle($category)
            ->create(['name' => 'USB Hub', 'sku' => 'HUB-USBC-0300']);

        $this
            ->getJson('/api/products?search=keyboard')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $keyboard->id);

        $this
            ->getJson('/api/products?search=ms-wire')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mouse->id);

        $this
            ->getJson('/api/products?search=no-such-product')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_index_cache_is_invalidated_when_a_product_changes(): void
    {
        $category = Category::factory()->create();
        Product::factory()->recycle($category)->create();

        $this->getJson('/api/products')->assertOk()->assertJsonCount(1, 'data');

        $this
            ->postJson('/api/products', [
                'name' => 'Fresh Product',
                'sku' => 'SKU-FRESH-0001',
                'price' => 9.99,
                'stock' => 3,
                'category_id' => $category->id,
            ])
            ->assertCreated();

        $this->getJson('/api/products')->assertOk()->assertJsonCount(2, 'data');
    }
}
