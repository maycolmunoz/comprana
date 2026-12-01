@props([
    'class' => '',
    'padding' => 'default',
    'accent' => false,
])

@php
    $paddingClasses = match ($padding) {
        'compact' => 'p-6 sm:p-8',
        default => 'p-8 sm:p-12',
    };
@endphp

<div class="bg-base-100 border-base-content/5 shadow-xl shadow-red-900/5 relative overflow-hidden rounded-[2.5rem] border {{ $class }}">
    @if ($accent)
        <div class="absolute top-0 left-0 h-1.5 w-full bg-linear-to-r from-red-600 to-red-400"></div>
    @endif

    <div class="{{ $paddingClasses }}">{{ $slot }}</div>
</div>
