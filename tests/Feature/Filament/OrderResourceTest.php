<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->seed(ShieldSeeder::class);

    $this->user = User::factory()->create();
    $this->user->assignRole('administrador');
});

it('can render orders list page', function () {
    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->assertSuccessful();
});

it('can list orders', function () {
    $customer = User::factory()->create();
    $orders = Order::factory()->count(5)->create([
        'customer_id' => $customer->id,
    ]);

    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->assertCanSeeTableRecords($orders);
});

it('can render order table columns', function () {
    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->assertCanRenderTableColumn('status')
        ->assertCanRenderTableColumn('payment_status')
        ->assertCanRenderTableColumn('stock_shortage')
        ->assertCanRenderTableColumn('total')
        ->assertCanRenderTableColumn('user.name')
        ->assertCanRenderTableColumn('invoice');
});

it('renders the invoice as a link', function () {
    $order = Order::factory()->create();

    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->assertSee(route('orders.invoice', ['name' => $order->invoice]), false);
});

it('renders the invoice in the order view modal', function () {
    $order = Order::factory()->create();

    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->mountAction(TestAction::make('view')->table($order))
        ->assertMountedActionModalSee($order->invoiceLabel())
        ->assertMountedActionModalSeeHtml(route('orders.invoice', ['name' => $order->invoice]));
});

it('shows a placeholder when the order has no invoice', function () {
    $order = Order::factory()->paid()->create(['invoice' => null]);

    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->mountAction(TestAction::make('view')->table($order))
        ->assertMountedActionModalSee('Sin factura');
});

it('shows the payment and customer data in the order view modal', function () {
    $order = Order::factory()->paid()->create([
        'payment_id' => '123456',
    ]);

    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->mountAction(TestAction::make('view')->table($order))
        ->assertMountedActionModalSee('Pagado')
        ->assertMountedActionModalSee('123456')
        ->assertMountedActionModalSee($order->user->email);
});

it('warns about missing stock in the order view modal', function () {
    $order = Order::factory()->paid()->create([
        'stock_shortage' => [
            ['title' => 'Café', 'requested' => 2, 'available' => 1],
        ],
    ]);

    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->mountAction(TestAction::make('view')->table($order))
        ->assertMountedActionModalSee('Faltantes de stock')
        ->assertMountedActionModalSee('Café (1 de 2)');
});

it('lets a dispatcher take a processing order', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
        'dispatcher_id' => null,
    ]);

    actingAs($dispatcher);

    Livewire::test(ManageOrders::class)
        ->callAction(TestAction::make('edit')->table($order), [
            'status' => OrderStatus::InTransit->value,
        ])
        ->assertHasNoFormErrors();

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::InTransit)
        ->and($order->dispatcher_id)->toBe($dispatcher->id);
});

it('lets a delivery user deliver an in-transit order', function () {
    $delivery = User::factory()->create();
    $delivery->assignRole('repartidor');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::InTransit,
        'delivery_id' => null,
    ]);

    actingAs($delivery);

    Livewire::test(ManageOrders::class)
        ->callAction(TestAction::make('edit')->table($order), [
            'status' => OrderStatus::Delivered->value,
        ])
        ->assertHasNoFormErrors();

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Delivered)
        ->and($order->delivery_id)->toBe($delivery->id);
});

it('hides the edit action while the payment is pending', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $order = Order::factory()->create([
        'status' => OrderStatus::Processing,
        'dispatcher_id' => null,
        'payment_status' => 'pending',
    ]);

    actingAs($dispatcher);

    Livewire::test(ManageOrders::class)
        ->assertActionHidden(TestAction::make('edit')->table($order));
});

it('hides the edit action for an order assigned to another dispatcher', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $otherDispatcher = User::factory()->create();
    $otherDispatcher->assignRole('despachador');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
        'dispatcher_id' => $otherDispatcher->id,
    ]);

    actingAs($dispatcher);

    Livewire::test(ManageOrders::class)
        ->assertActionHidden(TestAction::make('edit')->table($order));
});

it('rejects a status outside the dispatcher next step', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
        'dispatcher_id' => null,
    ]);

    actingAs($dispatcher);

    Livewire::test(ManageOrders::class)
        ->callAction(TestAction::make('edit')->table($order), [
            'status' => OrderStatus::Delivered->value,
        ])
        ->assertHasFormErrors(['status']);

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Processing)
        ->and($order->dispatcher_id)->toBeNull();
});

it('hides the edit action from the administrator', function () {
    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
    ]);

    actingAs($this->user);

    Livewire::test(ManageOrders::class)
        ->assertActionHidden(TestAction::make('edit')->table($order));
});
