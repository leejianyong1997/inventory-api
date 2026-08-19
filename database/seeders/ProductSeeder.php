<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = Supplier::all();

        Product::factory(30)
            ->recycle(Category::all())
            ->create()
            ->each(function (Product $product) use ($suppliers) {
                $product->suppliers()->attach(
                    $suppliers->random(rand(1, 3))->pluck('id')
                );
            });
    }
}
