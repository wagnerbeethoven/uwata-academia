@props(['bag' => 'default', 'title' => 'Revise os campos.', 'errors' => null, 'only' => null])
@php
    $messages = isset($errors) ? collect($errors->getBag($bag)->getMessages()) : collect();
    $messages = ($only === null ? $messages : $messages->only($only))->flatten()->all();
@endphp
@if($messages)
<x-ui.notice variant="error" :title="$title" live {{ $attributes }}>
    <ul>@foreach($messages as $message)<li>{{ $message }}</li>@endforeach</ul>
</x-ui.notice>
@endif
