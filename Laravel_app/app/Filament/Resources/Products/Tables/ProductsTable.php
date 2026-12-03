<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Dom\Text;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['images', 'videos']))
            ->columns([
                TextColumn::make('name')->translateLabel()
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('id')->translateLabel()
                    ->label(__('ID'))
                    ->searchable()
                    ->sortable(),
                                    
                TextColumn::make('category.name')->translateLabel()
                    ->label(__('Category'))
                    ->sortable()
                    ->searchable(),

                TextColumn::make('sku')->translateLabel()
                    ->label(__('SKU'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('brand')->translateLabel()
                    ->label(__('Brand'))
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('barcode')->translateLabel()
                    ->label(__('Barcode'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('mpn')->translateLabel()
                    ->label(__('MPN'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('condition')->translateLabel()
                    ->label(__('Condition'))
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? __(ucfirst(str_replace('_', ' ', $state))) : $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new'         => 'success',
                        'refurbished' => 'warning',
                        'used'        => 'danger',
                        default       => 'gray',
                    }),
                ImageColumn::make('imagen')->translateLabel()
                    ->label(__('Image'))
                    ->getStateUsing(fn (Product $record): ?string => $record->images->first()?->url)
                    ->square(),

                IconColumn::make('identifier_exists')->translateLabel()
                    ->label(__('Identifiers'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('availability_date')->translateLabel()
                    ->label(__('Available from'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')->translateLabel()
                    ->label(__('Created'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')->translateLabel()
                    ->label(__('Updated'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('deleted_at')->translateLabel()
                    ->label(__('Deleted'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('condition')->translateLabel()
                    ->label(__('Condition'))
                    ->options([
                        'new'         => __('New'),
                        'refurbished' => __('Refurbished'),
                        'used'        => __('Used'),
                    ]),

                SelectFilter::make('category')->translateLabel()
                    ->label(__('Category'))
                    ->relationship('category', 'name'),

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
