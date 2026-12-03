<?php

namespace App\Filament\Resources\StockMovements\Tables;

use App\Models\StockMovement;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')->translateLabel()
                    ->label(__('Product'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('storage.name')->translateLabel()
                    ->label(__('Storage'))
                    ->sortable(),
                TextColumn::make('direction')->translateLabel()
                    ->formatStateUsing(fn (?string $state): string => StockMovement::directionOptions()[$state] ?? (string) $state)
                    ->searchable(),
                TextColumn::make('type')->translateLabel()
                    ->formatStateUsing(fn (?string $state): string => StockMovement::typeOptions()[$state] ?? (string) $state)
                    ->searchable(),
                TextColumn::make('quantity')->translateLabel()
                    ->numeric()
                    ->sortable(),
                TextColumn::make('unit_cost')->translateLabel()
                    ->money()
                    ->sortable(),
                TextColumn::make('reference_type')->translateLabel()
                    ->searchable(),
                TextColumn::make('reference_id')->translateLabel()
                    ->searchable(),
                TextColumn::make('moved_at')->translateLabel()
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
