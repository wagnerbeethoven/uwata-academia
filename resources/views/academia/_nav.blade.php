@props(['academia', 'atual'])
<nav aria-label="Academia" class="uwata-l-cluster uwata-l-gap-sm">
    <strong>{{ $academia->nome }}</strong>
    @foreach(['matriculas' => 'Matrículas', 'presencas' => 'Frequência', 'cobrancas' => 'Cobranças', 'planos' => 'Planos', 'servicos' => 'Serviços', 'professores' => 'Professores', 'filiais' => 'Filiais'] as $chave => $rotulo)
        <x-ui.button variant="{{ $atual === $chave ? 'secondary' : 'text' }}" size="sm" :icon="false" href="{{ route('academia.'.$chave.'.index', $academia) }}" :aria-current="$atual === $chave ? 'page' : null">{{ $rotulo }}</x-ui.button>
    @endforeach
</nav>
