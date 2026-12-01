<?php

use App\Models\Product;
use App\Models\Section;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
});

it('renders a product without images', function () {
    $section = Section::create(['name' => 'Sin imágenes']);
    $product = Product::factory()->create([
        'name' => 'Producto sin imagen',
        'images' => null,
        'section_id' => $section->id,
        'stock' => 1,
    ]);

    $this->withoutVite();

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSeeText($product->name);
});

it('shows the placeholder when a product without images is opened', function () {
    $product = Product::factory()->create([
        'name' => 'Producto sin imagen',
        'images' => null,
        'stock' => 1,
    ]);

    Livewire::test('products.details')
        ->call('loadProduct', $product->id)
        ->assertSee('product-placeholder.svg', false);
});

it('switches the main image using full image urls', function () {
    $product = Product::factory()->create([
        'images' => ['products/first.png', 'products/second.png'],
        'stock' => 1,
    ]);

    $html = Livewire::test('products.details')
        ->call('loadProduct', $product->id)
        ->html();

    preg_match_all("/currentImage = '([^']*)'/", $html, $matches);

    expect($matches[1])->not->toBeEmpty()
        ->each->toStartWith('http');
});

it('deletes an image when it is replaced', function () {
    Storage::disk('public')->put('products/old.png', 'old');
    Storage::disk('public')->put('products/new.png', 'new');

    $product = Product::factory()->create([
        'images' => ['products/old.png'],
    ]);

    $product->update(['images' => ['products/new.png']]);

    expect(Storage::disk('public')->exists('products/old.png'))->toBeFalse()
        ->and(Storage::disk('public')->exists('products/new.png'))->toBeTrue();
});

it('keeps an image that another product still uses when it is replaced', function () {
    Storage::disk('public')->put('products/shared.png', 'shared');

    $product = Product::factory()->create([
        'images' => ['products/shared.png'],
    ]);
    Product::factory()->create([
        'images' => ['products/shared.png'],
    ]);

    $product->update(['images' => []]);

    expect(Storage::disk('public')->exists('products/shared.png'))->toBeTrue();
});
