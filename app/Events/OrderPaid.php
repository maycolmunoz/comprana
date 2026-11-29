<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderPaid
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<int, array{id?: int|string, title?: string, quantity?: int|string, unit_price?: float|int|string}>  $items
     */
    public function __construct(public array $items, public Order $order)
    {
        //
    }
}
