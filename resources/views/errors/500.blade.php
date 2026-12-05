<x-layouts.app :title="'Algo deu errado'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <h1>Algo deu errado</h1>
            <p>Já registramos o erro. Tente de novo em instantes.</p>
            
            <x-layout.actions align="start"><x-ui.button :href="route('home')" :icon="false">Ir para o início</x-ui.button></x-layout.actions>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
