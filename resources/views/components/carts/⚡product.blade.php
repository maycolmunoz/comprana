<?php

use App\Models\Cart;
use App\Models\Product;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public Product $product;

    #[Locked]
    public Cart $cart;

    public string $quantity = '1';

    public function updateQuantity(): void
    {
        $this->persistQuantity($this->quantity);
    }

    public function increment(): void
    {
        $current = max(1, (int) $this->quantity);

        if ($current >= $this->product->stock) {
            return;
        }

        $this->persistQuantity((string) ($current + 1));
    }

    public function decrement(): void
    {
        $current = (int) $this->quantity;

        if ($current <= 1) {
            return;
        }

        $this->persistQuantity((string) ($current - 1));
    }

    public function removeProduct(): void
    {
        $this->authorize('view', $this->cart);

        $this->cart->products()->detach($this->product->id);

        $this->dispatch('notification', 'Se eliminó el producto');
        $this->dispatch('refresh');
    }

    private function persistQuantity(string $quantity): void
    {
        $this->authorize('view', $this->cart);

        $this->quantity = $quantity;

        $validated = $this->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$this->product->stock],
        ]);

        $this->quantity = (string) (int) $validated['quantity'];

        $this->cart->products()->updateExistingPivot($this->product->id, ['cant' => (int) $this->quantity]);

        $this->dispatch('notification', 'Se actualizó la cantidad del producto');
        $this->dispatch('refresh');
    }
}; ?>

@php
    $displayQuantity = max(0, is_numeric($quantity) ? (int) $quantity : 0);
@endphp

<div class="group bg-base-100 border-base-content/5 hover:shadow-base-content/5 relative flex flex-col gap-6 overflow-hidden rounded-3xl border p-4 transition-all duration-300 hover:shadow-xl sm:flex-row">
    <div class="bg-base-content/5 relative h-48 w-full shrink-0 overflow-hidden rounded-2xl sm:w-48">
        <img
            src="{{ $product->imageUrl() }}"
            alt="{{ $product->name }}"
            class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
        />
        <div class="absolute top-3 left-3">
            <span class="bg-base-100/80 font-outfit rounded-lg border border-white/20 px-3 py-1 text-[10px] font-black tracking-widest uppercase shadow-sm backdrop-blur-md transition-colors group-hover:border-red-600 group-hover:bg-red-600 group-hover:text-white">
                <x-base.price :value="$product->price" class="font-black" symbol-class="text-current" />
            </span>
        </div>
    </div>

    <div class="flex flex-1 flex-col justify-between py-1">
        <div>
            <div class="mb-2 flex items-start justify-between gap-4">
                <h3 class="line-clamp-2 min-w-0 text-xl leading-none font-black tracking-tighter uppercase">
                    {{ $product->name }}
                </h3>
                <x-base.price
                    :value="$product->price * $displayQuantity"
                    class="shrink-0 text-sm font-black tracking-widest text-red-600"
                />
            </div>

            <div class="mt-4 flex flex-wrap gap-4">
                <div class="flex items-center gap-1.5">
                    <x-mary-icon name="o-cube" class="text-base-content/30 h-3.5 w-3.5" />
                    <span class="{{ $displayQuantity > $product->stock ? 'text-error' : 'text-base-content/40' }} text-[10px] font-bold tracking-widest uppercase">
                        {{ $product->stock > 0 ? 'Existencias: '.$product->stock : 'Sin existencias' }}
                    </span>
                </div>
            </div>

            @if ($displayQuantity > $product->stock)
                <p class="text-error mt-2 text-xs" role="alert">
                    @if ($product->stock < 1)
                        Este producto no tiene existencias. Elimínalo o espera reposición.
                    @else
                        Ajusta la cantidad: {{ $product->stock === 1 ? 'solo queda 1 unidad' : "solo quedan {$product->stock} unidades" }}.
                    @endif
                </p>
            @endif
        </div>

        <div class="border-base-content/5 mt-6 flex flex-wrap items-center justify-between gap-6 border-t pt-6">
            <div class="space-y-2">
                <div class="bg-base-content/5 flex items-center gap-1 rounded-xl p-1">
                    <x-mary-button
                        icon="o-minus"
                        wire:click="decrement"
                        :disabled="$displayQuantity <= 1"
                        class="btn-ghost btn-circle btn-sm"
                        aria-label="Disminuir cantidad de {{ $product->name }}"
                    />

                    <input
                        type="number"
                        name="quantities[{{ $product->id }}]"
                        min="1"
                        max="{{ max(1, $product->stock) }}"
                        step="1"
                        required
                        inputmode="numeric"
                        wire:model="quantity"
                        wire:change="updateQuantity"
                        aria-label="Cantidad de {{ $product->name }}"
                        class="text-base-content w-12 border-0 bg-transparent p-0 text-center text-xs font-black tabular-nums focus:ring-0"
                    />

                    <x-mary-button
                        icon="o-plus"
                        wire:click="increment"
                        :disabled="$displayQuantity >= $product->stock"
                        class="btn-ghost btn-circle btn-sm"
                        aria-label="Aumentar cantidad de {{ $product->name }}"
                    />
                </div>

                @error('quantity')
                    <p class="text-error text-xs" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <x-mary-button
                wire:click="removeProduct"
                wire:confirm="¿Seguro deseas eliminar este producto de tu carrito?"
                icon="o-trash"
                label="Quitar"
                class="btn-error btn-outline btn-sm rounded-xl border-red-600/20 text-[10px] font-black tracking-widest text-red-600 uppercase hover:bg-red-600/10"
                aria-label="Eliminar {{ $product->name }} del carrito"
            />
        </div>
    </div>
</div>
