<!DOCTYPE html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#f4f5f2;font-family:Arial,Helvetica,sans-serif;color:#141613;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
        <p style="margin:0 0 16px;font-size:16px;">Olá,</p>
        <p style="margin:0 0 16px;font-size:16px;line-height:1.5;">Você foi convidado para a equipe de <strong>{{ $academia }}</strong> no {{ config('app.name') }}, como <strong>{{ $papel }}</strong>.</p>
        <p style="margin:0 0 24px;font-size:16px;line-height:1.5;">Crie a sua senha pelo botão abaixo. Você não precisa de conta no Uwata.</p>
        <p style="margin:0 0 24px;"><a href="{{ $link }}" style="display:inline-block;background:#141613;color:#ffffff;text-decoration:none;padding:14px 24px;border-radius:8px;font-size:16px;">Criar minha senha</a></p>
        <p style="margin:0 0 8px;font-size:14px;color:#555;">O convite vale até {{ $validade }}. Se o botão não abrir, copie este endereço no navegador:</p>
        <p style="margin:0 0 24px;font-size:14px;word-break:break-all;color:#555;">{{ $link }}</p>
        <p style="margin:0;font-size:14px;color:#555;">Não esperava este e-mail? Ignore: nada acontece sem o seu aceite.</p>
    </div>
</body>
</html>
