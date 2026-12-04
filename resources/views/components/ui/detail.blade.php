@props(['label'])
<div {{ $attributes->class('uwata-detail-list__item') }}><dt>{{ $label }}</dt><dd>{{ $slot }}</dd></div>
