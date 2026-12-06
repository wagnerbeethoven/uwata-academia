<x-mail::message reason="{{ $reason }}">
# Redefinir a sua senha

Recebemos um pedido para redefinir a sua senha no {{ config('app.name') }}. Escolha uma nova pelo botão abaixo.

<x-mail::button :url="$link">
Criar nova senha
</x-mail::button>

O link vale por {{ $minutos }} minutos. Se o botão não abrir, copie este endereço no navegador: <span class="break-all">{{ $link }}</span>

Não pediu? Ignore este e-mail: a sua senha continua a mesma.
</x-mail::message>
