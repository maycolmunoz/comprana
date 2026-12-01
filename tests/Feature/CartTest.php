<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('gives every new user eight carts with the first one active', function () {
    $user = User::factory()->create();

    expect($user->carts()->count())->toBe(8)
        ->and($user->carts()->where('active', true)->count())->toBe(1)
        ->and($user->activeCart->name)->toBe('Carrito 1');
});

it('calculates the cart total from quantities and prices', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $first = Product::factory()->create(['name' => 'Producto A', 'price' => 1500]);
    $second = Product::factory()->create(['name' => 'Producto B', 'price' => 2500]);
    $cart->products()->attach($first, ['cant' => 2]);
    $cart->products()->attach($second, ['cant' => 3]);

    expect($cart->fresh(['products'])->total())->toBe(10500);
});

it('detects cart products above the current stock', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['stock' => 1]);
    $cart->products()->attach($product, ['cant' => 3]);

    expect($cart->fresh(['products'])->productsWithInsufficientStock())->toHaveCount(1);
});

it('updates the cart quantity from the stepper', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['stock' => 5]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    Livewire::test('carts.product', ['product' => $product, 'cart' => $cart, 'quantity' => 1])
        ->call('increment')
        ->assertSet('quantity', '2');

    expect((int) $cart->fresh()->products->first()->pivot->cant)->toBe(2);
});

it('opens the rename modal with the cart name', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();

    actingAs($user);

    Livewire::test('carts.list')
        ->call('editCart', $cart->id)
        ->assertSet('showRenameModal', true)
        ->assertSet('cartName', $cart->name);
});

it('renames the user own cart even when the name does not change', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();

    actingAs($user);

    Livewire::test('carts.list')
        ->set('editingCartId', $cart->id)
        ->set('cartName', $cart->name)
        ->call('renameCart')
        ->assertHasNoErrors();

    expect($cart->fresh()->name)->toBe($cart->name);
});

it('does not rename another user cart', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $cart = $owner->carts()->first();

    actingAs($other);

    Livewire::test('carts.list')
        ->set('editingCartId', $cart->id)
        ->set('cartName', 'Ajeno')
        ->call('renameCart')
        ->assertHasNoErrors();

    expect($cart->fresh()->name)->not->toBe('Ajeno');
});

it('keeps only one active cart', function () {
    $user = User::factory()->create();
    $first = $user->carts()->first();
    $second = $user->carts()->create(['name' => 'Carrito 2', 'active' => false]);

    actingAs($user);

    Livewire::test('carts.list')->call('activateCart', $second->id);

    expect($first->fresh()->active)->toBeFalse()
        ->and($second->fresh()->active)->toBeTrue();
});

it('does not activate another user cart', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $ownerCart = $owner->carts()->create(['name' => 'Carrito 2', 'active' => false]);

    actingAs($other);

    Livewire::test('carts.list')->call('activateCart', $ownerCart->id);

    expect($ownerCart->fresh()->active)->toBeFalse()
        ->and($other->activeCart->id)->not->toBe($ownerCart->id);
});

it('rejects a quantity over the real stock even if the client tampers with the stock property', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Producto D', 'stock' => 3]);

    actingAs($user);

    Livewire::test('products.details')
        ->call('loadProduct', $product->id)
        ->set('stock', 999)
        ->set('quantity', 10)
        ->call('addToCart')
        ->assertHasErrors(['quantity']);

    expect($user->activeCart->products()->whereKey($product->id)->exists())->toBeFalse();
});

it('rejects a quantity greater than stock', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['name' => 'Producto C', 'stock' => 3]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    Livewire::test('carts.product', ['product' => $product, 'cart' => $cart, 'quantity' => 1])
        ->set('quantity', 4)
        ->call('updateQuantity')
        ->assertHasErrors(['quantity']);
});

it('rejects a quantity below one', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['name' => 'Producto E', 'stock' => 3]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    Livewire::test('carts.product', ['product' => $product, 'cart' => $cart, 'quantity' => 1])
        ->set('quantity', 0)
        ->call('updateQuantity')
        ->assertHasErrors(['quantity']);
});

it('rejects an empty quantity instead of crashing', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['name' => 'Producto F', 'stock' => 3]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    Livewire::test('carts.product', ['product' => $product, 'cart' => $cart, 'quantity' => 1])
        ->set('quantity', '')
        ->assertOk()
        ->call('updateQuantity')
        ->assertHasErrors(['quantity']);

    expect((int) $cart->fresh()->products->first()->pivot->cant)->toBe(1);
});

it('rejects a decimal quantity instead of crashing', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['name' => 'Producto G', 'stock' => 3]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    Livewire::test('carts.product', ['product' => $product, 'cart' => $cart, 'quantity' => 1])
        ->set('quantity', '1.5')
        ->assertOk()
        ->call('updateQuantity')
        ->assertHasErrors(['quantity']);

    expect((int) $cart->fresh()->products->first()->pivot->cant)->toBe(1);
});

it('sends a structured notification when adding a product', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Producto I', 'stock' => 5]);

    actingAs($user);

    Livewire::test('products.details')
        ->call('loadProduct', $product->id)
        ->set('quantity', 1)
        ->call('addToCart')
        ->assertDispatched('notification', fn (string $name, array $params): bool => $name === 'notification'
            && ($params['message'] ?? null) === 'Se agregaron 1 de Producto I a tu carrito'
            && ($params['type'] ?? null) === 'success');
});

it('caps adding a product at the available stock and warns', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['name' => 'Producto J', 'stock' => 4]);
    $cart->products()->attach($product, ['cant' => 3]);

    actingAs($user);

    Livewire::test('products.details')
        ->call('loadProduct', $product->id)
        ->set('quantity', 2)
        ->call('addToCart')
        ->assertDispatched('notification', fn (string $name, array $params): bool => $name === 'notification'
            && str_contains((string) ($params['message'] ?? ''), 'Solo se agregaron 1 de 2')
            && ($params['type'] ?? null) === 'warning');

    expect((int) $cart->fresh()->products->first()->pivot->cant)->toBe(4);
});

it('adds the selected quantity when the product is already in the cart', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Producto H', 'stock' => 5]);

    actingAs($user);

    Livewire::test('products.details')
        ->call('loadProduct', $product->id)
        ->set('quantity', 1)
        ->call('addToCart')
        ->set('quantity', 1)
        ->call('addToCart');

    expect((int) $user->activeCart->fresh()->products->first()->pivot->cant)->toBe(2);
});

it('rejects a cart name made only of spaces', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();

    actingAs($user);

    Livewire::test('carts.list')
        ->set('editingCartId', $cart->id)
        ->set('cartName', '  ')
        ->call('renameCart')
        ->assertHasErrors(['cartName']);

    expect($cart->fresh()->name)->toBe($cart->name);
});

it('uses a translated cart name in validation messages', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();

    actingAs($user);

    $component = Livewire::test('carts.list')
        ->set('editingCartId', $cart->id)
        ->set('cartName', '')
        ->call('renameCart');

    expect($component->errors()->first('cartName'))->toContain('nombre del carrito');
});

it('prepares the cart quantities before checkout', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['stock' => 5]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    $this->post(route('orders.prepare', ['cart' => $cart]), [
        'quantities' => [$product->id => 4],
    ])->assertRedirect(route('orders.create', ['cart' => $cart]));

    expect((int) $cart->fresh()->products->first()->pivot->cant)->toBe(4);
});

it('rejects a cart quantity over stock before checkout', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['stock' => 2]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    $this->from(route('carts.show', $cart))
        ->post(route('orders.prepare', ['cart' => $cart]), [
            'quantities' => [$product->id => 3],
        ])
        ->assertRedirect(route('carts.show', $cart))
        ->assertSessionHasErrors('quantities');

    expect((int) $cart->fresh()->products->first()->pivot->cant)->toBe(1);
});

it('rejects malformed cart quantities before checkout', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['stock' => 5]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    $this->from(route('carts.show', $cart))
        ->post(route('orders.prepare', ['cart' => $cart]), [
            'quantities' => [$product->id => '2.5'],
        ])
        ->assertRedirect(route('carts.show', $cart))
        ->assertSessionHasErrors('quantities');

    expect((int) $cart->fresh()->products->first()->pivot->cant)->toBe(1);
});

it('forbids preparing another user cart', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $cart = $owner->carts()->first();

    actingAs($other);

    $this->post(route('orders.prepare', ['cart' => $cart]), [
        'quantities' => [],
    ])->assertForbidden();
});

it('forbids opening another user cart', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $cart = $owner->carts()->first();

    actingAs($other);

    $this->get(route('carts.show', $cart))->assertForbidden();
});

it('does not create a second order when checkout is submitted twice', function () {
    $user = User::factory()->create();
    $cart = $user->carts()->first();
    $product = Product::factory()->create(['stock' => 5]);
    $cart->products()->attach($product, ['cant' => 1]);

    actingAs($user);

    $component = Livewire::test('orders.order', ['cart' => $cart])
        ->set('phone', '3001234567')
        ->set('address', 'Calle 1');

    $component->call('placeOrder')
        ->assertRedirect(route('orders.pay', ['order' => Order::first()]));

    $component->call('placeOrder')
        ->assertRedirect(route('orders.pay', ['order' => Order::first()]));

    expect(Order::count())->toBe(1);
});
