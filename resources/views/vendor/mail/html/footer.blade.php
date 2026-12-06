@props(['reason' => null, 'settings' => false])
@php $link = 'color: #b8441c; text-decoration: underline; word-break: normal;'; @endphp
<tr><td style="padding: 0 32px 32px;"><table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr>
<td style="border-top: 1px solid rgba(23, 63, 52, 0.1); padding-top: 20px; text-align: center;">
<p style="color: #455550; font-size: 11px; line-height: 1.6; margin: 0; text-align: center;">@if ($reason){{ $reason }}<br>@endif <a href="mailto:{{ config('mail.from.address') }}" style="{{ $link }}">Contato</a></p>
</td></tr></table></td></tr>
