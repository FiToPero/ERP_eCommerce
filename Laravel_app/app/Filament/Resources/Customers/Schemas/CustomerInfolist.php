<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Filament\Infolists\AddressRepeatableEntry;
use App\Models\Customer;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('customer_name')->translateLabel(),
                TextEntry::make('type')->translateLabel(),
                TextEntry::make('web')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('email')->translateLabel()
                    ->label(__('Email address')),
                TextEntry::make('email_verified_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('deleted_at')->translateLabel()
                    ->dateTime()
                    ->visible(fn (Customer $record): bool => $record->trashed()),
                Section::make(__('Profile'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('profile.first_name')->translateLabel()->label(__('First name'))->placeholder('-'),
                        TextEntry::make('profile.last_name')->translateLabel()->label(__('Last name'))->placeholder('-'),
                        TextEntry::make('profile.company_name')->translateLabel()->label(__('Company name'))->placeholder('-'),
                        TextEntry::make('profile.cuit')->translateLabel()->label(__('CUIT'))->placeholder('-'),
                        TextEntry::make('profile.phone')->translateLabel()->label(__('Phone'))->placeholder('-'),
                        TextEntry::make('profile.birthdate')->translateLabel()->label(__('Birthdate'))->date()->placeholder('-'),
                        TextEntry::make('profile.bio')->translateLabel()->label(__('Bio'))->placeholder('-'),
                        TextEntry::make('profile.website')->translateLabel()->label(__('Website'))->placeholder('-'),
                        TextEntry::make('profile.instagram')->translateLabel()->label(__('Instagram'))->placeholder('-'),
                        TextEntry::make('profile.twitter')->translateLabel()->label(__('Twitter'))->placeholder('-'),
                        TextEntry::make('profile.linkedin')->translateLabel()->label(__('LinkedIn'))->placeholder('-'),
                        TextEntry::make('profile.github')->translateLabel()->label(__('GitHub'))->placeholder('-'),
                        TextEntry::make('profile.facebook')->translateLabel()->label(__('Facebook'))->placeholder('-'),
                        AddressRepeatableEntry::make('profile.addresses'),
                    ])
                    ->visible(fn (Customer $record): bool => $record->profile !== null),
                TextEntry::make('profile_missing')->translateLabel()
                    ->label(__('Profile'))
                    ->state('Este cliente no tiene perfil.')
                    ->visible(fn (Customer $record): bool => $record->profile === null),
            ]);
    }
}
