<!DOCTYPE html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#f4f5f2;font-family:Arial,Helvetica,sans-serif;color:#141613;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
        <p style="margin:0 0 16px;font-size:16px;">Olá,</p>
        <p style="margin:0 0 24px;font-size:16px;line-height:1.5;">Recebemos um pedido para redefinir a sua senha no {{ config('app.name') }}. Escolha uma nova pelo botão abaixo.</p>
        <p style="margin:0 0 24px;"><a href="{{ $link }}" style="display:inline-block;background:#141613;color:#ffffff;text-decoration:none;padding:14px 24px;border-radius:8px;font-size:16px;">Criar nova senha</a></p>
        <p style="margin:0 0 8px;font-size:14px;color:#555;">O link vale por {{ $minutos }} minutos. Se o botão não abrir, copie este endereço no navegador:</p>
        <p style="margin:0 0 24px;font-size:14px;word-break:break-all;color:#555;">{{ $link }}</p>
        <p style="margin:0;font-size:14px;color:#555;">Não pediu? Ignore este e-mail: a sua senha continua a mesma.</p>
    </div>
</body>
</html>
