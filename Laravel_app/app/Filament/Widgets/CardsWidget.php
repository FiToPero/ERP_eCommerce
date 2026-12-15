<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\CategoryWebEcommerce;
use App\Models\CategoryWebVenta;
use App\Models\Product;
use App\Models\Storage;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CardsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('Total Users'), User::count())
                ->description(__('Total number of users in the system.'))
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->chart([10, 20, 15, 30, 25, 40])
                ->color('success'),
            Stat::make(__('Categories'), CategoryWebEcommerce::count() + CategoryWebVenta::count())
                ->description(__('Total number of categories.'))
                ->descriptionIcon(Heroicon::OutlinedTag)
                ->chart([2, 4, 3, 5, 4, 6])
                ->color('info'),
            Stat::make(__('Products'), Product::count())
                ->description(__('Total number of products.'))
                ->descriptionIcon(Heroicon::OutlinedCube)
                ->chart([8, 12, 10, 15, 12, 18])
                ->color('warning'),
            Stat::make(__('Storages'), Storage::count())
                ->description(__('Total number of storages.'))
                ->descriptionIcon(Heroicon::OutlinedArchiveBox)
                ->chart([3, 5, 4, 6, 5, 7])
                ->color('danger'),
        ];
    }
}
