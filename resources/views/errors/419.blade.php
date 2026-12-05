<x-layouts.app :title="'Sessão expirada'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <h1>Sessão expirada</h1>
            <p>Volte, atualize a página e tente de novo.</p>
            
            <x-layout.actions align="start"><x-ui.button :href="route('home')" :icon="false">Ir para o início</x-ui.button></x-layout.actions>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
