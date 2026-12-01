<x-app-layout>
    <x-slot name="header">
        <x-base.page-header title="Detalles del carrito" />
    </x-slot>

    <x-base.page-container class="space-y-8 py-10 sm:py-12">
        <livewire:carts.products-list :$cart />

        <x-base.info-list
            title="Gestión de productos"
            :list="[
                'Ajusta las cantidades con los botones o escribiendo el número; se guardan al salir del campo.',
                'Si agregas un producto existente, la cantidad se sumará hasta el límite disponible.',
                'Al comprar, este carrito conserva sus productos para tu próxima compra.',
                'Revisa tu selección antes de proceder al pago seguro.',
            ]"
        />
    </x-base.page-container>
</x-app-layout>
