<x-app-layout>
    <x-slot name="header">
        <x-base.page-header title="Hacer pedido" />
    </x-slot>

    <x-base.page-container class="py-10 sm:py-12">
        <livewire:orders.order :$cart />
    </x-base.page-container>
</x-app-layout>
