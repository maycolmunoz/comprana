<?php

use App\Enums\OrderStatus;
use App\Models\Order;

it('offers only the next step for a processing order', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Processing]);

    expect($order->statusOptions())->toBe([
        OrderStatus::Processing->value => 'Procesando',
        OrderStatus::InTransit->value => 'En Camino',
    ]);
});

it('offers delivery or failure for an in-transit order', function () {
    $order = Order::factory()->create(['status' => OrderStatus::InTransit]);

    expect($order->statusOptions())->toBe([
        OrderStatus::InTransit->value => 'En Camino',
        OrderStatus::Delivered->value => 'Entregado',
        OrderStatus::NotDelivered->value => 'No Entregado',
    ]);
});

it('offers no next step for a completed order', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Delivered]);

    expect($order->statusOptions())->toBe([
        OrderStatus::Delivered->value => 'Entregado',
    ]);
});
