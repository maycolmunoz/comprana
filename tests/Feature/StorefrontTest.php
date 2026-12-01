<?php

use App\Models\Product;
use App\Models\Section;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('shows out of stock products as sold out', function () {
    $section = Section::create(['name' => 'Agotados']);
    Product::factory()->outOfStock()->create([
        'name' => 'Producto agotado',
        'section_id' => $section->id,
    ]);

    $this->withoutVite();

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSeeText('Producto agotado')
        ->assertSeeText('Agotado');
});

it('ignores array query parameters in the storefront filters', function () {
    $this->withoutVite();

    $this->get(route('products.index', [
        'search' => ['x'],
        'section' => ['x'],
    ]))
        ->assertOk()
        ->assertDontSee('Array');
});

it('handles malformed UTF-8 query parameters in the storefront', function () {
    $this->withoutVite();

    $this->get('/tienda?search=%FF')->assertOk();
    $this->get('/tienda?section=%FF')->assertOk();
    $this->get('/tienda?order=%FF')->assertOk();
});

it('limits an oversized search term in the results header', function () {
    $search = str_repeat('x', 500);

    $this->withoutVite();

    $this->get(route('products.index', ['search' => $search]))
        ->assertOk()
        ->assertSee(Str::limit($search, 80), false)
        ->assertDontSee($search);
});

it('treats percent and underscore as literal search characters', function () {
    Product::factory()->create(['name' => '100% natural']);
    Product::factory()->create(['name' => 'Arroz blanco']);

    $this->withoutVite();

    $this->get(route('products.index', ['search' => '%']))
        ->assertOk()
        ->assertSeeText('100% natural')
        ->assertDontSeeText('Arroz blanco');

    $this->get(route('products.index', ['search' => '_']))
        ->assertOk()
        ->assertDontSeeText('Arroz blanco');
});

it('resets pagination when changing the price order', function () {
    Livewire::test('products.list')
        ->set('search', 'a')
        ->call('setPage', 2)
        ->call('setOrder', 'desc')
        ->assertSet('order', 'desc')
        ->assertSet('paginators.page', 1);
});

it('reflects section changes immediately in the storefront filters', function () {
    $section = Section::create(['name' => 'Sección original']);

    $this->withoutVite();

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSeeText('Sección original');

    $section->update(['name' => 'Sección renombrada']);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSeeText('Sección renombrada')
        ->assertDontSeeText('Sección original');
});
