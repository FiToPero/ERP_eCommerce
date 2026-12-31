<?php

namespace App\Filament\Resources\StockMovements\Schemas;

use App\Models\StockMovement;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class StockMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')->translateLabel()
                    ->label(__('Product'))
                    ->relationship('productDetail', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('storage_id')->translateLabel()
                    ->label(__('Storage'))
                    ->relationship('storage', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('in_out')->translateLabel()
                    ->label(__('In / Out'))
                    ->options(StockMovement::directionOptions())
                    ->required(),
                Select::make('type')->translateLabel()
                    ->options(StockMovement::typeOptions())
                    ->required(),
                TextInput::make('quantity')->translateLabel()
                    ->required()
                    ->numeric(),
                TextInput::make('reference_type')->translateLabel(),
                TextInput::make('reference_id')->translateLabel(),
                DateTimePicker::make('moved_at')->translateLabel()
                    ->required(),
                Textarea::make('note')->translateLabel()
                    ->columnSpanFull(),
                TextInput::make('metadata')->translateLabel(),
            ]);
    }
}
