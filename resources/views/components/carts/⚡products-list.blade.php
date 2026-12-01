<?php

use App\Models\Cart;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public Cart $cart;

    public function mount(Cart $cart): void
    {
        $this->authorize('view', $cart);

        $this->cart = $cart->load('products');
    }

    #[On('refresh')]
    public function refresh(): void
    {
        $this->cart->load('products');
    }

    public function hasStockIssues(): bool
    {
        return $this->cart->productsWithInsufficientStock()->isNotEmpty();
    }
}; ?>

<div>
    @php
        $itemCount = $cart->products->count();
        $total = $cart->total();
        $hasStockIssues = $this->hasStockIssues();
    @endphp

    <div class="border-base-content/5 mb-8 flex flex-col gap-4 border-b pb-6 md:flex-row md:items-end md:justify-between">
        <div class="min-w-0">
            <a
                href="{{ route('carts.index') }}"
                class="text-base-content/40 group mb-4 inline-flex items-center gap-2 text-[10px] font-black tracking-widest uppercase transition-colors hover:text-red-600"
            >
                <x-mary-icon name="o-arrow-left" class="h-3 w-3 transition-transform group-hover:-translate-x-1" />
                Volver a mis carritos
            </a>
            <h2 class="truncate text-2xl leading-none font-black tracking-tighter uppercase sm:text-3xl">
                {{ $cart->name }}
            </h2>
            <p class="text-base-content/50 mt-2 text-sm">Revisa y ajusta tu selección antes de pagar.</p>
        </div>

        <x-mary-badge
            value="{{ $itemCount }} {{ $itemCount === 1 ? 'artículo' : 'artículos' }}"
            class="badge-neutral self-start rounded-xl px-4 py-3 text-[10px] font-black tracking-widest uppercase md:self-auto"
        />
    </div>

    @if ($cart->products->isNotEmpty())
        @if ($errors->has('quantities'))
            <div class="border-error/20 bg-error/5 text-error mb-6 rounded-2xl border p-4 text-sm font-bold" role="alert">
                {{ $errors->first('quantities') }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('orders.prepare', ['cart' => $cart]) }}"
            class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-8 xl:gap-10"
            x-data
            @submit="
                if (! window.__livewirePending || ! window.__livewireWhenIdle) {
                    return;
                }

                $event.preventDefault();
                window.__livewireWhenIdle(() => $el.requestSubmit());
            "
        >
            @csrf

            <div class="space-y-6 lg:col-span-7 xl:col-span-8">
                @foreach ($cart->products as $product)
                    <livewire:carts.product :key="$product->id" :$product :quantity="$product->pivot->cant" :$cart />
                @endforeach
            </div>

            <div class="lg:col-span-5 xl:col-span-4">
                <div class="space-y-4 lg:sticky lg:top-24">
                    <x-base.section-card padding="compact" accent>
                        <h3 class="mb-8 text-xl font-black tracking-tighter uppercase">Resumen del pedido</h3>

                        @if ($hasStockIssues)
                            <div class="border-warning/20 bg-warning/10 text-warning mb-6 rounded-2xl border p-4" role="alert">
                                <p class="text-xs font-black tracking-widest uppercase">Revisa las cantidades</p>
                                <p class="mt-1 text-xs leading-relaxed">
                                    Algunos productos ya no tienen existencias suficientes. Ajusta o elimina esos
                                    productos para continuar.
                                </p>
                            </div>
                        @endif

                        <div class="mb-8 space-y-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-base-content/40 text-[10px] font-bold tracking-widest uppercase">Subtotal</span>
                                <x-base.price :value="$total" class="font-black tabular-nums" />
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-base-content/40 text-[10px] font-bold tracking-widest uppercase">Envío</span>
                                <span class="text-success text-[10px] font-bold tracking-widest uppercase">Gratis</span>
                            </div>
                        </div>

                        <div class="border-base-content/5 mb-8 border-t pt-6">
                            <div class="flex items-end justify-between gap-4">
                                <span class="text-sm font-black tracking-tighter uppercase">Total final</span>
                                <div class="text-right">
                                    <x-base.price
                                        :value="$total"
                                        class="text-4xl font-black tracking-tighter text-red-600"
                                    />
                                    <p class="text-base-content/40 mt-1 text-[10px] font-bold tracking-widest uppercase">
                                        IVA e impuestos incluidos
                                    </p>
                                </div>
                            </div>
                        </div>

                        @if ($hasStockIssues)
                            <x-mary-button
                                label="Revisa las cantidades"
                                icon="o-exclamation-triangle"
                                disabled
                                class="btn-warning h-auto w-full rounded-2xl py-4 text-sm font-black tracking-widest uppercase"
                            />
                        @else
                            <x-mary-button
                                type="submit"
                                label="Finalizar compra"
                                icon-right="o-arrow-right"
                                class="btn-primary h-auto w-full rounded-2xl py-4 text-sm font-black tracking-widest uppercase"
                            />
                        @endif

                        <p class="text-base-content/40 mt-4 text-center text-xs leading-relaxed">
                            Tu carrito se conserva después de comprar para tu próxima compra.
                        </p>
                    </x-base.section-card>
                </div>
            </div>
        </form>
    @else
        <x-base.empty-state
            icon="o-shopping-cart"
            title="Tu carrito está vacío"
            description="Agrega productos desde la tienda para comenzar tu compra."
            :link="route('products.index')"
            link-label="Explorar catálogo"
        />
    @endif
</div>
