<x-app-layout>
    <x-slot name="header">
        <x-base.page-header title="Detalle del pedido" />
    </x-slot>

    @php
        $isApproved = $status === 'approved';
        $isPending = in_array($status, ['pending', 'in_process'], true) && filled($order->payment_id);
        $isRefunded = $status === 'refunded';
        $isChargedBack = $status === 'charged_back';
        $isInMediation = $status === 'in_mediation';
        $isMissing = $status === null
            || (in_array($status, ['pending', 'in_process'], true) && blank($order->payment_id));
        $canRetry = $isMissing || in_array($status, ['rejected', 'cancelled'], true);

        $title = match (true) {
            $isApproved => 'Pago aprobado',
            $isPending => 'Pago pendiente',
            $isRefunded => 'Pago reembolsado',
            $isChargedBack => 'Pago con contracargo',
            $isInMediation => 'Pago en mediación',
            $isMissing => 'Pago no iniciado',
            default => 'Pago rechazado',
        };

        $description = match (true) {
            $isApproved => 'Tu compra se realizó correctamente. Ya puedes consultar el estado de tu pedido.',
            $isPending => 'Mercado Pago está procesando el pago. Si te pidió completar un paso, hazlo desde su correo o app; actualizaremos el estado automáticamente.',
            $isRefunded => 'El pago fue reembolsado. Si tienes dudas, contacta con nuestro equipo de soporte.',
            $isChargedBack => 'Mercado Pago reportó un contracargo. Contacta con nuestro equipo de soporte para revisar el caso.',
            $isInMediation => 'Mercado Pago abrió una mediación sobre este pago. Contacta con nuestro equipo de soporte para revisar el caso.',
            $isMissing => 'Aún no registramos un pago para este pedido. Si acabas de pagar, espera unos segundos y actualiza el estado antes de intentarlo de nuevo.',
            default => 'El pago no se completó. Puedes reintentarlo con otro medio de pago.',
        };

        $icon = match (true) {
            $isApproved => 'o-check-circle',
            $isPending => 'o-clock',
            $isRefunded => 'o-arrow-uturn-left',
            $isChargedBack => 'o-exclamation-triangle',
            $isInMediation => 'o-exclamation-triangle',
            $isMissing => 'o-credit-card',
            default => 'o-x-circle',
        };

        $statusClasses = match (true) {
            $isApproved => 'bg-success/10 text-success',
            $isPending => 'bg-warning/10 text-warning',
            $isRefunded => 'bg-info/10 text-info',
            $isChargedBack => 'bg-error/10 text-error',
            $isInMediation => 'bg-warning/10 text-warning',
            $isMissing => 'bg-base-content/5 text-base-content/60',
            default => 'bg-error/10 text-error',
        };
    @endphp

    <div class="mx-auto max-w-7xl px-6 py-12">
        {{-- Order identity --}}
        <div class="border-base-content/5 mb-8 flex flex-col gap-4 border-b pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-black tracking-[0.3em] text-red-600 uppercase">
                    #ORD-{{ str_pad((string) $order->id, 5, '0', STR_PAD_LEFT) }}
                </p>
                <p class="text-base-content/40 mt-1 text-[10px] font-bold tracking-widest uppercase">
                    {{ $order->created_at->format('d/m/Y h:i A') }}
                </p>
            </div>

            <x-base.status-badge :status="$order->status" :icon="$order->status->getIcon()" />
        </div>

        @if ($isApproved && filled($order->stock_shortage))
            <div class="bg-warning/10 text-warning border-warning/20 mb-8 rounded-3xl border p-6">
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

        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-3">
            {{-- Products --}}
            <div class="lg:col-span-2">
                @include('orders.partials.items', [
                    'items' => $order->items,
                    'total' => $order->total,
                ])
            </div>

            {{-- Payment and delivery --}}
            <aside class="space-y-6">
                <x-base.section-card>
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $statusClasses }}">
                            <x-mary-icon :name="$icon" class="h-6 w-6" />
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-xl font-black tracking-tighter uppercase">{{ $title }}</h2>
                            <p class="text-base-content/60 mt-2 text-sm leading-relaxed">{{ $description }}</p>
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
                        <h3 class="text-base-content/30 text-[9px] font-black tracking-[0.3em] uppercase">Entrega</h3>
                        <p class="mt-2 text-sm leading-relaxed font-bold">
                            {{ $order->address ?: 'Sin dirección registrada' }}
                        </p>
                        <p class="text-base-content/50 mt-1 text-xs">
                            {{ $order->phone ?: 'Sin teléfono registrado' }}
                        </p>
                    </div>
                </x-base.section-card>

                <x-mary-button
                    :link="route('orders.index')"
                    label="Ver mis pedidos"
                    icon="o-document-text"
                    class="btn-ghost w-full rounded-2xl text-xs font-black tracking-widest uppercase"
                />
            </aside>
        </div>
    </div>

    @if ($isPending)
        <script>
            (() => {
                const statusUrl = @json(route('orders.payment-status', $order));
                const refreshMessage = document.getElementById('payment-refresh-message');
                const refreshButton = document.getElementById('refresh-payment');
                const maxAttempts = 18;
                let attempts = 0;
                let timer = null;

                async function refreshPaymentStatus() {
                    try {
                        const response = await fetch(statusUrl, {
                            headers: { Accept: 'application/json' },
                        });

                        if (!response.ok) {
                            return;
                        }

                        const data = await response.json();

                        if (data.paid || ['rejected', 'cancelled', 'refunded'].includes(data.status)) {
                            clearInterval(timer);
                            window.location.reload();

                            return;
                        }

                        attempts++;

                        if (attempts >= maxAttempts) {
                            clearInterval(timer);
                            refreshMessage.textContent = 'Seguimos esperando la confirmación de Mercado Pago.';
                            refreshButton.classList.remove('hidden');
                        }
                    } catch {
                        // A network hiccup should not break the page; retry on the next tick.
                    }
                }

                timer = setInterval(refreshPaymentStatus, 10000);
            })();
        </script>
    @endif
</x-app-layout>
