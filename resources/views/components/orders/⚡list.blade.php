<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\MercadoPagoService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(except: '', history: true)]
    public string $status = '';

    public function mount(): void
    {
        if ($this->status !== '' && OrderStatus::tryFrom($this->status) === null) {
            $this->status = '';
        }
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        $query = Order::where('customer_id', Auth::id())->orderByDesc('id');

        if (filled($this->status)) {
            $query->where('status', $this->status);
        }

        return $query->paginate(5);
    }

    public function syncPayments(MercadoPagoService $mercadopago): void
    {
        $this->orders->getCollection()->each(function (Order $order) use ($mercadopago): void {
            if (Cache::add("mp-order-sync:{$order->id}", true, 60)) {
                $mercadopago->syncPayment($order);
            }
        });

        unset($this->orders);
    }

    public function setStatus(string $status = ''): void
    {
        $this->status = OrderStatus::tryFrom($status) ? $status : '';
        $this->resetPage();
    }

    /**
     * @return array{statuses: array<int, OrderStatus>}
     */
    public function with(): array
    {
        return ['statuses' => OrderStatus::cases()];
    }
}; ?>

<div class="space-y-6" wire:init="syncPayments">
    <nav class="mx-auto flex w-full justify-center" aria-label="Filtrar pedidos">
        <div class="bg-base-content/5 flex flex-wrap items-center justify-center gap-2 rounded-2xl p-1.5 backdrop-blur-md">
            <a
                href="{{ route('orders.index') }}"
                wire:click.prevent="setStatus('')"
                @if ($status === '') aria-current="page" @endif
                @class([
                    'px-5 py-2 text-[10px] font-black uppercase tracking-widest rounded-xl transition-all duration-300 select-none',
                    'bg-red-600 text-white shadow-md shadow-red-600/10' => $status === '',
                    'text-base-content/40 hover:bg-base-content/5 hover:text-base-content' => $status !== '',
                ])
            >
                Todos
            </a>

            @foreach ($statuses as $statusOption)
                <a
                    wire:key="filter-{{ $statusOption->value }}"
                    href="{{ route('orders.index', ['status' => $statusOption->value]) }}"
                    wire:click.prevent="setStatus('{{ $statusOption->value }}')"
                    @if ($status === $statusOption->value) aria-current="page" @endif
                    @class([
                        'px-5 py-2 text-[10px] font-black uppercase tracking-widest rounded-xl transition-all duration-300 select-none',
                        'bg-red-600 text-white shadow-md shadow-red-600/10' => $status === $statusOption->value,
                        'text-base-content/40 hover:bg-base-content/5 hover:text-base-content' => $status !== $statusOption->value,
                    ])
                >
                    {{ $statusOption->getLabel() }}
                </a>
            @endforeach
        </div>
    </nav>

    @forelse ($this->orders as $order)
        <div
            wire:key="order-{{ $order->id }}"
            class="group bg-base-100 border-base-content/5 relative overflow-hidden rounded-3xl border p-5 transition-all duration-300 hover:shadow-xl hover:shadow-red-900/5 sm:p-6"
        >
            <div class="absolute top-0 left-0 h-full w-1.5 bg-linear-to-b from-red-600 to-red-400 opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>

            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <h2 class="text-xs font-black tracking-widest text-red-600 uppercase">{{ $order->reference() }}</h2>
                    <x-base.status-badge :status="$order->status" :icon="$order->status->getIcon()" />
                    <x-mary-badge
                        :label="$order->paymentStatusLabel()"
                        icon="o-credit-card"
                        class="font-bold uppercase tracking-widest text-[10px] whitespace-nowrap py-3 px-4 rounded-xl border {{ $order->paymentStatusBadgeClasses() }}"
                    />
                    <span class="text-base-content/40 w-full text-[10px] font-bold tracking-widest uppercase sm:ml-auto sm:w-auto sm:text-right">
                        {{ $order->created_at->format('d/m/Y h:i A') }}
                    </span>
                </div>

                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="min-w-0 flex-1 space-y-1">
                        <p class="text-sm font-bold">
                            {{ $order->itemsCount() > 0 ? $order->itemsCount().' '.($order->itemsCount() === 1 ? 'producto' : 'productos') : 'Pedido' }}
                        </p>

                        @if ($order->itemsSummary())
                            <p class="text-base-content/50 line-clamp-1 text-xs">{{ $order->itemsSummary() }}</p>
                        @endif

                        <p class="text-base-content/60 text-xs leading-relaxed font-normal break-words">
                            {{ $order->address }}
                        </p>
                        <p class="text-base-content/40 text-xs font-normal">{{ $order->phone }}</p>
                    </div>
                    <div class="shrink-0 sm:text-right">
                        <span class="text-base-content/30 block text-[10px] font-black tracking-widest uppercase">Total del pedido</span>
                        <x-base.price :value="$order->total ?? 0" />
                    </div>
                </div>

                <div class="border-base-content/5 flex flex-wrap items-center gap-2 border-t pt-4">
                    @if ($order->invoice)
                        <x-mary-button
                            link="{{ route('orders.invoice', ['name' => $order->invoice]) }}"
                            external
                            label="Factura PDF"
                            icon="o-document-text"
                            class="btn-ghost btn-sm bg-base-content/5 rounded-xl text-[10px] font-black tracking-widest uppercase hover:bg-red-600/10 hover:text-red-600"
                        />
                    @endif

                    @if ($order->canRetryPayment())
                        <x-mary-button
                            :link="route('orders.pay', ['order' => $order])"
                            :label="$order->payment_status === null ? 'Pagar' : 'Reintentar pago'"
                            icon="o-credit-card"
                            class="btn-primary btn-sm rounded-xl px-5 text-[10px] font-black tracking-widest uppercase"
                        />
                    @endif

                    <x-mary-button
                        :link="route('orders.complete', ['order' => $order])"
                        label="Ver pedido"
                        icon-right="o-chevron-right"
                        class="btn-outline btn-sm ml-auto rounded-xl px-5 text-[10px] font-black tracking-widest uppercase"
                    />
                </div>
            </div>
        </div>
    @empty
        @if (filled($status))
            <x-base.empty-state
                icon="o-funnel"
                title="No hay pedidos con este estado"
                description="Prueba con otro filtro para encontrar tu pedido."
                :link="route('orders.index')"
                link-label="Ver todos los pedidos"
            />
        @else
            <x-base.empty-state
                icon="o-archive-box-x-mark"
                title="No tienes pedidos aún"
                description="Explora nuestra tienda y comienza tu experiencia en Comprana."
                :link="route('products.index')"
            />
        @endif
    @endforelse

    <div class="flex justify-center pt-10">{{ $this->orders->links('pagination::simple-tailwind') }}</div>
</div>
