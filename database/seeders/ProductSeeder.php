<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Str;
use App\Models\Supplier;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $phonesCategory = Category::where('slug', 'mobile-phones')->first();

        $appleSupplier = Supplier::where('name', 'Apple Distribution Ltd.')->first();
        $samsungSupplier = Supplier::where('name', 'Samsung Electronics Supply')->first();

        Product::create([
            'name' => 'iPhone 15 Pro',
            'slug' => Str::slug('iPhone 15 Pro'),
            'description' => 'Latest Apple smartphone.',
            'price' => 1299.99,
            'cost_price' => 1000,
            'category_id' => $phonesCategory->id,
            'supplier_id' => $appleSupplier->id,
            'is_active' => true,
            'is_featured' => true,
        ]);

        Product::create([
            'name' => 'Samsung Galaxy S24',
            'slug' => Str::slug('Samsung Galaxy S24'),
            'description' => 'Flagship Samsung device.',
            'price' => 1199.99,
            'cost_price' => 950,
            'category_id' => $phonesCategory->id,
            'supplier_id' => $samsungSupplier->id,
            'is_active' => true,
            'is_featured' => false,
        ]);
    }
}
