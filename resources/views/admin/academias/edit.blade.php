<x-layouts.app :title="$academia->nome">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <x-ui.button variant="link" :href="route('admin.academias.index')" action="back">Academias</x-ui.button>
            <h1>{{ $academia->nome }}</h1>
            <div><x-ui.badge :tone="$academia->estaAtiva() ? 'success' : 'warning'">{{ $academia->estaAtiva() ? 'Ativa' : 'Suspensa' }}</x-ui.badge></div>
            <x-ui.form-errors :errors="$errors" />
            <form method="post" action="{{ route('admin.academias.update', $academia) }}" class="uwata-stack-form">
                @csrf
                @method('PUT')
                @include('admin.academias._campos', ['academia' => $academia])
                <x-layout.actions>
                    <x-ui.button type="submit" action="save">Salvar</x-ui.button>
                </x-layout.actions>
            </form>

            <x-ui.section-heading title="Quem administra" :level="2" />
            <x-ui.detail-list>
                @foreach($academia->usuarios as $usuario)
                    <x-ui.detail :label="$usuario->pivot->papel === 'dono' ? 'Dono' : 'Gestor'">{{ $usuario->name }}</x-ui.detail>
                @endforeach
            </x-ui.detail-list>

            <x-ui.section-heading title="Situação" :level="2" />
            <form method="post" action="{{ route($academia->estaAtiva() ? 'admin.academias.suspender' : 'admin.academias.reativar', $academia) }}">
                @csrf
                <x-ui.button type="submit" :variant="$academia->estaAtiva() ? 'danger' : 'secondary'" :action="$academia->estaAtiva() ? 'block' : 'unblock'">
                    {{ $academia->estaAtiva() ? 'Suspender academia' : 'Reativar academia' }}
                </x-ui.button>
            </form>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
