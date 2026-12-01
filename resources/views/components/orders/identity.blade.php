@props(['order'])

<div {{ $attributes->merge(['class' => 'border-base-content/5 flex flex-col gap-4 border-b pb-6 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div>
        <p class="text-xs font-black tracking-[0.3em] text-red-600 uppercase">{{ $order->reference() }}</p>
        <p class="text-base-content/40 mt-1 text-[10px] font-bold tracking-widest uppercase">
            {{ $order->created_at->format('d/m/Y h:i A') }}
        </p>
    </div>

    <x-base.status-badge :status="$order->status" :icon="$order->status->getIcon()" />
</div>
