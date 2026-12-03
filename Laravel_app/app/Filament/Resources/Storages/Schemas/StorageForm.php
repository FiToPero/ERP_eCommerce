<?php

namespace App\Filament\Resources\Storages\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class StorageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->translateLabel()
                    ->required(),
                TextInput::make('code')->translateLabel()
                    ->required(),
                Textarea::make('description')->translateLabel()
                    ->columnSpanFull(),
                TextInput::make('location')->translateLabel(),
                Toggle::make('is_active')->translateLabel()
                    ->required(),
                TextInput::make('metadata')->translateLabel(),
            ]);
    }
}
