<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected ?string $pollingInterval = '60s';

    protected ?string $heading = 'Resumen';

    protected function getStats(): array
    {
        return [
            Stat::make('Pedidos', Order::count())
                ->descriptionIcon(Heroicon::OutlinedDocument)
                ->color('primary'),

            Stat::make('Productos', Product::count())
                ->descriptionIcon(Heroicon::OutlinedCircleStack)
                ->color('primary'),

            Stat::make('Usuarios', User::count())
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->color('primary'),
        ];
    }
}
