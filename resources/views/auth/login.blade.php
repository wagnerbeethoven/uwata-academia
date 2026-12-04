<x-layouts.app :title="'Entrar'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <h1>Entrar</h1>
            <x-ui.empty title="Login com {{ config('app.name') }} em breve" boxed>
                A entrada será pela sua conta, sem criar outra senha.
            </x-ui.empty>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
