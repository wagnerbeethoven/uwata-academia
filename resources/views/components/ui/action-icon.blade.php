@props(['action', 'size' => 18])
@php
    $icon = \App\Support\ActionIcon::for($action);
    $size = in_array((int) $size, [16, 18, 20, 24], true) ? (int) $size : 18;
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ $size }}" height="{{ $size }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" data-action-icon="{{ $action }}" data-lucide="{{ $icon['name'] }}">{!! $icon['svg'] !!}</svg>
