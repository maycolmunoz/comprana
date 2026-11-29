<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\ShieldSeeder;

beforeEach(function () {
    $this->seed(ShieldSeeder::class);
});

it('allows a dispatcher to update an unassigned processing order', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
        'dispatcher_id' => null,
    ]);

    expect($dispatcher->can('update', $order))->toBeTrue();
});

it('allows a dispatcher to update an order assigned to them', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
        'dispatcher_id' => $dispatcher->id,
    ]);

    expect($dispatcher->can('update', $order))->toBeTrue();
});

it('forbids a dispatcher from updating an order assigned to another dispatcher', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $otherDispatcher = User::factory()->create();
    $otherDispatcher->assignRole('despachador');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
        'dispatcher_id' => $otherDispatcher->id,
    ]);

    expect($dispatcher->can('update', $order))->toBeFalse();
});

it('forbids a dispatcher from updating an in-transit order', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::InTransit,
        'dispatcher_id' => $dispatcher->id,
    ]);

    expect($dispatcher->can('update', $order))->toBeFalse();
});

it('allows a delivery user to update an unassigned in-transit order', function () {
    $delivery = User::factory()->create();
    $delivery->assignRole('repartidor');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::InTransit,
        'delivery_id' => null,
    ]);

    expect($delivery->can('update', $order))->toBeTrue();
});

it('allows a delivery user to update an order assigned to them', function () {
    $delivery = User::factory()->create();
    $delivery->assignRole('repartidor');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::InTransit,
        'delivery_id' => $delivery->id,
    ]);

    expect($delivery->can('update', $order))->toBeTrue();
});

it('forbids a delivery user from updating an order assigned to another delivery user', function () {
    $delivery = User::factory()->create();
    $delivery->assignRole('repartidor');

    $otherDelivery = User::factory()->create();
    $otherDelivery->assignRole('repartidor');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::InTransit,
        'delivery_id' => $otherDelivery->id,
    ]);

    expect($delivery->can('update', $order))->toBeFalse();
});

it('forbids a delivery user from updating a processing order', function () {
    $delivery = User::factory()->create();
    $delivery->assignRole('repartidor');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
        'delivery_id' => $delivery->id,
    ]);

    expect($delivery->can('update', $order))->toBeFalse();
});

it('forbids a dispatcher from updating an order without payment', function () {
    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $order = Order::factory()->create([
        'status' => OrderStatus::Processing,
        'dispatcher_id' => null,
        'payment_status' => null,
    ]);

    expect($dispatcher->can('update', $order))->toBeFalse();
});

it('forbids a delivery user from updating an order with a pending payment', function () {
    $delivery = User::factory()->create();
    $delivery->assignRole('repartidor');

    $order = Order::factory()->create([
        'status' => OrderStatus::InTransit,
        'delivery_id' => null,
        'payment_status' => 'pending',
    ]);

    expect($delivery->can('update', $order))->toBeFalse();
});

it('forbids the administrator from updating orders', function () {
    $admin = User::factory()->create();
    $admin->assignRole('administrador');

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
    ]);

    expect($admin->can('Update:Order'))->toBeTrue()
        ->and($admin->can('update', $order))->toBeFalse();
});

it('forbids the administrator from creating or deleting orders', function () {
    $admin = User::factory()->create();
    $admin->assignRole('administrador');

    $order = Order::factory()->paid()->create();

    expect($admin->can('create', Order::class))->toBeFalse()
        ->and($admin->can('delete', $order))->toBeFalse()
        ->and($admin->can('forceDelete', $order))->toBeFalse();
});

it('forbids a user without the update permission from updating orders', function () {
    $user = User::factory()->create();

    $order = Order::factory()->paid()->create([
        'status' => OrderStatus::Processing,
    ]);

    expect($user->can('update', $order))->toBeFalse();
});
