<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\Employee;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmployeeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('first_name')->translateLabel(),
                TextEntry::make('last_name')->translateLabel(),
                TextEntry::make('type_identity')->translateLabel()
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? __($state) : $state),
                TextEntry::make('identity_number')->translateLabel(),
                TextEntry::make('CUIL')->translateLabel(),
                TextEntry::make('phone')->translateLabel(),
                TextEntry::make('position')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('address')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('city')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('state')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('country')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('postal_code')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('birthdate')->translateLabel()
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('marital_status')->translateLabel()
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? __($state) : $state)
                    ->placeholder('-'),
                TextEntry::make('created_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                Section::make(__('User information'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('user.id')->translateLabel()
                            ->label(__('ID'))
                            ->placeholder('-'),
                        TextEntry::make('user.user_name')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('user.email')->translateLabel()
                            ->label(__('Email address'))
                            ->placeholder('-'),
                        TextEntry::make('user.roles.name')->translateLabel()
                            ->label(__('Roles'))
                            ->badge()
                            ->placeholder(__('No role')),
                        TextEntry::make('user.type')->translateLabel()
                            ->placeholder('-'),
                        IconEntry::make('user.is_active')->translateLabel()
                            ->boolean()
                            ->visible(fn (Employee $record): bool => $record->user !== null),
                        TextEntry::make('user.email_verified_at')->translateLabel()
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('user.created_at')->translateLabel()
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('user.updated_at')->translateLabel()
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('user.deleted_at')->translateLabel()
                            ->dateTime()
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
