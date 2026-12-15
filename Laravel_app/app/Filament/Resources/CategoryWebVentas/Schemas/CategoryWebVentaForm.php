<?php

namespace App\Filament\Resources\CategoryWebVentas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CategoryWebVentaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('is_active')
                    ->columnSpanFull()
                    ->translateLabel(),
                TextInput::make('parent_id')
                    ->integer()
                    ->translateLabel(),
                TextInput::make('name')
                    ->required()
                    ->translateLabel(),
                TextInput::make('slug')
                    ->required()
                    ->translateLabel(),
                Textarea::make('description')
                    ->translateLabel()
                    ->columnSpanFull(),
            ]);
    }
}
