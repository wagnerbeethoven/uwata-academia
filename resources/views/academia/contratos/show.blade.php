@php use App\Enums\ContratoStatus; @endphp
<x-layouts.documento :title="$contrato->titulo">
    <div class="ac-documento-barra">
        <a class="ac-link" href="{{ route('academia.matriculas.show', [$academia, $contrato->matricula_id]) }}">Voltar à matrícula</a>
        <x-ui.button type="button" variant="secondary" :icon="false" data-imprimir>Imprimir ou salvar em PDF</x-ui.button>
    </div>
    @can('enviar', $contrato)
        <div class="ac-documento-barra">
            <form method="post" action="{{ route('academia.contratos.enviar', [$academia, $contrato]) }}" class="uwata-stack-form">
                @csrf
                <x-ui.button type="submit" variant="secondary" :icon="false">{{ $contrato->enviado_em ? 'Enviar de novo por e-mail' : 'Enviar por e-mail ao aluno' }}</x-ui.button>
                @if($contrato->enviado_em)<span class="ac-sub">Último envio em {{ $contrato->enviado_em->format('d/m/Y \à\s H:i') }}.</span>@endif
            </form>
        </div>
    @endcan
    @if(session('status'))<div class="ac-documento-barra"><x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice></div>@endif
    @if($errors->any())<div class="ac-documento-barra"><x-ui.form-errors :errors="$errors" /></div>@endif
    <article class="ac-documento">
        <h1>{{ $contrato->titulo }}</h1>
        <div class="ac-documento__texto">{{ $contrato->corpo }}</div>
        <div class="ac-documento__assinaturas">
            <p class="ac-documento__linha">{{ $contrato->matricula?->aluno_nome ?? 'Contratante' }}<br>Contratante</p>
            <p class="ac-documento__linha">{{ $academia->nome }}<br>Contratada</p>
        </div>
        <p class="ac-documento__selo">
            Código de conferência <strong>{{ $contrato->codigo() }}</strong> · versão {{ $contrato->versao_modelo }} do modelo<br>
            @if($contrato->status === ContratoStatus::Assinado)
                Assinatura registrada em {{ $contrato->assinado_em?->format('d/m/Y \à\s H:i') }} ({{ $contrato->forma_aceite?->rotulo() }}).
            @else
                Aguardando assinatura.
            @endif
        </p>
    </article>
    @if($contrato->status === ContratoStatus::Pendente && auth()->user()->can('aceitar', $contrato))
        <div class="ac-documento-barra">
            <form method="post" action="{{ route('academia.contratos.assinar', [$academia, $contrato]) }}" class="uwata-stack-form">
                @csrf
                <fieldset>
                    <legend>Como o aluno aceitou?</legend>
                    <label><input type="radio" name="forma" value="papel" required> Assinou no papel impresso</label>
                    <label><input type="radio" name="forma" value="presencial"> Confirmou na recepção</label>
                </fieldset>
                <x-ui.button type="submit" action="save">Registrar assinatura</x-ui.button>
            </form>
        </div>
    @endif
</x-layouts.documento>
