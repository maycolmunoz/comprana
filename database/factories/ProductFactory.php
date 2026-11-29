<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $images = [
            'products/1.png',
            'products/2.png',
            'products/3.png',
            'products/4.png',
        ];
        shuffle($images);

        return [
            'name' => fake()->sentence(3),
            'images' => $images,
            'description' => fake()->paragraph(),
            'price' => rand(1000, 100000),
            'stock' => rand(100, 1000),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock' => 0,
        ]);
    }
}
