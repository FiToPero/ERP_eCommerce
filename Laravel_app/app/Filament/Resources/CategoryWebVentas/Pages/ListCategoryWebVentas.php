<?php

namespace App\Filament\Resources\CategoryWebVentas\Pages;

use App\Filament\Resources\CategoryWebVentas\CategoryWebVentaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCategoryWebVentas extends ListRecords
{
    protected static string $resource = CategoryWebVentaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
