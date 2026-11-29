<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $labels = [
            OrderStatus::Processing->value => 'Pedidos en proceso',
            OrderStatus::InTransit->value => 'Pedidos enviados',
            OrderStatus::Delivered->value => 'Pedidos completados',
            OrderStatus::NotDelivered->value => 'Pedidos incompletos',
        ];

        return collect(OrderStatus::cases())
            ->map(fn (OrderStatus $status): Stat => Stat::make($labels[$status->value], $counts[$status->value] ?? 0)
                ->description($status->getLabel())
                ->descriptionIcon($status->getFilamentIcon())
                ->color($status->getColor()))
            ->all();
    }
}
