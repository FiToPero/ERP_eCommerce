<?php

namespace App\Filament\Resources\CategoryWebVentas\Pages;

use App\Filament\Resources\CategoryWebVentas\CategoryWebVentaResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCategoryWebVenta extends ViewRecord
{
    protected static string $resource = CategoryWebVentaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
