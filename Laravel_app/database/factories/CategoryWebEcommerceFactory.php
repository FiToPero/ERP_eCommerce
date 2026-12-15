<?php

namespace Database\Factories;

use App\Models\CategoryWebEcommerce;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CategoryWebEcommerce>
 */
class CategoryWebEcommerceFactory extends Factory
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

    public function childOf(CategoryWebEcommerce $parent): static
    {
        return $this->for($parent, 'parent');
    }
}
