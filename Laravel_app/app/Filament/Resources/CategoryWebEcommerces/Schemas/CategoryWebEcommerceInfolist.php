<?php

namespace App\Filament\Resources\CategoryWebEcommerces\Schemas;

use App\Models\CategoryWebEcommerce;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CategoryWebEcommerceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('parent_id')->translateLabel()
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
                    ->visible(fn (CategoryWebEcommerce $record): bool => $record->trashed()),
                TextEntry::make('created_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
