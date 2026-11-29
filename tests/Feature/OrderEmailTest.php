<?php

use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderEmailNotification;
use Illuminate\Support\Facades\Notification;

it('notifies the customer when a payment is approved', function () {
    Notification::fake();

    $buyer = User::factory()->create();
    $order = Order::factory()->create(['customer_id' => $buyer->id]);

    OrderPaid::dispatch([], $order);

    Notification::assertSentTo($buyer, OrderEmailNotification::class);
});
