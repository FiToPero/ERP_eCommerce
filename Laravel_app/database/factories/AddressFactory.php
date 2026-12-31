<?php

namespace Database\Factories;

use App\Models\Address;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => $this->faker->randomElement(['shipping', 'billing', 'legal', 'personal']),
            'street' => $this->faker->streetName(),
            'number' => $this->faker->buildingNumber(),
            'floor' => $this->faker->optional()->numerify('##'),
            'apartment' => $this->faker->optional()->randomElement(['A', 'B', 'C']),
            'city' => $this->faker->city(),
            'province' => $this->faker->state(),
            'postal_code' => $this->faker->postcode(),
            'country' => $this->faker->country(),
            'additional_info' => $this->faker->optional()->sentence(),
        ];
    }

    public function shipping(): static
    {
        return $this->state(['type' => 'shipping']);
    }

    public function billing(): static
    {
        return $this->state(['type' => 'billing']);
    }

    public function legal(): static
    {
        return $this->state(['type' => 'legal']);
    }

    public function personal(): static
    {
        return $this->state(['type' => 'personal']);
    }
}
