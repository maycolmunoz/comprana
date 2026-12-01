<x-app-layout>
    <x-slot name="header">
        <x-base.page-header title="Detalle del pedido" />
    </x-slot>

    @php
        $paymentStatus = $order->paymentStatus();
        $isApproved = $order->isPaid();
        $isPending = $order->isPaymentPending();
        $isMissing = $order->isPaymentMissing();
        $canRetry = $order->canRetryPayment();

        $paymentTitle = $isMissing ? 'Pago no iniciado' : ($paymentStatus?->getTitle() ?? 'Pago no iniciado');

        $paymentDescription = $isMissing
            ? 'Aún no registramos un pago para este pedido. Si acabas de pagar, espera unos segundos y actualiza el estado antes de intentarlo de nuevo.'
            : ($paymentStatus?->getDescription() ?? '');

        $paymentIcon = $isMissing ? 'o-credit-card' : ($paymentStatus?->getIcon() ?? 'o-credit-card');
        $paymentStatusClasses = $isMissing
            ? 'bg-base-content/5 text-base-content/60'
            : ($paymentStatus?->getIconClasses() ?? 'bg-base-content/5 text-base-content/60');
    @endphp

    <x-base.page-container class="py-10 sm:py-12">
        <a
            href="{{ route('orders.index') }}"
            class="text-base-content/40 group mb-5 inline-flex items-center gap-2 text-[10px] font-black tracking-widest uppercase transition-colors hover:text-red-600"
        >
            <x-mary-icon name="o-arrow-left" class="h-3 w-3 transition-transform group-hover:-translate-x-1" />
            Volver a mis pedidos
        </a>

        <x-orders.identity :$order class="mb-8" />

        @if ($isApproved && filled($order->stock_shortage))
            <div class="bg-warning/10 text-warning border-warning/20 mb-8 rounded-3xl border p-6" role="alert">
                <div class="flex items-start gap-4">
                    <x-mary-icon name="o-exclamation-triangle" class="mt-0.5 h-6 w-6 shrink-0" />

                    <div>
                        <p class="text-xs font-black tracking-widest uppercase">Revisión de stock</p>
                        <p class="mt-1 text-sm leading-relaxed">
                            Tu pago fue aprobado, pero no había existencias suficientes de: {{ $order->stockShortageLabel() }}.
                            Nuestro equipo te contactará para completar el pedido.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 xl:gap-8">
            <div class="lg:col-span-7 xl:col-span-8">
                @include('orders.partials.items', [
                    'items' => $order->items,
                    'total' => $order->total,
                ])
            </div>

            <aside class="space-y-6 lg:col-span-5 xl:col-span-4">
                <x-base.section-card padding="compact">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $paymentStatusClasses }}">
                            <x-mary-icon :name="$paymentIcon" class="h-6 w-6" />
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-xl font-black tracking-tighter uppercase">{{ $paymentTitle }}</h2>
                            <p class="text-base-content/60 mt-2 text-sm leading-relaxed">{{ $paymentDescription }}</p>
                        </div>
                    </div>

                    @if ($isPending)
                        <p id="payment-refresh-message" class="text-base-content/40 mt-4 text-xs" aria-live="polite">
                            Actualizando el estado automáticamente…
                        </p>
                    @endif

                    <div class="mt-6 space-y-3">
                        @if ($canRetry)
                            <x-mary-button
                                :link="route('orders.pay', ['order' => $order])"
                                :label="$isMissing ? 'Pagar ahora' : 'Reintentar pago'"
                                icon="o-credit-card"
                                class="btn-primary w-full rounded-2xl text-xs font-black tracking-widest uppercase"
                            />
                        @endif

                        @if ($order->invoice)
                            <x-mary-button
                                :link="route('orders.invoice', ['name' => $order->invoice])"
                                label="Factura PDF"
                                icon="o-document-text"
                                external
                                class="btn-ghost w-full rounded-2xl text-xs font-black tracking-widest uppercase"
                            />
                        @endif

                        @if ($isMissing)
                            <x-mary-button
                                label="Actualizar estado"
                                icon="o-arrow-path"
                                onclick="window.location.reload()"
                                class="btn-ghost w-full rounded-2xl text-xs font-black tracking-widest uppercase"
                            />
                        @endif

                        @if ($isPending)
                            <x-mary-button
                                id="refresh-payment"
                                label="Actualizar estado"
                                icon="o-arrow-path"
                                onclick="window.location.reload()"
                                class="btn-ghost hidden w-full rounded-2xl text-xs font-black tracking-widest uppercase"
                            />
                        @endif
                    </div>

                    <div class="border-base-content/5 mt-6 border-t pt-6">
                        <h3 class="text-base-content/30 text-[10px] font-black tracking-[0.3em] uppercase">Entrega</h3>
                        <p class="mt-2 text-sm leading-relaxed font-bold">
                            {{ $order->address ?: 'Sin dirección registrada' }}
                        </p>
                        <p class="text-base-content/50 mt-1 text-xs">
                            {{ $order->phone ?: 'Sin teléfono registrado' }}
                        </p>
                    </div>
                </x-base.section-card>

                <div class="space-y-3">
                    <x-mary-button
                        :link="route('carts.index')"
                        label="Ir a mis carritos"
                        icon="o-shopping-cart"
                        class="btn-ghost w-full rounded-2xl text-xs font-black tracking-widest uppercase"
                    />

                    <p class="text-base-content/40 px-4 text-center text-xs leading-relaxed">
                        Tu carrito se conserva para que puedas repetir esta compra cuando quieras.
                    </p>
                </div>
            </aside>
        </div>
    </x-base.page-container>

    @if ($isPending)
        <script>
            (() => {
                const statusUrl = @json(route('orders.payment-status', $order));
                const refreshMessage = document.getElementById('payment-refresh-message');
                const refreshButton = document.getElementById('refresh-payment');
                const maxAttempts = 18;
                let attempts = 0;
                let timer = null;

                function stopPolling(message) {
                    clearInterval(timer);

                    if (refreshMessage) {
                        refreshMessage.textContent = message;
                    }

                    refreshButton?.classList.remove('hidden');
                }

                async function refreshPaymentStatus() {
                    try {
                        const response = await fetch(statusUrl, {
                            headers: { Accept: 'application/json' },
                        });

                        if (!response.ok) {
                            attempts++;

                            if (attempts >= maxAttempts) {
                                stopPolling(
                                    'No pudimos consultar el estado del pago. Actualiza la página para intentarlo de nuevo.',
                                );
                            }

                            return;
                        }

                        const data = await response.json();

                        if (data.paid || ['rejected', 'cancelled', 'refunded'].includes(data.status)) {
                            window.location.reload();

                            return;
                        }

                        attempts++;

                        if (attempts >= maxAttempts) {
                            stopPolling('Seguimos esperando la confirmación de Mercado Pago.');
                        }
                    } catch {
                        // A network hiccup should not break the page; retry on the next tick.
                        attempts++;

                        if (attempts >= maxAttempts) {
                            stopPolling('No pudimos consultar el estado del pago. Actualiza la página para intentarlo de nuevo.');
                        }
                    }
                }

                timer = setInterval(refreshPaymentStatus, 10000);
            })();
        </script>
    @endif
</x-app-layout>
