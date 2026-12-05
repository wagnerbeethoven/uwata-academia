@props(['academia', 'atual'])
<nav aria-label="Academia" class="uwata-l-cluster uwata-l-gap-sm">
    <strong>{{ $academia->nome }}</strong>
    @foreach(['painel' => 'Painel', 'alunos' => 'Alunos', 'matriculas' => 'Matrículas', 'presencas' => 'Frequência', 'cobrancas' => 'Cobranças', 'planos' => 'Planos', 'servicos' => 'Serviços', 'professores' => 'Professores', 'filiais' => 'Filiais', 'retencao' => 'Retenção', 'relatorios' => 'Relatórios', 'equipe' => 'Equipe'] as $chave => $rotulo)
        <x-ui.button variant="{{ $atual === $chave ? 'secondary' : 'text' }}" size="sm" :icon="false" href="{{ route('academia.'.$chave.'.index', $academia) }}" :aria-current="$atual === $chave ? 'page' : null">{{ $rotulo }}</x-ui.button>
    @endforeach
    @can('configurar', $academia)
        <x-ui.button variant="{{ $atual === 'configuracoes' ? 'secondary' : 'text' }}" size="sm" :icon="false" href="{{ route('academia.configuracoes.edit', $academia) }}" :aria-current="$atual === 'configuracoes' ? 'page' : null">Configurações</x-ui.button>
    @endcan
</nav>
