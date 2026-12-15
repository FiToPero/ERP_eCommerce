<?php

namespace App\Filament\Resources\CategoryWebEcommerces;

use App\Filament\Resources\CategoryWebEcommerces\Pages\CreateCategoryWebEcommerce;
use App\Filament\Resources\CategoryWebEcommerces\Pages\EditCategoryWebEcommerce;
use App\Filament\Resources\CategoryWebEcommerces\Pages\ListCategoryWebEcommerces;
use App\Filament\Resources\CategoryWebEcommerces\Pages\ViewCategoryWebEcommerce;
use App\Filament\Resources\CategoryWebEcommerces\Schemas\CategoryWebEcommerceForm;
use App\Filament\Resources\CategoryWebEcommerces\Schemas\CategoryWebEcommerceInfolist;
use App\Filament\Resources\CategoryWebEcommerces\Tables\CategoryWebEcommercesTable;
use App\Models\CategoryWebEcommerce;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class CategoryWebEcommerceResource extends Resource
{
    protected static ?string $model = CategoryWebEcommerce::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('Category Web Ecommerce');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Web Ecommerce');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Categories');
    }

    public static function form(Schema $schema): Schema
    {
        return CategoryWebEcommerceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CategoryWebEcommerceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CategoryWebEcommercesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategoryWebEcommerces::route('/'),
            'create' => CreateCategoryWebEcommerce::route('/create'),
            'view' => ViewCategoryWebEcommerce::route('/{record}'),
            'edit' => EditCategoryWebEcommerce::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
