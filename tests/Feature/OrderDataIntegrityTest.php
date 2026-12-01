<?php

use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\MercadoPagoService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

it('calculates the order total from the item snapshot', function () {
    $order = Order::factory()->make([
        'items' => [
            ['id' => '1', 'title' => 'Producto A', 'quantity' => 2, 'unit_price' => 1000],
            ['id' => '2', 'title' => 'Producto B', 'quantity' => 3, 'unit_price' => 500],
        ],
    ]);

    expect($order->itemsTotal())->toBe(3500);
});

it('keeps orders when the customer is deleted', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->create(['customer_id' => $customer->id]);

    $customer->delete();

    $order->refresh();

    expect($order->customer_id)->toBeNull();
});

it('keeps orders when an assigned staff user is deleted', function () {
    $dispatcher = User::factory()->create();
    $delivery = User::factory()->create();

    $order = Order::factory()->create([
        'dispatcher_id' => $dispatcher->id,
        'delivery_id' => $delivery->id,
    ]);

    $dispatcher->delete();
    $delivery->delete();

    $order->refresh();

    expect($order->dispatcher_id)->toBeNull()
        ->and($order->delivery_id)->toBeNull();
});

it('generates the missing invoice for an already approved order', function () {
    Storage::fake('invoices');

    config(['services.mercadopago.token' => 'test-token']);

    $buyer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);
    $order = Order::factory()->create([
        'customer_id' => $buyer->id,
        'total' => 2000,
        'items' => [
            [
                'id' => (string) $product->id,
                'title' => $product->name,
                'quantity' => 2,
                'unit_price' => 1000,
            ],
        ],
        'invoice' => null,
        'payment_id' => 123,
        'payment_status' => 'approved',
    ]);

    app(MercadoPagoService::class)->syncPayment($order);

    $order->refresh();

    expect($order->invoice)->not->toBeNull()
        ->and($product->fresh()->stock)->toBe(3);

    Storage::disk('invoices')->assertExists($order->invoice);
});

it('keeps a paid order usable when the invoice lock cannot be acquired', function () {
    $buyer = User::factory()->create();
    $order = Order::factory()->paid()->create([
        'customer_id' => $buyer->id,
        'items' => [
            [
                'id' => '1',
                'title' => 'Producto',
                'quantity' => 1,
                'unit_price' => 1000,
            ],
        ],
        'total' => 1000,
        'invoice' => null,
    ]);

    Cache::shouldReceive('lock')->once()->andThrow(new RuntimeException('Lock unavailable.'));

    $status = app(MercadoPagoService::class)->syncPayment($order);

    expect($status)->toBe('approved')
        ->and($order->fresh()->invoice)->toBeNull();
});

it('does not decrement another product when the ordered product was deleted', function () {
    Storage::fake('invoices');
    Storage::fake('public');

    $ordered = Product::factory()->create(['name' => 'Café', 'stock' => 10]);
    $order = Order::factory()->create([
        'items' => [
            [
                'id' => (string) $ordered->id,
                'title' => 'Café',
                'quantity' => 2,
                'unit_price' => 1000,
            ],
        ],
        'total' => 2000,
        'invoice' => null,
        'payment_status' => 'approved',
    ]);

    $ordered->update(['name' => 'Café Molido']);
    $replacement = Product::factory()->create(['name' => 'Café', 'stock' => 10]);

    $ordered->delete();

    OrderPaid::dispatch($order->items, $order);

    $order->refresh();

    expect($replacement->fresh()->stock)->toBe(10)
        ->and($order->stock_shortage)->toEqual([
            [
                'title' => 'Café',
                'requested' => 2,
                'available' => 0,
            ],
        ]);
});
