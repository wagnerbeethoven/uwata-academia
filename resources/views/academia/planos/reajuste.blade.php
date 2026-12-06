@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Reajustar '.$plano->nome">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>Reajustar {{ $plano->nome }}</h1><p class="ac-head__sub">Preço atual do plano: {{ Dinheiro::formatar($plano->preco_centavos) }}.</p></div></header>
            <x-ui.notice variant="info">O novo preço vale a partir das próximas cobranças. Cobranças já emitidas e contratos já gerados não mudam.</x-ui.notice>
            <x-ui.form-errors :errors="$errors" />

            <div class="ac-card ac-pad">
                <form method="get" action="{{ route('academia.planos.reajuste.edit', [$academia, $plano]) }}" class="uwata-stack-form">
                    <label for="percentual">Percentual de reajuste (%)
                        <input id="percentual" name="percentual" type="text" inputmode="decimal" placeholder="5 ou -3,5" required value="{{ $percentual }}" @if($invalido) aria-invalid="true" @endif>
                        @if($invalido)<p class="uwata-field-error">Informe um percentual entre -50 e 100, como 5 ou 4,5.</p>@endif
                    </label>
                    <x-layout.actions><x-ui.button type="submit" action="save">Ver o impacto</x-ui.button></x-layout.actions>
                </form>
            </div>

            @if($previa)
                <div class="ac-card ac-pad">
                    <h2>Impacto por mês</h2>
                    @if($previa['matriculas'] === 0)
                        <p>Nenhuma matrícula em andamento neste plano. Só o preço do plano muda, se você marcar a opção abaixo.</p>
                    @else
                        <p>{{ $previa['matriculas'] }} {{ $previa['matriculas'] === 1 ? 'matrícula' : 'matrículas' }}: de {{ Dinheiro::formatar($previa['atual']) }} para {{ Dinheiro::formatar($previa['novo']) }}, {{ $previa['diferenca'] >= 0 ? 'mais' : 'menos' }} {{ Dinheiro::formatar(abs($previa['diferenca'])) }} por mês.</p>
                    @endif
                    <p>Preço do plano para matrículas novas: de {{ Dinheiro::formatar($plano->preco_centavos) }} para {{ Dinheiro::formatar(\App\Services\ReajustarPlano::reajustar($plano->preco_centavos, $centesimos)) }}.</p>
                    <form method="post" action="{{ route('academia.planos.reajuste.update', [$academia, $plano]) }}" class="uwata-stack-form">
                        @csrf @method('PUT')
                        <input type="hidden" name="percentual" value="{{ $percentual }}">
                        <label for="atualizar_plano"><input id="atualizar_plano" type="checkbox" name="atualizar_plano" value="1" checked> Aplicar também ao preço do plano, para matrículas novas</label>
                        <x-layout.actions><x-ui.button type="submit" action="save">Aplicar reajuste</x-ui.button></x-layout.actions>
                    </form>
                </div>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
