@props(['title' => null])
@php $trail = \App\Support\Breadcrumbs::for(request(), $title) @endphp
<nav class="uwata-breadcrumbs" aria-label="Breadcrumb">
    <ol>
        @if($trail['home'])<li><a href="{{ route('dashboard') }}">Início</a></li>@endif
        @if($trail['group'])<li><a href="{{ $trail['group']['url'] }}">{{ $trail['group']['label'] }}</a></li>@endif
        <li><span aria-current="page">{{ $trail['current'] }}</span></li>
    </ol>
</nav>
