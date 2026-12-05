<x-layouts.app :title="'Página não encontrada'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <h1>Página não encontrada</h1>
            <p>O endereço não existe ou você não tem acesso a ele.</p>
            
            <x-layout.actions align="start"><x-ui.button :href="route('home')" :icon="false">Ir para o início</x-ui.button></x-layout.actions>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
