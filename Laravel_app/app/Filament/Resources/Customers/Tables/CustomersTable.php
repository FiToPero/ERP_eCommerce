<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Address;
use App\Models\Customer;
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

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer_name')->translateLabel()
                    ->searchable(),
                TextColumn::make('type')->translateLabel()
                    ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                        'personal' => __('Personal'),
                        'business' => __('Business'),
                        default => $state,
                    })
                    ->searchable(),
                TextColumn::make('web')->translateLabel()
                    ->searchable(),
                TextColumn::make('addresses_summary')->translateLabel()
                    ->label(__('Addresses'))
                    ->state(fn (Customer $record): array => $record->profile?->addresses
                        ->map(fn (Address $address): string => $address->formatForDisplay())
                        ->all() ?? [])
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->placeholder('-'),
                TextColumn::make('email')->translateLabel()
                    ->label(__('Email address'))
                    ->searchable(),
                TextColumn::make('email_verified_at')->translateLabel()
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('type')->translateLabel()
                    ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                        'personal' => __('Personal'),
                        'business' => __('Business'),
                        default => $state,
                    })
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
                TextColumn::make('deleted_at')->translateLabel()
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
