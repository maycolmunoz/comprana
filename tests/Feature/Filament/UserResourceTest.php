<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    $role = Role::create(['name' => 'administrador']);
    $permission = Permission::create(['name' => 'ViewAny:User']);
    $role->givePermissionTo($permission);
    $this->user->assignRole($role);
});

it('can render users list page', function () {
    actingAs($this->user);

    Livewire::test(ListUsers::class)
        ->assertSuccessful();
});

it('can render user creation page', function () {
    $permission = Permission::create(['name' => 'Create:User']);
    $this->user->roles()->first()->givePermissionTo($permission);

    actingAs($this->user);

    Livewire::test(CreateUser::class)
        ->assertSuccessful();
});

it('can create a user', function () {
    $permission = Permission::create(['name' => 'Create:User']);
    $this->user->roles()->first()->givePermissionTo($permission);

    actingAs($this->user);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'roles' => [$this->user->roles()->first()->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(User::class, [
        'email' => 'newuser@example.com',
    ]);
});

it('can render user edit page', function () {
    $permission = Permission::create(['name' => 'Update:User']);
    $this->user->roles()->first()->givePermissionTo($permission);

    $targetUser = User::factory()->create();

    actingAs($this->user);

    Livewire::test(EditUser::class, [
        'record' => $targetUser->getRouteKey(),
    ])
        ->assertSuccessful();
});

it('can update a user password', function () {
    $permission = Permission::create(['name' => 'Update:User']);
    $this->user->roles()->first()->givePermissionTo($permission);

    $targetUser = User::factory()->create();
    $targetUser->assignRole('administrador');

    actingAs($this->user);

    Livewire::test(EditUser::class, [
        'record' => $targetUser->getRouteKey(),
    ])
        ->fillForm(['password' => 'new-password'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('new-password', $targetUser->fresh()->password))->toBeTrue();
});

it('keeps the current password when the field is left empty', function () {
    $permission = Permission::create(['name' => 'Update:User']);
    $this->user->roles()->first()->givePermissionTo($permission);

    $targetUser = User::factory()->create(['password' => 'old-password']);
    $targetUser->assignRole('administrador');

    actingAs($this->user);

    Livewire::test(EditUser::class, [
        'record' => $targetUser->getRouteKey(),
    ])
        ->fillForm(['name' => 'Nombre actualizado'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($targetUser->fresh()->name)->toBe('Nombre actualizado')
        ->and(Hash::check('old-password', $targetUser->fresh()->password))->toBeTrue();
});
