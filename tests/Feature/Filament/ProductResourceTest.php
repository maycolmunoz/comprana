<?php

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);

    foreach (range(1, 4) as $image) {
        Storage::disk('public')->put("products/{$image}.png", 'fake');
    }

    $this->seed(ShieldSeeder::class);

    $this->user = User::factory()->create();
    $this->user->assignRole('administrador');
});

it('can render products list page', function () {
    $section = Section::create(['name' => 'Test Section']);
    Product::factory()->create(['section_id' => $section->id]);

    actingAs($this->user);

    Livewire::test(ListProducts::class)
        ->assertSuccessful();
});

it('can render the product view modal with images', function () {
    $section = Section::create(['name' => 'Test Section']);
    $product = Product::factory()->create(['section_id' => $section->id]);

    actingAs($this->user);

    Livewire::test(ListProducts::class)
        ->mountAction(TestAction::make('view')->table($product))
        ->assertMountedActionModalSee($product->name);
});

it('can rename a product', function () {
    $section = Section::create(['name' => 'Test Section']);
    $product = Product::factory()->create(['section_id' => $section->id]);

    actingAs($this->user);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['name' => 'Producto renombrado'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->fresh()->name)->toBe('Producto renombrado');
});

it('deletes the product images when deleting a product', function () {
    $section = Section::create(['name' => 'Test Section']);
    $product = Product::factory()->create(['section_id' => $section->id]);

    actingAs($this->user);

    Livewire::test(ListProducts::class)
        ->callAction(TestAction::make('delete')->table($product));

    expect(Product::find($product->id))->toBeNull()
        ->and(Storage::disk('public')->exists('products/1.png'))->toBeFalse();
});

it('keeps images that another product still uses', function () {
    $section = Section::create(['name' => 'Test Section']);
    $product = Product::factory()->create(['section_id' => $section->id]);
    $otherProduct = Product::factory()->create(['section_id' => $section->id]);

    actingAs($this->user);

    Livewire::test(ListProducts::class)
        ->callAction(TestAction::make('delete')->table($product));

    expect(Storage::disk('public')->exists('products/1.png'))->toBeTrue();

    Livewire::test(ListProducts::class)
        ->callAction(TestAction::make('delete')->table($otherProduct));

    expect(Storage::disk('public')->exists('products/1.png'))->toBeFalse();
});

it('rejects a duplicate product name', function () {
    $section = Section::create(['name' => 'Test Section']);
    Product::factory()->create(['name' => 'Producto existente', 'section_id' => $section->id]);
    $product = Product::factory()->create(['section_id' => $section->id]);

    actingAs($this->user);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['name' => 'Producto existente'])
        ->call('save')
        ->assertHasFormErrors(['name']);

    expect($product->fresh()->name)->not->toBe('Producto existente');
});

it('rejects negative prices and stock', function () {
    $section = Section::create(['name' => 'Test Section']);
    $product = Product::factory()->create(['section_id' => $section->id]);

    actingAs($this->user);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['price' => -1, 'stock' => -1])
        ->call('save')
        ->assertHasFormErrors(['price', 'stock']);
});
