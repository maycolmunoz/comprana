<?php

use App\Models\Order;

it('treats an unknown payment status as unpaid', function () {
    $order = Order::factory()->make(['payment_status' => 'nuevo_estado_mp']);

    expect($order->paymentStatus())->toBeNull()
        ->and($order->paymentStatusLabel())->toBe('Sin pago')
        ->and($order->canRetryPayment())->toBeFalse();
});
