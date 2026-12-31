<?php

namespace Tests\Feature;

use App\Filament\Forms\Components\AddressRepeater;
use App\Filament\Infolists\AddressRepeatableEntry;
use App\Models\Address;
use App\Models\Employee;
use App\Models\Profile;
use App\Models\supplier;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddressPolymorphicRelationshipTest extends TestCase
{
    public function test_profiles_employees_and_suppliers_can_have_multiple_addresses(): void
    {
        foreach ([new Profile, new Employee, new supplier] as $owner) {
            $addresses = $owner->addresses();

            $this->assertInstanceOf(MorphMany::class, $addresses);
            $this->assertSame('addressable_id', $addresses->getForeignKeyName());
            $this->assertSame('addressable_type', $addresses->getMorphType());
        }

        $this->assertInstanceOf(MorphTo::class, (new Address)->addressable());
    }

    public function test_filament_address_components_use_the_polymorphic_relationship(): void
    {
        $this->assertSame('addresses', AddressRepeater::make()->getRelationshipName());
        $this->assertSame('profile.addresses', AddressRepeatableEntry::make('profile.addresses')->getName());
    }

    public function test_employee_factory_creates_addresses_through_the_morph_many_relation(): void
    {
        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('type_identity');
            $table->string('identity_number')->unique();
            $table->string('CUIL')->unique();
            $table->string('phone');
            $table->string('position')->nullable();
            $table->date('birthdate')->nullable();
            $table->string('marital_status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->morphs('addressable');
            $table->string('type');
            $table->string('street')->nullable();
            $table->string('number')->nullable();
            $table->string('floor')->nullable();
            $table->string('apartment')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country')->nullable();
            $table->string('additional_info')->nullable();
            $table->timestamps();
        });

        $employee = Employee::factory()->withAddresses(2)->create();

        $this->assertCount(2, $employee->addresses);
        $this->assertSame($employee->getMorphClass(), $employee->addresses->first()->addressable_type);
    }
}
