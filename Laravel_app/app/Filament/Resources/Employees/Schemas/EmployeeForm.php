<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Filament\Resources\Users\Schemas\UserForm;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('first_name')->translateLabel()
                    ->required(),
                TextInput::make('last_name')->translateLabel()
                    ->required(),
                TextInput::make('type_identity')->translateLabel()
                    ->required()
                    ->default('DNI'),
                TextInput::make('identity_number')->translateLabel()
                    ->required(),
                TextInput::make('CUIL')->translateLabel()
                    ->label(__('CUIL'))
                    ->required(),
                TextInput::make('phone')->translateLabel()
                    ->tel()
                    ->required(),
                TextInput::make('position')->translateLabel(),
                TextInput::make('address')->translateLabel(),
                TextInput::make('city')->translateLabel(),
                TextInput::make('state')->translateLabel(),
                TextInput::make('country')->translateLabel(),
                TextInput::make('postal_code')->translateLabel(),
                DatePicker::make('birthdate')->translateLabel(),
                TextInput::make('marital_status')->translateLabel(),
                Section::make(__('User employee'))
                    ->relationship('user')
                    ->description(__('User settings.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->mutateRelationshipDataBeforeFillUsing(function (array $data, Section $component): array {
                        $data['role_id'] = $component->getCachedExistingRecord()?->roles()->value('roles.id');

                        return $data;
                    })
                    ->components(UserForm::userFields()),
            ]);
    }
}
