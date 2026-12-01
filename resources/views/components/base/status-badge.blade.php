@props(['status', 'icon', 'class' => ''])

<x-mary-badge
    :label="$status->getLabel()"
    :icon="$icon"
    class="font-black uppercase tracking-widest text-[10px] whitespace-nowrap py-3 px-4 rounded-xl border {{ $status->getBadgeClasses() }} {{ $class }}"
/>
