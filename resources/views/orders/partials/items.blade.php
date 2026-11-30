<x-base.section-card>
    <h3 class="mb-6 text-xl font-black tracking-tighter uppercase">Productos</h3>

    <div class="divide-base-content/5 divide-y">
        @forelse ($items ?? [] as $item)
            <div class="flex items-center justify-between gap-4 py-4">
                <div class="min-w-0">
                    <p class="truncate font-bold">{{ $item['title'] ?? 'Producto' }}</p>
                    <p class="text-base-content/50 mt-1 text-xs">
                        {{ $item['quantity'] ?? 0 }} ×
                        <x-base.price :value="$item['unit_price'] ?? 0" class="text-xs font-normal" />
                    </p>
                </div>

                <x-base.price
                    :value="($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0)"
                    class="font-black tracking-tighter"
                />
            </div>
        @empty
            <p class="text-base-content/50 py-4 text-sm">No hay productos en este pedido.</p>
        @endforelse
    </div>

    <div class="border-base-content/5 mt-4 flex items-end justify-between border-t pt-6">
        <span class="text-sm font-black tracking-tighter uppercase">Total</span>
        <x-base.price :value="$total ?? 0" class="text-3xl font-black tracking-tighter text-red-600" />
    </div>
</x-base.section-card>
