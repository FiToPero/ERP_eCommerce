<?php

namespace App\Filament\Resources\Storages\Schemas;

use App\Models\Storage;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class StorageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')->translateLabel(),
                TextEntry::make('code')->translateLabel(),
                TextEntry::make('description')->translateLabel()
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('location')->translateLabel()
                    ->placeholder('-'),
                IconEntry::make('is_active')->translateLabel()
                    ->boolean(),
                TextEntry::make('created_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')->translateLabel()
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('deleted_at')->translateLabel()
                    ->dateTime()
                    ->visible(fn (Storage $record): bool => $record->trashed()),
            ]);
    }
}
