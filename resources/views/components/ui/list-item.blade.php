{{-- Linha de lista com fio e hover (#136) sobre <x-layout.row>: com href vira link; slot actions fica à direita e desce quando não cabe. --}}
@props(['href' => null, 'as' => 'article'])
<x-layout.row :as="$href ? 'a' : $as" gap="base" :attributes="$attributes->class('uwata-list-item')->merge(array_filter(['href' => $href]))">
    {{ $slot }}
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot>
    @endisset
</x-layout.row>
