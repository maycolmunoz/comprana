<x-app-layout>
    <x-slot name="header">
        <x-base.page-header title="Mis pedidos" />
    </x-slot>

    <x-base.page-container class="space-y-8 py-10 sm:py-12">
        <livewire:orders.list />

        <x-base.info-list
            title="Seguimiento de pedidos"
            :list="[
                'Procesando: Tu selección está siendo preparada con los más altos estándares.',
                'En Camino: El pedido ha sido despachado y se encuentra en tránsito seguro.',
                'Entregado: Has recibido tu pedido satisfactoriamente.',
                'No Entregado: Intento de entrega fallido. El paquete está disponible en sucursal.',
            ]"
        />
    </x-base.page-container>
</x-app-layout>
