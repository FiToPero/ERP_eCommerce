<?php

namespace App\Filament\Resources\CategoryWebEcommerces\Pages;

use App\Filament\Resources\CategoryWebEcommerces\CategoryWebEcommerceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCategoryWebEcommerce extends ViewRecord
{
    protected static string $resource = CategoryWebEcommerceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
