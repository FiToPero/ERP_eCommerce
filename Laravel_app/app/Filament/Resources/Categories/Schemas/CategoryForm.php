<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use App\Services\CategoryHierarchy;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('parent_id')
                    ->label(__('Parent category'))
                    ->placeholder(__('No parent category (root category)'))
                    ->helperText(__('Leave empty to create a root category.'))
                    ->options(fn (?Category $record): array => app(CategoryHierarchy::class)->parentOptions($record))
                    ->optionsLimit(fn (): int => max(1, Category::query()->count()))
                    ->searchable()
                    ->rule(fn (?Category $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $error = app(CategoryHierarchy::class)->parentError($value, $record);

                        if ($error !== null) {
                            $fail($error);
                        }
                    }),
                TextInput::make('name')->translateLabel()
                    ->required(),
                TextInput::make('slug')->translateLabel()
                    ->required(),
                Textarea::make('description')->translateLabel()
                    ->columnSpanFull(),
            ]);
    }
}
