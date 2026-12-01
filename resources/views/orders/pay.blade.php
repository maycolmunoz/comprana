<x-app-layout>
    <x-slot name="header">
        <x-base.page-header title="Pagar pedido" />
    </x-slot>

    <x-base.page-container class="py-10 sm:py-12">
        <a
            href="{{ route('orders.index') }}"
            class="text-base-content/40 group mb-5 inline-flex items-center gap-2 text-[10px] font-black tracking-widest uppercase transition-colors hover:text-red-600"
        >
            <x-mary-icon name="o-arrow-left" class="h-3 w-3 transition-transform group-hover:-translate-x-1" />
            Volver a mis pedidos
        </a>

        <div class="mb-8">
            <span class="text-[10px] font-black tracking-[0.3em] text-red-600 uppercase">Paso 2 de 2</span>
            <h2 class="mt-2 text-2xl font-black tracking-tighter uppercase">Resumen del pedido</h2>
            <p class="text-base-content/50 mt-2 text-sm">Revisa tu compra antes de completar el pago.</p>
        </div>

        <x-orders.identity :$order class="mb-8" />

        @if ($error)
            <div class="border-error/20 bg-error/5 mb-8 rounded-3xl border p-6" role="alert">
                <div class="flex items-start gap-4">
                    <x-mary-icon name="o-exclamation-triangle" class="text-error h-6 w-6 shrink-0" />

                    <div>
                        <h3 class="text-lg font-black tracking-tighter uppercase">No pudimos iniciar el pago</h3>
                        <p class="text-base-content/60 mt-2 text-sm">{{ $error }}</p>

                        <div class="mt-5 flex flex-wrap gap-3">
                            <x-mary-button
                                :link="route('orders.pay', ['order' => $order])"
                                label="Reintentar"
                                icon="o-arrow-path"
                                class="btn-primary rounded-xl text-[10px] font-black tracking-widest uppercase"
                            />
                            <x-mary-button
                                :link="route('orders.index')"
                                label="Ver mis pedidos"
                                icon="o-document-text"
                                class="btn-ghost rounded-xl text-[10px] font-black tracking-widest uppercase"
                            />
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-2 xl:gap-10">
            @include('orders.partials.items', [
                'items' => $order->items,
                'total' => $order->total,
            ])

            <x-base.section-card padding="compact" class="lg:sticky lg:top-24">
                <h3 class="mb-2 text-xl font-black tracking-tighter uppercase">Pago seguro</h3>
                <p class="text-base-content/60 mb-6 text-sm">
                    Te llevaremos a Mercado Pago para completar el pago de forma segura. Al terminar, volverás aquí para
                    ver el estado de tu pedido.
                </p>

                <div class="bg-base-content/5 mb-6 flex items-end justify-between gap-4 rounded-2xl p-4">
                    <span class="text-base-content/40 text-[10px] font-bold tracking-widest uppercase">
                        Total a pagar
                    </span>
                    <x-base.price
                        :value="$order->total ?? 0"
                        class="text-2xl font-black tracking-tighter text-red-600"
                    />
                </div>

                @if ($order->hasFailedPayment())
                    <div class="border-error/20 bg-error/5 mb-6 rounded-2xl border p-4" role="alert">
                        <p class="text-sm font-bold">Tu último pago fue {{ $order->failedPaymentLabel() }}.</p>
                        <p class="text-base-content/60 mt-1 text-sm">
                            Puedes intentarlo de nuevo con otro medio de pago.
                        </p>
                    </div>
                @endif

                @if ($checkoutUrl)
                    <x-mary-button
                        :link="$checkoutUrl"
                        external
                        label="Pagar con Mercado Pago"
                        icon="o-credit-card"
                        class="btn-primary h-auto w-full rounded-2xl py-4 text-xs font-black tracking-widest uppercase"
                    />

                    <div class="mt-6 flex flex-col items-center gap-3">
                        <x-mary-button
                            :link="route('orders.index')"
                            label="Volver a mis pedidos"
                            icon="o-document-text"
                            class="btn-ghost rounded-xl text-[10px] font-black tracking-widest uppercase"
                        />

                        <a
                            href="{{ route('orders.complete', ['order' => $order]) }}"
                            class="text-base-content/40 text-[10px] font-black tracking-widest uppercase underline underline-offset-4 transition-colors hover:text-red-600"
                        >
                            ¿Ya pagaste? Verificar estado
                        </a>

                        <p class="text-base-content/40 text-center text-xs leading-relaxed">
                            Tu carrito se conserva para tu próxima compra.
                        </p>
                    </div>
                @elseif ($error)
                    <p class="text-base-content/50 text-sm">
                        El pago se habilitará cuando el detalle del pedido esté listo.
                    </p>
                @else
                    <p class="text-base-content/50 text-sm">El pago no está disponible en este momento.</p>
                @endif
            </x-base.section-card>
        </div>
    </x-base.page-container>
</x-app-layout>
