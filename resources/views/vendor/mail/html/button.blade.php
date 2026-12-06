@props([
    'url',
    'color' => 'primary',
    'align' => 'center',
])
<table class="action v2-action" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<a href="{{ $url }}" class="v2-button v2-button-{{ $color }}" target="_blank" rel="noopener">{!! $slot !!}</a>
</td>
</tr>
</table>
