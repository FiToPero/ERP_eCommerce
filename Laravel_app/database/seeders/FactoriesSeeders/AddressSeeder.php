<?php

namespace Database\Seeders\FactoriesSeeders;

use App\Models\Address;
use App\Models\Employee;
use App\Models\Profile;
use App\Models\supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AddressSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Profile::query()->whereDoesntHave('addresses')->get()->each(
            fn (Profile $profile) => $profile->addresses()->save(Address::factory()->personal()->make()),
        );

        Employee::query()->whereDoesntHave('addresses')->get()->each(
            fn (Employee $employee) => $employee->addresses()->save(Address::factory()->personal()->make()),
        );

        supplier::query()->whereDoesntHave('addresses')->get()->each(
            fn (supplier $supplier) => $supplier->addresses()->save(Address::factory()->legal()->make()),
        );
    }
}
