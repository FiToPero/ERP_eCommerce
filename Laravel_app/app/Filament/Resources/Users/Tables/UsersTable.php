<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\Address;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->translateLabel()
                    ->searchable(),
                TextColumn::make('email')->translateLabel()
                    ->label(__('Email address'))
                    ->searchable(),
                TextColumn::make('addresses_summary')->translateLabel()
                    ->label(__('Addresses'))
                    ->state(fn (User $record): array => $record->employee?->addresses
                        ->map(fn (Address $address): string => $address->formatForDisplay())
                        ->all() ?? [])
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->placeholder('-'),
                IconColumn::make('is_active')->translateLabel()
                    ->label(__('Active'))
                    ->boolean(),
                TextColumn::make('roles.name')->translateLabel()
                    ->label(__('Roles'))
                    ->badge()
                    ->placeholder(__('No roles assigned')),
                TextColumn::make('email_verified_at')->translateLabel()
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')->translateLabel()
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
