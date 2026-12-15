<?php

namespace Database\Factories;

use App\Models\CategoryWebVenta;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CategoryWebVenta>
 */
class CategoryWebVentaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'is_active' => true,
            'name' => ucfirst($this->faker->unique()->words(2, true)),
            'slug' => Str::slug($this->faker->unique()->words(3, true)),
            'description' => $this->faker->sentence(),
        ];
    }

    public function childOf(CategoryWebVenta $parent): static
    {
        return $this->for($parent, 'parent');
    }
}
