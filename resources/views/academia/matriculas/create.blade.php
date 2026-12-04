@php use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Nova matrícula'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'matriculas'])
            <h1>Nova matrícula</h1>
            <x-ui.form-errors :errors="$errors" />
            @if($planos->isEmpty() || $filiais->isEmpty())
                <x-ui.notice variant="warning">Para matricular, cadastre antes ao menos uma filial ativa e um plano ativo.</x-ui.notice>
            @else
                <form method="post" action="{{ route('academia.matriculas.store', $academia) }}" class="uwata-stack-form">
                    @csrf
                    <label for="email_aluno">E-mail do aluno no {{ config('app.name') }}
                        <input id="email_aluno" name="email_aluno" type="email" maxlength="255" required value="{{ old('email_aluno') }}" @error('email_aluno') aria-invalid="true" @enderror>
                        @error('email_aluno')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <label for="plano_id">Plano
                        <select id="plano_id" name="plano_id" required>
                            @foreach($planos as $plano)
                                <option value="{{ $plano->id }}" @selected((int) old('plano_id') === $plano->id)>{{ $plano->nome }} — {{ Dinheiro::formatar($plano->preco_centavos) }} ({{ $plano->ciclo->rotulo() }})</option>
                            @endforeach
                        </select>
                        @error('plano_id')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <label for="filial_id">Filial
                        <select id="filial_id" name="filial_id" required>
                            @foreach($filiais as $filial)
                                <option value="{{ $filial->id }}" @selected((int) old('filial_id') === $filial->id)>{{ $filial->nome }}</option>
                            @endforeach
                        </select>
                        @error('filial_id')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <label for="inicio">Início
                        <input id="inicio" name="inicio" type="date" required value="{{ old('inicio', now()->toDateString()) }}" @error('inicio') aria-invalid="true" @enderror>
                        @error('inicio')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <x-layout.actions>
                        <x-ui.button type="submit" action="save">Matricular</x-ui.button>
                    </x-layout.actions>
                </form>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
