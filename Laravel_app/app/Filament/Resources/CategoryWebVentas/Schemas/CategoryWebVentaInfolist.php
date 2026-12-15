<?php

namespace App\Filament\Resources\CategoryWebVentas\Schemas;

use App\Models\CategoryWebVenta;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CategoryWebVentaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('parent_id')
                    ->numeric()
                    ->placeholder('-'),
                IconEntry::make('is_active')
                    ->boolean()
                    ->placeholder('-')
                    ->translateLabel(),
                TextEntry::make('name')->translateLabel(),
                TextEntry::make('slug')->translateLabel(),
                TextEntry::make('description')->translateLabel()
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('deleted_at')->translateLabel()
                    ->dateTime()
                    ->visible(fn (CategoryWebVenta $record): bool => $record->trashed()),
                TextEntry::make('created_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
