<!DOCTYPE html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#f4f5f2;font-family:Arial,Helvetica,sans-serif;color:#141613;">
    <div style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
        <p style="margin:0 0 16px;font-size:16px;">Olá,</p>
        <p style="margin:0 0 24px;font-size:16px;line-height:1.5;">Segue a cópia do seu contrato de matrícula em <strong>{{ $academia }}</strong>. Guarde este e-mail.</p>
        <h1 style="margin:0 0 16px;font-size:20px;">{{ $titulo }}</h1>
        <div style="margin:0 0 24px;font-size:14px;line-height:1.6;white-space:pre-line;">{{ $corpo }}</div>
        <p style="margin:0 0 8px;font-size:14px;color:#555;">Código de conferência: <strong>{{ $codigo }}</strong></p>
        <p style="margin:0;font-size:14px;color:#555;">
            @if($assinado)
                Assinatura registrada pela academia em {{ $assinado }}.
            @else
                Este contrato ainda aguarda a sua assinatura. Fale com a recepção da academia para assinar.
            @endif
        </p>
    </div>
</body>
</html>
