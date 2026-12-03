<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('parent_id')->translateLabel()
                    ->numeric(),
                TextInput::make('name')->translateLabel()
                    ->required(),
                TextInput::make('slug')->translateLabel()
                    ->required(),
                Textarea::make('description')->translateLabel()
                    ->columnSpanFull(),
            ]);
    }
}
