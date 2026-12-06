<x-mail::message reason="{{ $reason }}">
# Olá, {{ $aluno }}!

@if($antes)
Passando para lembrar que a mensalidade de **{{ $competencia }}** na **{{ $academia }}** ({{ $valor }}) vence em **{{ $vencimento }}**.
@else
A mensalidade de **{{ $competencia }}** na **{{ $academia }}** ({{ $valor }}) venceu em **{{ $vencimento }}** e ainda aparece em aberto. Se já pagou, pode ignorar este e-mail.
@endif

@if($link)
<x-mail::button :url="$link">
Pagar agora
</x-mail::button>

@endif
Qualquer dúvida ou se precisar de uma nova data, fale com a recepção da academia.
</x-mail::message>
