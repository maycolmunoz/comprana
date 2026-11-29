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
        return [
            Stat::make('Pedidos en proceso', Order::where('status', OrderStatus::Processing)->count())
                ->description(OrderStatus::Processing->getLabel())
                ->descriptionIcon(OrderStatus::Processing->getFilamentIcon())
                ->color(OrderStatus::Processing->getColor()),

            Stat::make('Pedidos enviados', Order::where('status', OrderStatus::InTransit)->count())
                ->description(OrderStatus::InTransit->getLabel())
                ->descriptionIcon(OrderStatus::InTransit->getFilamentIcon())
                ->color(OrderStatus::InTransit->getColor()),

            Stat::make('Pedidos completados', Order::where('status', OrderStatus::Delivered)->count())
                ->description(OrderStatus::Delivered->getLabel())
                ->descriptionIcon(OrderStatus::Delivered->getFilamentIcon())
                ->color(OrderStatus::Delivered->getColor()),

            Stat::make('Pedidos incompletos', Order::where('status', OrderStatus::NotDelivered)->count())
                ->description(OrderStatus::NotDelivered->getLabel())
                ->descriptionIcon(OrderStatus::NotDelivered->getFilamentIcon())
                ->color(OrderStatus::NotDelivered->getColor()),
        ];
    }
}
