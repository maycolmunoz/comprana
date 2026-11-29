<?php

use App\Models\Product;
use App\Models\Section;
use Illuminate\Support\Facades\Storage;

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
