<?php

use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Spatie\Permission\Models\Role;

it('creates the application roles with spanish names', function () {
    $this->seed(ShieldSeeder::class);

    expect(Role::pluck('name')->all())
        ->toContain('administrador', 'despachador', 'repartidor')
        ->not->toContain('admin', 'dispatcher', 'delivery');
});

it('recognizes the dispatcher and delivery roles in spanish', function () {
    $this->seed(ShieldSeeder::class);

    $dispatcher = User::factory()->create();
    $dispatcher->assignRole('despachador');

    $delivery = User::factory()->create();
    $delivery->assignRole('repartidor');

    expect($dispatcher->isDispatcher())->toBeTrue()
        ->and($dispatcher->isDelivery())->toBeFalse()
        ->and($delivery->isDelivery())->toBeTrue()
        ->and($delivery->isDispatcher())->toBeFalse();
});
