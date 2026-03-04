<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->words(3, true);

        $price = $this->faker->randomFloat(2, 10, 2000);
        $cost  = max(1, round($price * $this->faker->randomFloat(2, 0.55, 0.85), 2));

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name) . '-' . $this->faker->unique()->numberBetween(1000, 9999),
            'description' => $this->faker->optional()->paragraph(),
            'price' => $price,
            'cost_price' => $cost,
            // category_id, supplier_id will be set in seeder
            'is_active' => $this->faker->boolean(90),
            'is_featured' => $this->faker->boolean(15),
        ];
    }
}
