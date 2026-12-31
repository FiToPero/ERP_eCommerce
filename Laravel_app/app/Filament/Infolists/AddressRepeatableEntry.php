<?php

namespace App\Filament\Infolists;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;

class AddressRepeatableEntry
{
    public static function make(string $relationship): RepeatableEntry
    {
        return RepeatableEntry::make($relationship)
            ->label(__('Addresses'))
            ->schema([
                TextEntry::make('type')->translateLabel()
                    ->label(__('Address type'))
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? __(ucfirst($state)) : $state)
                    ->placeholder('-'),
                TextEntry::make('street')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('number')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('floor')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('apartment')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('city')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('province')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('postal_code')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('country')->translateLabel()
                    ->placeholder('-'),
                TextEntry::make('additional_info')->translateLabel()
                    ->label(__('Additional information'))
                    ->placeholder('-')
                    ->columnSpanFull(),
            ])
            ->columns(2)
            ->columnSpanFull();
    }
}
