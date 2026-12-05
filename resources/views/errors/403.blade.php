<x-layouts.app :title="'Acesso negado'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <h1>Acesso negado</h1>
            <p>Você não tem permissão para ver esta página.</p>
            @if(trim((string) $exception->getMessage()) !== '')<p>{{ $exception->getMessage() }}</p>@endif
            <x-layout.actions align="start"><x-ui.button :href="route('home')" :icon="false">Ir para o início</x-ui.button></x-layout.actions>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
