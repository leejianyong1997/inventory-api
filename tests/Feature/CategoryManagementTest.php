<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_receive_401_from_category_write_routes(): void
    {
        $category = Category::factory()->create();

        $this->postJson('/api/categories', ['name' => 'Audio'])->assertUnauthorized();
        $this->putJson("/api/categories/{$category->id}", ['name' => 'Audio'])->assertUnauthorized();
        $this->deleteJson("/api/categories/{$category->id}")->assertUnauthorized();
    }

    public function test_store_creates_a_category_and_returns_201(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this
            ->postJson('/api/categories', [
                'name' => 'Audio',
                'description' => 'Headsets and speakers.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Audio')
            ->assertJsonPath('data.description', 'Headsets and speakers.');

        $this->assertDatabaseHas('categories', ['name' => 'Audio']);
    }

    public function test_store_fails_validation_without_a_name(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this
            ->postJson('/api/categories', ['description' => 'No name given.'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_store_rejects_duplicate_name(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Category::factory()->create(['name' => 'Audio']);

        $this
            ->postJson('/api/categories', ['name' => 'Audio'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_update_modifies_a_category(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $category = Category::factory()->create(['name' => 'Audoi']);

        $this
            ->putJson("/api/categories/{$category->id}", ['name' => 'Audio'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Audio');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Audio']);
    }

    public function test_update_allows_keeping_own_name_but_rejects_anothers(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $audio = Category::factory()->create(['name' => 'Audio']);
        Category::factory()->create(['name' => 'Video']);

        $this
            ->putJson("/api/categories/{$audio->id}", ['name' => 'Audio'])
            ->assertOk();

        $this
            ->putJson("/api/categories/{$audio->id}", ['name' => 'Video'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_destroy_deletes_an_unused_category_and_returns_204(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $category = Category::factory()->create();

        $this
            ->deleteJson("/api/categories/{$category->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_destroy_is_blocked_when_category_has_products(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $this
            ->deleteJson("/api/categories/{$category->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_destroy_is_blocked_when_category_has_soft_deleted_products(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id])->delete();

        $this
            ->deleteJson("/api/categories/{$category->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_renaming_a_category_invalidates_cached_product_pages(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $category = Category::factory()->create(['name' => 'Old name']);
        Product::factory()->create(['category_id' => $category->id]);

        $this
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.category.name', 'Old name');

        $this->putJson("/api/categories/{$category->id}", ['name' => 'New name'])->assertOk();

        $this
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.category.name', 'New name');
    }
}
