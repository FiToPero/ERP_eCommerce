<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('parent_id')->translateLabel()
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('name')->translateLabel(),
                TextEntry::make('slug')->translateLabel(),
                TextEntry::make('description')->translateLabel()
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('deleted_at')->translateLabel()
                    ->dateTime()
                    ->visible(fn (Category $record): bool => $record->trashed()),
                TextEntry::make('created_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
