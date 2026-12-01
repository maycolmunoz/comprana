<x-app-layout>
    <x-slot name="header">
        <x-base.page-header title="Mis carritos" />
    </x-slot>

    <x-base.page-container class="space-y-8 py-10 sm:py-12">
        <livewire:carts.list />

        <x-base.info-list
            title="Gestión de carritos"
            :list="[
                'Puedes gestionar hasta 8 carritos personalizados simultáneamente.',
                'El carrito activo es el destino predeterminado de tus nuevas selecciones.',
                'Los productos se conservan después de comprar para que puedas repetir tu mercado sin armarlo de nuevo.',
                'Organiza, renombra o vacía tus carritos para una experiencia de compra personalizada.',
            ]"
        />
    </x-base.page-container>
</x-app-layout>
