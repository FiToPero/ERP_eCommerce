<?php

namespace App\Filament\Resources\CategoryWebEcommerces\Pages;

use App\Filament\Resources\CategoryWebEcommerces\CategoryWebEcommerceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCategoryWebEcommerces extends ListRecords
{
    protected static string $resource = CategoryWebEcommerceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
