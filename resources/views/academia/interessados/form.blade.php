@php use App\Enums\InteressadoStatus; use App\Enums\OrigemDoInteressado; @endphp
<x-layouts.app :title="$interessado ? 'Interessado' : 'Novo interessado'">
    <x-layout.page width="narrow">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>{{ $interessado ? $interessado->nome : 'Novo interessado' }}</h1></div></header>
            <x-ui.form-errors :errors="$errors" />
            <div class="ac-card ac-pad">
                <form method="post" action="{{ $interessado ? route('academia.interessados.update', [$academia, $interessado]) : route('academia.interessados.store', $academia) }}" class="uwata-stack-form">
                    @csrf
                    @if($interessado) @method('PUT') @endif
                    <label for="nome">Nome
                        <input id="nome" name="nome" type="text" maxlength="120" required value="{{ old('nome', $interessado?->nome) }}" @error('nome') aria-invalid="true" @enderror>
                    </label>
                    <label for="telefone">WhatsApp
                        <input id="telefone" name="telefone" type="tel" inputmode="tel" maxlength="20" autocomplete="off" placeholder="(11) 91234-5678" value="{{ old('telefone', \App\Support\Whatsapp::formatar($interessado?->telefone)) }}" @error('telefone') aria-invalid="true" @enderror>
                    </label>
                    <label for="email">E-mail
                        <input id="email" name="email" type="email" maxlength="255" autocomplete="off" value="{{ old('email', $interessado?->email) }}" @error('email') aria-invalid="true" @enderror>
                    </label>
                    <label for="origem">Como conheceu a academia
                        <select id="origem" name="origem" required>
                            @foreach(OrigemDoInteressado::cases() as $origem)
                                <option value="{{ $origem->value }}" @selected(old('origem', $interessado?->origem?->value) === $origem->value)>{{ $origem->rotulo() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label for="filial_id">Filial de interesse (opcional)
                        <select id="filial_id" name="filial_id">
                            <option value="">Qualquer uma</option>
                            @foreach($filiais as $filial)
                                <option value="{{ $filial->id }}" @selected((int) old('filial_id', $interessado?->filial_id) === $filial->id)>{{ $filial->nome }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label for="indicado_por_matricula_id">Indicado por um aluno (opcional)
                        <select id="indicado_por_matricula_id" name="indicado_por_matricula_id">
                            <option value="">Ninguém</option>
                            @foreach($indicadores as $indicador)
                                <option value="{{ $indicador->id }}" @selected((int) old('indicado_por_matricula_id', $interessado?->indicado_por_matricula_id) === $indicador->id)>{{ $indicador->aluno_nome ?? 'Aluno #'.$indicador->uwata_user_id }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label for="observacao">Observações
                        <textarea id="observacao" name="observacao" rows="3" maxlength="1000">{{ old('observacao', $interessado?->observacao) }}</textarea>
                    </label>
                    <x-layout.actions><x-ui.button type="submit" action="save">Salvar</x-ui.button></x-layout.actions>
                </form>
            </div>

            @if($interessado)
                <div class="ac-card ac-pad">
                    <h2>Etapa do funil</h2>
                    <p><x-ui.badge :tone="$interessado->status->tom()">{{ $interessado->status->rotulo() }}</x-ui.badge>@if($interessado->aula_em)<span class="ac-sub"> · aula em {{ $interessado->aula_em->format('d/m/Y \à\s H:i') }}</span>@endif</p>
                    @if($zap ?? null)<p><a class="ac-link" href="{{ $zap }}" rel="noopener noreferrer" target="_blank">Lembrar da aula no WhatsApp</a></p>@endif
                    <form method="post" action="{{ route('academia.interessados.situacao', [$academia, $interessado]) }}" class="uwata-stack-form">
                        @csrf
                        <label for="status">Mudar para
                            <select id="status" name="status" required>
                                @foreach(InteressadoStatus::cases() as $caso)
                                    <option value="{{ $caso->value }}" @selected($interessado->status === $caso)>{{ $caso->rotulo() }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label for="aula_em">Dia e hora da aula (se agendada)
                            <input id="aula_em" name="aula_em" type="datetime-local" value="{{ old('aula_em', $interessado->aula_em?->format('Y-m-d\TH:i')) }}">
                        </label>
                        <label for="motivo_perda">Motivo (se perdido)
                            <input id="motivo_perda" name="motivo_perda" type="text" maxlength="160" value="{{ old('motivo_perda', $interessado->motivo_perda) }}">
                        </label>
                        <x-layout.actions align="start"><x-ui.button type="submit" variant="secondary" action="save">Atualizar etapa</x-ui.button></x-layout.actions>
                    </form>
                </div>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
