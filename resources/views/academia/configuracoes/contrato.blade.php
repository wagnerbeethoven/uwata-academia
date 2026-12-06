@php
    // Chaves duplas escritas por partes: o Blade leria a sequência literal como um eco.
    $abre = '{'.'{';
    $fecha = '}'.'}';
@endphp
<x-layouts.app :title="'Modelo de contrato'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Modelo de contrato</h1><p class="ac-head__sub">O texto que vira o contrato de cada matrícula nova.</p></div>
                <x-layout.actions align="start"><x-ui.button variant="text" :icon="false" :href="route('academia.configuracoes.edit', $academia)">Voltar às configurações</x-ui.button></x-layout.actions>
            </header>
            @if(session('status'))<x-ui.notice variant="success" live>{{ session('status') }}</x-ui.notice>@endif
            <x-ui.form-errors :errors="$errors" />
            @if($modelo === null)
                <x-ui.notice variant="warning">Este é um texto de partida, comum em academias. Revise com o seu advogado antes de usar: o sistema não dá aconselhamento jurídico.</x-ui.notice>
            @else
                <p class="ac-sub">Versão {{ $modelo->versao }} em uso. Ao salvar, nasce a versão {{ $modelo->versao + 1 }}; os contratos já gerados ficam como estão.</p>
            @endif
            <section class="ac-card ac-pad">
                <form method="post" action="{{ route('academia.contrato-modelo.update', $academia) }}" class="uwata-stack-form">
                    @csrf @method('PUT')
                    <label for="titulo">Título
                        <input id="titulo" name="titulo" type="text" maxlength="160" required value="{{ old('titulo', $titulo) }}" @error('titulo') aria-invalid="true" @enderror>
                        @error('titulo')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <label for="corpo">Texto do contrato
                        <textarea id="corpo" name="corpo" rows="24" maxlength="20000" required @error('corpo') aria-invalid="true" @enderror>{{ old('corpo', $corpo) }}</textarea>
                        @error('corpo')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <x-layout.actions><x-ui.button type="submit" action="save">Salvar modelo</x-ui.button></x-layout.actions>
                </form>
            </section>
            <section class="ac-card ac-pad">
                <h2>Variáveis</h2>
                <p>Escreva a variável entre chaves duplas e o sistema preenche com os dados da matrícula.</p>
                <x-ui.detail-list>
                    @foreach($variaveis as $nome => $descricao)
                        <x-ui.detail :label="$abre.$nome.$fecha">{{ $descricao }}</x-ui.detail>
                    @endforeach
                </x-ui.detail-list>
            </section>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
