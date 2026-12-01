<?php

use App\Models\Cart;
use App\Models\Order;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public Cart $cart;

    #[Locked]
    public string $checkoutToken = '';

    #[Validate('required|digits:10')]
    public string $phone = '';

    #[Validate('required|min:5|max:255')]
    public string $address = '';

    public function mount(Cart $cart): void
    {
        $this->authorize('view', $cart);

        $this->cart = $cart->load('products');
        $this->checkoutToken = (string) Str::uuid();
        $this->phone = Auth::user()?->phone ?? '';
        $this->address = Auth::user()?->address ?? '';
    }

    public function placeOrder(): void
    {
        $this->authorize('view', $this->cart);
        $this->validate();

        $this->cart->load('products');

        if ($this->cart->products->isEmpty()) {
            $this->dispatch('notification', 'Tu carrito está vacío.');

            return;
        }

        $unavailableProducts = $this->cart->productsWithInsufficientStock();

        if ($unavailableProducts->isNotEmpty()) {
            $this->dispatch('notification', 'Sin stock suficiente: '.$unavailableProducts->pluck('name')->implode(', '));

            return;
        }

        $rateLimitKey = 'place-order:'.Auth::id();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
            $this->dispatch('notification', 'Espera un momento antes de crear otro pedido.');

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        $this->checkoutToken = $this->checkoutToken ?: (string) Str::uuid();

        try {
            $order = Order::create([
                'customer_id' => Auth::id(),
                'checkout_token' => $this->checkoutToken,
                'phone' => $this->phone,
                'address' => $this->address,
                'total' => $this->cart->total(),
                'items' => $this->cart->toOrderItems(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $order = Order::where('checkout_token', $this->checkoutToken)
                ->where('customer_id', Auth::id())
                ->first();

            if (! $order) {
                $this->dispatch('notification', 'No pudimos registrar el pedido. Intenta de nuevo.');

                return;
            }
        }

        $this->redirectRoute('orders.pay', ['order' => $order]);
    }
}; ?>

<div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-10">
    {{-- Contact Form --}}
    <div class="lg:order-2 lg:col-span-7">
        <div class="mb-6">
            <span class="text-[10px] font-black tracking-[0.3em] text-red-600 uppercase">Paso 1 de 2</span>
            <h2 class="mt-2 text-2xl leading-none font-black tracking-tighter uppercase sm:text-3xl">
                Datos de <span class="text-red-600">contacto</span>
            </h2>
            <p class="text-base-content/50 mt-2 text-sm">Confirma dónde quieres recibir tu pedido.</p>
        </div>

        <x-base.section-card padding="compact" accent>
            <form wire:submit.prevent="placeOrder" class="space-y-6">
                <div class="bg-base-content/5 flex items-start gap-3 rounded-2xl p-4">
                    <x-mary-icon name="o-information-circle" class="mt-0.5 h-5 w-5 shrink-0 text-red-600" />
                    <p class="text-base-content/60 text-xs leading-relaxed">
                        Verifica que tu teléfono y dirección sean correctos para garantizar una entrega sin
                        contratiempos.
                    </p>
                </div>

                <div class="space-y-2">
                    <x-mary-input
                        omit-error
                        name="phone"
                        label="Número de teléfono"
                        wire:model="phone"
                        type="tel"
                        inputmode="numeric"
                        autocomplete="tel"
                        maxlength="10"
                        icon="o-phone"
                        placeholder="Tu teléfono de contacto"
                        class="bg-base-content/5 border-none focus:ring-red-600/20"
                    />
                    <x-base.input-error :messages="$errors->get('phone')" />
                </div>

                <div class="space-y-2">
                    <x-mary-input
                        omit-error
                        name="address"
                        label="Dirección de entrega"
                        wire:model="address"
                        autocomplete="street-address"
                        icon="o-map-pin"
                        placeholder="Calle, número, ciudad y detalles adicionales"
                        class="bg-base-content/5 border-none focus:ring-red-600/20"
                    />
                    <x-base.input-error :messages="$errors->get('address')" />
                </div>

                <div class="border-base-content/5 flex flex-col items-stretch gap-4 border-t pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <x-mary-button
                        :link="route('carts.show', $cart->id)"
                        label="Volver al carrito"
                        icon="o-arrow-left"
                        class="btn-ghost w-full justify-start rounded-xl px-2 text-[10px] font-black tracking-widest uppercase sm:w-auto"
                    />

                    <x-mary-button
                        type="submit"
                        label="Continuar al pago"
                        icon-right="o-credit-card"
                        spinner="placeOrder"
                        class="btn-primary h-auto w-full rounded-2xl px-8 py-4 text-xs font-black tracking-widest uppercase sm:w-auto"
                    />
                </div>
            </form>

            <p class="text-base-content/40 mt-8 text-center text-[10px] font-bold tracking-[0.3em] uppercase">
                Usamos tus datos solo para coordinar la entrega
            </p>
        </x-base.section-card>
    </div>

    {{-- Order Summary --}}
    <aside class="lg:order-1 lg:col-span-5">
        <div class="space-y-4 lg:sticky lg:top-24">
            @include('orders.partials.items', [
                'items' => $cart->toOrderItems(),
                'total' => $cart->total(),
                'itemsTitle' => 'Tu pedido',
                'padding' => 'compact',
            ])

            <p class="text-base-content/40 px-2 text-center text-xs leading-relaxed">
                Guardamos este carrito para que puedas repetir tu compra cuando quieras.
            </p>

            <x-mary-button
                :link="route('carts.show', $cart->id)"
                label="Editar productos"
                icon="o-pencil-square"
                class="btn-ghost w-full rounded-2xl text-xs font-black tracking-widest uppercase"
            />
        </div>
    </aside>
</div>
