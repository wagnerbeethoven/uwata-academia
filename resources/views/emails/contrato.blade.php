<x-mail::message reason="{{ $reason }}">
# {{ $titulo }}

Segue a cópia do seu contrato de matrícula em **{{ $academia }}**. Guarde este e-mail.

@foreach(preg_split("/\n{2,}/", $corpo) ?: [] as $paragrafo)
<p style="margin: 0 0 12px; font-size: 14px; line-height: 1.6;">{!! nl2br(e($paragrafo)) !!}</p>
@endforeach

Código de conferência: **{{ $codigo }}**

@if($assinado)
Assinatura registrada pela academia em {{ $assinado }}.
@else
Este contrato ainda aguarda a sua assinatura. Fale com a recepção da academia para assinar.
@endif
</x-mail::message>
