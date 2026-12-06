@php use App\Enums\CobrancaStatus; use App\Enums\MatriculaStatus; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="$matricula->aluno_nome ?? 'Matrícula'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div class="ac-head__pessoa"><x-ui.avatar size="xl" :nome="$matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id" /><div><h1>{{ $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id }}</h1><p class="ac-head__sub">Matrícula, cobranças e entradas.</p></div></div>
                <x-layout.actions align="start">
                    @if($matricula->status === MatriculaStatus::Ativa && $matricula->fim && auth()->user()->can('update', $matricula))
                        <form method="post" action="{{ route('academia.matriculas.renovar', [$academia, $matricula]) }}">@csrf<x-ui.button type="submit" variant="secondary" :icon="false">Renovar</x-ui.button></form>
                    @endif
                    <x-ui.button variant="secondary" :icon="false" :href="route('academia.matriculas.carteirinha', [$academia, $matricula])">Carteirinha</x-ui.button>
                    <x-ui.button variant="text" :icon="false" :href="route('academia.alunos.show', [$academia, $matricula->uwata_user_id])">Ver aluno</x-ui.button>
                    <x-ui.button variant="text" :icon="false" :href="route('academia.matriculas.index', $academia)">Voltar às matrículas</x-ui.button>
                </x-layout.actions>
            </header>

            <nav class="ac-ancoras" aria-label="Seções desta página"><a class="ac-link" href="#contrato">Contrato</a><a class="ac-link" href="#cobrancas">Cobranças</a><a class="ac-link" href="#entradas">Últimas entradas</a></nav>
            <section class="ac-card ac-pad">
                <x-ui.detail-list>
                    <x-ui.detail label="Situação">{{ $matricula->status->rotulo() }}</x-ui.detail>
                    <x-ui.detail label="Plano">{{ $matricula->plano?->nome }}</x-ui.detail>
                    <x-ui.detail label="Filial">{{ $matricula->filial?->nome }}</x-ui.detail>
                    <x-ui.detail label="Preço combinado">{{ Dinheiro::formatar($matricula->preco_centavos) }}</x-ui.detail>
                    <x-ui.detail label="Início">{{ $matricula->inicio->format('d/m/Y') }}</x-ui.detail>
                    <x-ui.detail label="Fim">{{ $matricula->fim?->format('d/m/Y') ?? 'Sem data final' }}</x-ui.detail>
                    <x-ui.detail label="WhatsApp">{{ \App\Support\Whatsapp::formatar($matricula->telefone) ?? 'Não informado' }}</x-ui.detail>
                    <x-ui.detail label="E-mail do aluno">{{ $matricula->email ?? 'Não informado' }}</x-ui.detail>
                </x-ui.detail-list>
                <form method="post" action="{{ route('academia.matriculas.contato', [$academia, $matricula]) }}" class="uwata-stack-form">
                    @csrf @method('PUT')
                    <label for="telefone">Atualizar o WhatsApp do aluno
                        <input id="telefone" name="telefone" type="tel" inputmode="tel" maxlength="20" autocomplete="off" placeholder="(11) 91234-5678" value="{{ old('telefone') }}" @error('telefone') aria-invalid="true" @enderror>
                        @error('telefone')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <label for="email">Atualizar o e-mail do aluno
                        <input id="email" name="email" type="email" maxlength="255" autocomplete="off" placeholder="aluno@exemplo.com" value="{{ old('email', $matricula->email) }}" @error('email') aria-invalid="true" @enderror>
                        @error('email')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <x-layout.actions align="start"><x-ui.button type="submit" variant="secondary" action="save">Salvar contato</x-ui.button></x-layout.actions>
                </form>
            </section>

            @can('contato', $matricula)
            <details class="ac-card ac-pad ac-recolhe" @if($errors->has('id_externo') || $matricula->id_externo) open @endif>
                <summary><h2 id="titulo-leitor">Leitor facial e catraca</h2></summary>
                <p class="ac-sub">O número com que o aluno foi cadastrado no equipamento. A catraca manda esse número e o sistema libera a entrada. A foto e o modelo do rosto ficam só no equipamento, nunca aqui.</p>
                <form method="post" action="{{ route('academia.matriculas.leitor', [$academia, $matricula]) }}" class="uwata-stack-form">
                    @csrf @method('PUT')
                    <label for="id_externo">Número no equipamento
                        <input id="id_externo" name="id_externo" type="text" maxlength="40" autocomplete="off" value="{{ old('id_externo', $matricula->id_externo) }}" @error('id_externo') aria-invalid="true" @enderror>
                        @error('id_externo')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <x-layout.actions align="start"><x-ui.button type="submit" variant="secondary" action="save">Salvar</x-ui.button></x-layout.actions>
                </form>
            </details>
            @endcan

            <section class="ac-card ac-pad">
                <h2 id="contrato">Contrato</h2>
                @if($matricula->contrato)
                    <p><x-ui.badge :tone="$matricula->contrato->status === \App\Enums\ContratoStatus::Assinado ? 'success' : 'warning'">{{ $matricula->contrato->status->rotulo() }}</x-ui.badge>
                        @if($matricula->contrato->assinado_em)<span class="ac-sub"> · {{ $matricula->contrato->assinado_em->format('d/m/Y') }}, {{ $matricula->contrato->forma_aceite?->rotulo() }}</span>@endif</p>
                    <x-layout.actions align="start"><x-ui.button variant="secondary" :icon="false" :href="route('academia.contratos.show', [$academia, $matricula->contrato])">Abrir e imprimir</x-ui.button></x-layout.actions>
                @else
                    <p>Esta matrícula ainda não tem contrato.</p>
                    <form method="post" action="{{ route('academia.matriculas.contrato', [$academia, $matricula]) }}">@csrf<x-ui.button type="submit" variant="secondary" :icon="false">Gerar contrato</x-ui.button></form>
                @endif
            </section>

            <h2 id="cobrancas">Cobranças</h2>
            @if($cobrancas->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col" class="is-numeric">Valor</th><th scope="col">Vence</th><th scope="col">Pagamento</th><th scope="col">Situação</th></tr></thead>
                    <tbody>
                    @foreach($cobrancas as $cobranca)
                        <tr>
                            <td data-label="Valor" class="is-numeric"><strong>{{ Dinheiro::formatar($cobranca->valor_centavos) }}</strong></td>
                            <td data-label="Vence">{{ $cobranca->vencimento->format('d/m/Y') }}</td>
                            <td data-label="Pagamento">@if($cobranca->pago_em)paga em {{ $cobranca->pago_em->format('d/m/Y') }} ({{ $cobranca->forma_pagamento?->rotulo() }})@else — @endif</td>
                            <td data-label="Situação"><x-ui.badge :tone="$cobranca->emAtraso() ? 'danger' : match ($cobranca->status) { CobrancaStatus::Paga => 'success', CobrancaStatus::Pendente => 'warning', default => 'muted' }">{{ $cobranca->emAtraso() ? 'Em atraso' : $cobranca->status->rotulo() }}</x-ui.badge></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Sem cobranças" boxed>As cobranças nascem com a matrícula e a cada renovação.</x-ui.empty>
            @endif

            <h2 id="entradas">Últimas entradas</h2>
            @if($presencas->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Entrada</th><th scope="col">Filial</th></tr></thead>
                    <tbody>
                    @foreach($presencas as $presenca)
                        <tr><td data-label="Entrada"><strong>{{ $presenca->entrada_em->format('d/m/Y H:i') }}</strong></td><td data-label="Filial">{{ $presenca->filial?->nome }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhuma entrada registrada" boxed>As entradas registradas na recepção aparecem aqui.</x-ui.empty>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
