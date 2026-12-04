<x-layouts.app :title="'Entrar'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <h1>Entrar</h1>
            @if(session('error'))<x-ui.notice variant="error" live>{{ session('error') }}</x-ui.notice>@endif
            <p>A entrada é pela sua conta do {{ config('app.name') }}, sem criar outra senha.</p>
            <x-layout.actions align="start">
                <x-ui.button :href="route('login.uwata')" action="login">Entrar com Uwata</x-ui.button>
            </x-layout.actions>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
