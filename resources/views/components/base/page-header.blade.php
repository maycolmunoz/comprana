@props(['title'])

<div class="flex items-center gap-3">
    <div class="h-8 w-1.5 rounded-full bg-red-600 shadow-[0_0_10px_rgba(220,38,38,0.4)]"></div>
    <h1 class="text-base-content text-2xl font-black tracking-tighter uppercase sm:text-3xl">{{ $title }}</h1>
</div>
