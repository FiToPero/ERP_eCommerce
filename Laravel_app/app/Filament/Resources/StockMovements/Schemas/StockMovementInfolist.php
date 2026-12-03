<?php

namespace App\Filament\Resources\StockMovements\Schemas;

use App\Models\StockMovement;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class StockMovementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('product.name')->translateLabel()
                    ->label(__('Product')),
                TextEntry::make('storage_id')->translateLabel()
                    ->numeric(),
                TextEntry::make('direction')->translateLabel()
                    ->formatStateUsing(fn (?string $state): string => StockMovement::directionOptions()[$state] ?? (string) $state),
                TextEntry::make('type')->translateLabel()
                    ->formatStateUsing(fn (?string $state): string => StockMovement::typeOptions()[$state] ?? (string) $state),
                TextEntry::make('quantity')->translateLabel()
                    ->numeric(),
                TextEntry::make('unit_cost')->translateLabel()
                    ->money()
                    ->placeholder('-'),
                TextEntry::make('reference_type')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('reference_id')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('moved_at')->translateLabel()
                    ->dateTime(),
                TextEntry::make('note')->translateLabel()
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('deleted_at')->translateLabel()
                    ->dateTime()
                    ->visible(fn (StockMovement $record): bool => $record->trashed()),
            ]);
    }
}
