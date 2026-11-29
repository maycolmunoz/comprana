<?php

use App\Enums\OrderStatus;

test('order statuses only transition to their next steps', function (OrderStatus $from, OrderStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    'processing to in transit' => [OrderStatus::Processing, OrderStatus::InTransit, true],
    'processing to delivered' => [OrderStatus::Processing, OrderStatus::Delivered, false],
    'in transit to delivered' => [OrderStatus::InTransit, OrderStatus::Delivered, true],
    'in transit to not delivered' => [OrderStatus::InTransit, OrderStatus::NotDelivered, true],
    'in transit to processing' => [OrderStatus::InTransit, OrderStatus::Processing, false],
    'delivered to in transit' => [OrderStatus::Delivered, OrderStatus::InTransit, false],
]);
