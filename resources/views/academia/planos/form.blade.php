@php use App\Enums\CicloPlano; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="$plano ? 'Editar plano' : 'Novo plano'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>{{ $plano ? 'Editar plano' : 'Novo plano' }}</h1></div></header>
            @if($plano)<x-ui.notice variant="info">O novo preço vale só para matrículas novas. As que já existem mantêm o preço de quando foram feitas.</x-ui.notice>@endif
            <x-ui.form-errors :errors="$errors" />
            <div class="ac-card ac-pad">
<form method="post" action="{{ $plano ? route('academia.planos.update', [$academia, $plano]) : route('academia.planos.store', $academia) }}" class="uwata-stack-form">
                @csrf
                @if($plano) @method('PUT') @endif
                <label for="nome">Nome
                    <input id="nome" name="nome" type="text" maxlength="120" required value="{{ old('nome', $plano?->nome) }}" @error('nome') aria-invalid="true" @enderror>
                    @error('nome')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="descricao">Descrição (opcional)
                    <textarea id="descricao" name="descricao" rows="3" maxlength="1000">{{ old('descricao', $plano?->descricao) }}</textarea>
                </label>
                <label for="preco">Preço (R$)
                    <input id="preco" name="preco" type="text" inputmode="decimal" placeholder="129,90" required value="{{ old('preco', $plano ? Dinheiro::paraCampo($plano->preco_centavos) : '') }}" @error('preco_centavos') aria-invalid="true" @enderror>
                    @error('preco_centavos')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="ciclo">Ciclo
                    <select id="ciclo" name="ciclo" required>
                        @foreach(CicloPlano::cases() as $ciclo)
                            <option value="{{ $ciclo->value }}" @selected(old('ciclo', $plano?->ciclo->value) === $ciclo->value)>{{ $ciclo->rotulo() }}</option>
                        @endforeach
                    </select>
                    @error('ciclo')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <fieldset>
                    <legend>Serviços incluídos</legend>
                    @forelse($servicos as $servico)
                        <label for="servico-{{ $servico->id }}">
                            <input id="servico-{{ $servico->id }}" type="checkbox" name="servicos[]" value="{{ $servico->id }}" @checked(in_array($servico->id, array_map('intval', (array) old('servicos', $marcados)), true))>
                            {{ $servico->nome }}@if(! $servico->ativo) (desativado)@endif
                        </label>
                    @empty
                        <p>Nenhum serviço cadastrado ainda.</p>
                    @endforelse
                </fieldset>
                <x-layout.actions>
                    <x-ui.button type="submit" action="save">Salvar</x-ui.button>
                </x-layout.actions>
            </form>
</div>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
