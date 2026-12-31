<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Customer;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'type_identity' => $this->faker->randomElement(['DNI', 'Passport', 'Other']),
            'identity_number' => $this->faker->unique()->numerify('##########'),
            'company_name' => $this->faker->company(),
            'CUIT' => $this->faker->unique()->numerify('##-########-#'),
            'phone' => $this->faker->phoneNumber(),
            'birthdate' => $this->faker->date(),
            'bio' => $this->faker->text(),
            'website' => $this->faker->url(),
            'instagram' => $this->faker->userName(),
            'twitter' => $this->faker->userName(),
            'linkedin' => $this->faker->userName(),
            'github' => $this->faker->userName(),
            'facebook' => $this->faker->userName(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    public function withAddresses(int $count = 1): static
    {
        return $this->has(Address::factory()->personal()->count($count), 'addresses');
    }
}
