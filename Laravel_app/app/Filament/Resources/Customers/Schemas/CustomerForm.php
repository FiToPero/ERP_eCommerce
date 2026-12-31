<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Filament\Forms\Components\AddressRepeater;
use App\Models\Customer;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('customer_name')->translateLabel()
                    ->required(),
                Select::make('type')->translateLabel()
                    ->default('personal')
                    ->options([
                        'personal' => __('Personal'),
                        'business' => __('Business'),
                    ]),
                Select::make('web')->translateLabel()
                    ->required()
                    ->options([
                        env('FRONTEND_URL_WEB_01') => env('FRONTEND_URL_WEB_01'),
                        env('FRONTEND_URL_WEB_02') => env('FRONTEND_URL_WEB_02'),
                    ])
                    ->helperText(__('Website origin, for example https://store.example.')),
                TextInput::make('email')->translateLabel()
                    ->label(__('Email address'))
                    ->email()
                    ->required(),
                TextInput::make('password')->translateLabel()
                    ->password()
                    ->revealable()
                    ->visibleOn('create')
                    ->required()
                    ->dehydrated(fn (?string $state, string $operation): bool => filled($state) && $operation === 'create')
                    ->same('passwordConfirmation')
                    ->validationAttribute('password'),
                TextInput::make('passwordConfirmation')->translateLabel()
                    ->label(__('Confirm password'))
                    ->password()
                    ->revealable()
                    ->visibleOn('create')
                    ->required()
                    ->dehydrated(false),
                DateTimePicker::make('email_verified_at')->translateLabel()
                    ->visibleOn('edit'),
                Toggle::make('profile_enabled')->translateLabel()
                    ->label(__('Add profile'))
                    ->live()
                    ->dehydrated(false)
                    ->visible(fn (?Customer $record): bool => ! $record?->profile()->exists())
                    ->columnSpanFull(),
                Section::make(__('Profile'))
                    ->relationship('profile')
                    ->visible(fn (Get $get, ?Customer $record): bool => (bool) $get('profile_enabled') || (bool) $record?->profile()->exists())
                    ->description(__('Profile settings.'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('first_name')->translateLabel()
                            ->label(__('First name'))
                            ->maxLength(255),
                        TextInput::make('last_name')->translateLabel()
                            ->label(__('Last name'))
                            ->maxLength(255),
                        TextInput::make('company_name')->translateLabel()
                            ->label(__('Company name'))
                            ->maxLength(255),
                        TextInput::make('cuit')->translateLabel()
                            ->label(__('CUIT'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')->translateLabel()
                            ->label(__('Phone'))
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('birthdate')->translateLabel()
                            ->label(__('Birthdate')),
                        Textarea::make('bio')->translateLabel()
                            ->label(__('Bio')),
                        TextInput::make('website')->translateLabel()
                            ->label(__('Website'))
                            ->maxLength(255),
                        TextInput::make('instagram')->translateLabel()
                            ->label(__('Instagram'))
                            ->maxLength(255),
                        TextInput::make('twitter')->translateLabel()
                            ->label(__('Twitter'))
                            ->maxLength(255),
                        TextInput::make('linkedin')->translateLabel()
                            ->label(__('LinkedIn'))
                            ->maxLength(255),
                        TextInput::make('github')->translateLabel()
                            ->label(__('GitHub'))
                            ->maxLength(255),
                        TextInput::make('facebook')->translateLabel()
                            ->label(__('Facebook'))
                            ->maxLength(255),
                        AddressRepeater::make(),
                    ]),
            ]);
    }
}
