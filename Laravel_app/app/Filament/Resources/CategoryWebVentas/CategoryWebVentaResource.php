<?php

namespace App\Filament\Resources\CategoryWebVentas;

use App\Filament\Resources\CategoryWebVentas\Pages\CreateCategoryWebVenta;
use App\Filament\Resources\CategoryWebVentas\Pages\EditCategoryWebVenta;
use App\Filament\Resources\CategoryWebVentas\Pages\ListCategoryWebVentas;
use App\Filament\Resources\CategoryWebVentas\Pages\ViewCategoryWebVenta;
use App\Filament\Resources\CategoryWebVentas\Schemas\CategoryWebVentaForm;
use App\Filament\Resources\CategoryWebVentas\Schemas\CategoryWebVentaInfolist;
use App\Filament\Resources\CategoryWebVentas\Tables\CategoryWebVentasTable;
use App\Models\CategoryWebVenta;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class CategoryWebVentaResource extends Resource
{
    protected static ?string $model = CategoryWebVenta::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('Category Web Venta');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Web Venta');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Categories');
    }

    public static function form(Schema $schema): Schema
    {
        return CategoryWebVentaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CategoryWebVentaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CategoryWebVentasTable::configure($table);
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
            'index' => ListCategoryWebVentas::route('/'),
            'create' => CreateCategoryWebVenta::route('/create'),
            'view' => ViewCategoryWebVenta::route('/{record}'),
            'edit' => EditCategoryWebVenta::route('/{record}/edit'),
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
