<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class AddressRepeater
{
    public static function make(): Repeater
    {
        return Repeater::make('addresses')
            ->label(__('Addresses'))
            ->relationship()
            ->schema([
                Select::make('type')->translateLabel()
                    ->label(__('Address type'))
                    ->options([
                        'shipping' => __('Shipping'),
                        'billing' => __('Billing'),
                        'legal' => __('Legal'),
                        'personal' => __('Personal'),
                    ])
                    ->default('personal')
                    ->required(),
                TextInput::make('street')->translateLabel()
                    ->label(__('Street')),
                TextInput::make('number')->translateLabel()
                    ->label(__('Number')),
                TextInput::make('floor')->translateLabel()
                    ->label(__('Floor')),
                TextInput::make('apartment')->translateLabel()
                    ->label(__('Apartment')),
                TextInput::make('city')->translateLabel()
                    ->label(__('City')),
                TextInput::make('province')->translateLabel()
                    ->label(__('Province')),
                TextInput::make('postal_code')->translateLabel()
                    ->label(__('Postal code')),
                TextInput::make('country')->translateLabel()
                    ->label(__('Country')),
                Textarea::make('additional_info')->translateLabel()
                    ->label(__('Additional information'))
                    ->columnSpanFull(),
            ])
            ->columns(2)
            ->defaultItems(0)
            ->addActionLabel(__('Add address'))
            ->columnSpanFull();
    }
}
