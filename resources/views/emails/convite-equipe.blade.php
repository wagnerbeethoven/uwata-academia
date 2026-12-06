<x-mail::message reason="{{ $reason }}">
# Você foi convidado para a equipe

Você foi convidado para a equipe de **{{ $academia }}** no {{ config('app.name') }}, como **{{ $papel }}**.

Crie a sua senha pelo botão abaixo. Você não precisa de conta no Uwata.

<x-mail::button :url="$link">
Criar minha senha
</x-mail::button>

O convite vale até {{ $validade }}. Se o botão não abrir, copie este endereço no navegador: <span class="break-all">{{ $link }}</span>

Não esperava este e-mail? Ignore: nada acontece sem o seu aceite.
</x-mail::message>
