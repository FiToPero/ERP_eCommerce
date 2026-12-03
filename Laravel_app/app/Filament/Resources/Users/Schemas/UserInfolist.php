<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')->translateLabel(),
                TextEntry::make('email')->translateLabel()
                    ->label(__('Email address')),
                TextEntry::make('roles.name')->translateLabel()
                    ->label(__('Roles'))
                    ->badge()
                    ->placeholder(__('No role')),
                TextEntry::make('email_verified_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                IconEntry::make('is_active')->translateLabel()
                    ->label(__('Active'))
                    ->boolean(), 
                TextEntry::make('created_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('deleted_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                Section::make(__('Employee profile'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('employee.id')->translateLabel()
                            ->label(__('ID'))
                            ->placeholder('-'),
                        TextEntry::make('employee.first_name')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.last_name')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.type_identity')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.identity_number')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.CUIL')->translateLabel()
                            ->label(__('CUIL'))
                            ->placeholder('-'),
                        TextEntry::make('employee.phone')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.position')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.address')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.city')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.state')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.country')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.postal_code')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.birthdate')->translateLabel()
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('employee.marital_status')->translateLabel()
                            ->placeholder('-'),
                        TextEntry::make('employee.created_at')->translateLabel()
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('employee.updated_at')->translateLabel()
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('employee.deleted_at')->translateLabel()
                            ->dateTime()
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
