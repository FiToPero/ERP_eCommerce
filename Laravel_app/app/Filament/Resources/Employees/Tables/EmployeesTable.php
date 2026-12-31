<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Models\Address;
use App\Models\Employee;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.user_name')->translateLabel()
                    ->label(__('User name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('first_name')->translateLabel()
                    ->searchable(),
                TextColumn::make('last_name')->translateLabel()
                    ->searchable(),
                TextColumn::make('type_identity')->translateLabel()
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? __($state) : $state)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('identity_number')->translateLabel()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('CUIL')->translateLabel()
                    ->label(__('CUIL'))
                    ->searchable(),
                TextColumn::make('phone')->translateLabel()
                    ->searchable(),
                TextColumn::make('position')->translateLabel()
                    ->searchable(),
                TextColumn::make('addresses_summary')->translateLabel()
                    ->label(__('Addresses'))
                    ->state(fn (Employee $record): array => $record->addresses
                        ->map(fn (Address $address): string => $address->formatForDisplay())
                        ->all())
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('birthdate')->translateLabel()
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('marital_status')->translateLabel()
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? __($state) : $state)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
