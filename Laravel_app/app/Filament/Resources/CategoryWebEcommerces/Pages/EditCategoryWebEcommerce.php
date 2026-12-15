<?php

namespace App\Filament\Resources\CategoryWebEcommerces\Pages;

use App\Filament\Resources\CategoryWebEcommerces\CategoryWebEcommerceResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCategoryWebEcommerce extends EditRecord
{
    protected static string $resource = CategoryWebEcommerceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
