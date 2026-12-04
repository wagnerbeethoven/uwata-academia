<x-layouts.app :title="'Início'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <h1>{{ config('app.name') }}</h1>
            <x-ui.empty title="Nada por aqui ainda" boxed>
                Academia, filiais, planos e matrículas chegam nos próximos marcos.
            </x-ui.empty>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
