<?php

use App\Models\Product;
use App\Models\Section;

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
