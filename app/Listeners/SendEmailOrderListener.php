<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Notifications\OrderEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendEmailOrderListener implements ShouldQueue
{
    public function handle(OrderPaid $event): void
    {
        try {
            $event->order->customer?->notify(new OrderEmailNotification($event->order));
        } catch (Throwable $exception) {
            Log::warning('Could not send the order notification.', [
                'order_id' => $event->order->id,
                'reason' => $exception->getMessage(),
            ]);
        }
    }
}
