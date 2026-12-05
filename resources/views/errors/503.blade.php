<x-layouts.app :title="'Em manutenção'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <h1>Em manutenção</h1>
            <p>Voltamos em instantes.</p>
            
            <x-layout.actions align="start"><x-ui.button :href="route('home')" :icon="false">Ir para o início</x-ui.button></x-layout.actions>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
