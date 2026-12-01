<x-app-layout>
    <x-slot name="header">
        <x-base.page-header title="Mi perfil" />
    </x-slot>

    <x-base.page-container class="py-10 sm:py-12">
        <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2 xl:gap-8">
            <x-base.section-card padding="compact">
                @include('profile.partials.update-profile-information-form')
            </x-base.section-card>

            <x-base.section-card padding="compact">
                @include('profile.partials.update-password-form')
            </x-base.section-card>
        </div>

        <x-base.section-card padding="compact" class="mt-6 border-red-600/10 xl:mt-8">
            <div class="max-w-3xl">
                @include('profile.partials.delete-user-form')
            </div>
        </x-base.section-card>
    </x-base.page-container>
</x-app-layout>
