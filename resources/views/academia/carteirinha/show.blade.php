<x-layouts.documento :title="'Carteirinha'">
    <div class="ac-documento-barra">
        <a class="ac-link" href="{{ route('academia.matriculas.show', [$academia, $matricula]) }}">Voltar à matrícula</a>
        <x-ui.button type="button" variant="secondary" :icon="false" data-imprimir>Imprimir ou salvar em PDF</x-ui.button>
    </div>
    <article class="ac-carteirinha">
        <p class="ac-carteirinha__academia">{{ $academia->nome }}</p>
        <h1>{{ $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id }}</h1>
        <div class="ac-qr" role="img" aria-label="QR code da carteirinha de {{ $matricula->aluno_nome ?? 'aluno' }}">{!! $qr !!}</div>
        <p class="ac-sub">Mostre este código na recepção para registrar a entrada.</p>
    </article>
</x-layouts.documento>
