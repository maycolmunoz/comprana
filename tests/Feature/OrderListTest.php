<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('shows translated order status labels in the filters', function () {
    $buyer = User::factory()->create();

    actingAs($buyer);

    $this->get(route('orders.index'))
        ->assertOk()
        ->assertSeeText('En Camino')
        ->assertSee('status=en_camino', false)
        ->assertDontSeeText('en_camino');
});

it('ignores an unknown order status in the URL', function () {
    $buyer = User::factory()->create();
    $order = Order::factory()->create([
        'customer_id' => $buyer->id,
        'total' => 5000,
    ]);

    actingAs($buyer);

    $this->get(route('orders.index', ['status' => 'no_existe']))
        ->assertOk()
        ->assertSeeText($order->reference())
        ->assertDontSeeText('No hay pedidos con este estado');
});

it('ignores an unknown status set from the interface', function () {
    $buyer = User::factory()->create();

    actingAs($buyer);

    Livewire::test('orders.list')
        ->call('setStatus', 'no_existe')
        ->assertSet('status', '');
});

it('shows a clear empty state when a status filter has no orders', function () {
    $buyer = User::factory()->create();

    actingAs($buyer);

    $this->get(route('orders.index', ['status' => 'entregado']))
        ->assertOk()
        ->assertSeeText('No hay pedidos con este estado')
        ->assertSeeText('Ver todos los pedidos');
});

it('shows the real payment status instead of inferring it from the payment id', function () {
    $buyer = User::factory()->create();
    Order::factory()->create([
        'customer_id' => $buyer->id,
        'payment_id' => 123,
        'payment_status' => 'pending',
        'total' => 5000,
    ]);

    actingAs($buyer);

    Livewire::test('orders.list')
        ->assertSeeText('Pendiente')
        ->assertDontSeeText('Pagado');
});

it('does not show another user orders in the list', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    Order::factory()->create([
        'customer_id' => $owner->id,
        'total' => 5000,
        'address' => 'Calle 99 #1-23',
    ]);

    actingAs($other);

    Livewire::test('orders.list')
        ->assertDontSee('Calle 99 #1-23');
});

it('offers to pay an unpaid order and to check a pending one', function () {
    $buyer = User::factory()->create();
    $unpaid = Order::factory()->create([
        'customer_id' => $buyer->id,
        'payment_id' => null,
        'payment_status' => null,
        'total' => 5000,
    ]);
    $pending = Order::factory()->create([
        'customer_id' => $buyer->id,
        'payment_id' => 123,
        'payment_status' => 'pending',
        'total' => 6000,
    ]);
    $incomplete = Order::factory()->create([
        'customer_id' => $buyer->id,
        'payment_id' => null,
        'payment_status' => 'pending',
        'total' => 7000,
    ]);

    actingAs($buyer);

    Livewire::test('orders.list')
        ->assertSee(route('orders.pay', ['order' => $unpaid]), false)
        ->assertSee(route('orders.pay', ['order' => $incomplete]), false)
        ->assertSee(route('orders.complete', ['order' => $unpaid]), false)
        ->assertSee(route('orders.complete', ['order' => $pending]), false)
        ->assertSeeText('Pagar')
        ->assertSeeText('Reintentar pago')
        ->assertSeeText('Ver pedido');
});

it('does not ask Mercado Pago repeatedly for the same order within a minute', function () {
    $buyer = User::factory()->create();
    Order::factory()->create([
        'customer_id' => $buyer->id,
        'payment_id' => null,
        'payment_status' => null,
        'total' => 5000,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'api.mercadopago.com/v1/payments/search*' => Http::response(['results' => []]),
    ]);

    actingAs($buyer);

    Livewire::test('orders.list')->call('syncPayments');
    Livewire::test('orders.list')->call('syncPayments');

    Http::assertSentCount(1);
});

it('syncs unpaid orders automatically when the list loads', function () {
    Storage::fake('invoices');

    $buyer = User::factory()->create();
    $product = Product::factory()->create(['price' => 5000, 'stock' => 5]);
    $order = Order::factory()->create([
        'customer_id' => $buyer->id,
        'total' => 5000,
        'items' => [
            [
                'id' => (string) $product->id,
                'title' => $product->name,
                'quantity' => 1,
                'unit_price' => 5000,
            ],
        ],
        'payment_id' => 123,
        'payment_status' => 'pending',
        'invoice' => null,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'api.mercadopago.com/v1/payments/search*' => Http::response([
            'results' => [
                [
                    'id' => 123,
                    'status' => 'approved',
                    'external_reference' => (string) $order->id,
                    'transaction_amount' => 5000,
                ],
            ],
        ]),
    ]);

    actingAs($buyer);

    Livewire::test('orders.list')
        ->call('syncPayments')
        ->assertSeeText('Pagado');

    expect($order->fresh()->payment_status)->toBe('approved');
});
