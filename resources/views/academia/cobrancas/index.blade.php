@php use App\Enums\CobrancaStatus; use App\Enums\FormaPagamento; use App\Support\Dinheiro; @endphp
<x-layouts.app :title="'Cobranças'">
    <x-layout.page width="wide">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Cobranças</h1><p class="ac-head__sub">Mensalidades geradas, o que já entrou e o que está atrasado.</p></div>
                @can('exportar', \App\Models\Cobranca::class)<x-ui.button variant="secondary" :icon="false" :href="route('academia.cobrancas.exportar', array_filter(['situacao' => $filtro, 'q' => $busca !== '' ? $busca : null, 'academia' => $academia]))">Baixar CSV</x-ui.button>@endcan
            </header>
            <x-ui.form-errors :errors="$errors" />

            <section class="ac-kpis" aria-label="Resumo financeiro">
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Recebido no mês</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($resumo['recebido_mes']) }}</strong>
                    @if($resumo['variacao'] !== null)
                        <span class="ac-kpi__note {{ $resumo['variacao'] >= 0 ? 'is-up' : 'is-down' }}">{{ $resumo['variacao'] >= 0 ? '▲' : '▼' }} {{ abs($resumo['variacao']) }}% sobre o mês anterior</span>
                    @else
                        <span class="ac-kpi__note">Sem mês anterior para comparar</span>
                    @endif
                </div>
                <div class="ac-kpi">
                    <span class="ac-kpi__label">A receber</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($resumo['a_receber']) }}</strong>
                    <span class="ac-kpi__note">{{ Dinheiro::formatar($resumo['previsto_30']) }} vencem em 30 dias</span>
                </div>
                <div class="ac-kpi @if($resumo['em_atraso'] > 0) ac-kpi--alert @endif">
                    <span class="ac-kpi__label">Em atraso</span>
                    <strong class="ac-kpi__value">{{ Dinheiro::formatar($resumo['em_atraso']) }}</strong>
                    <span class="ac-kpi__note">{{ $emAtraso }} {{ $emAtraso === 1 ? 'cobrança' : 'cobranças' }}</span>
                </div>
                <div class="ac-kpi">
                    <span class="ac-kpi__label">Inadimplência</span>
                    <strong class="ac-kpi__value">{{ $resumo['inadimplencia'] !== null ? number_format($resumo['inadimplencia'], 1, ',', '.').'%' : '—' }}</strong>
                    <span class="ac-kpi__note">Atrasado sobre o emitido nos últimos 90 dias</span>
                </div>
            </section>

            <div class="ac-toolbar">
                <x-ui.tabs label="Situação das cobranças">
                    @foreach($filtros as $chave => $rotulo)
                        <x-ui.tab :href="route('academia.cobrancas.index', array_filter(['academia' => $academia, 'situacao' => $chave, 'q' => $busca !== '' ? $busca : null]))" :active="$filtro === $chave" :count="$contagens[$chave]">{{ $rotulo }}</x-ui.tab>
                    @endforeach
                </x-ui.tabs>
                <form method="get" action="{{ route('academia.cobrancas.index', $academia) }}" class="ac-search" role="search">
                    <input type="hidden" name="situacao" value="{{ $filtro }}">
                    <label for="busca" class="sr-only">Buscar aluno</label>
                    <input id="busca" name="q" type="search" maxlength="80" placeholder="Buscar aluno" value="{{ $busca }}">
                </form>
            </div>

            @if($cobrancas->isNotEmpty())
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Aluno</th><th scope="col">Competência</th><th scope="col">Vencimento</th><th scope="col" class="is-numeric">Valor</th><th scope="col">Situação</th><th scope="col">Pagamento</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($cobrancas as $cobranca)
                        @php
                            $atraso = $cobranca->emAtraso();
                            $diasAtraso = $atraso ? (int) $cobranca->vencimento->diffInDays(now()->startOfDay()) : 0;
                            $tom = $atraso ? 'danger' : match ($cobranca->status) {
                                CobrancaStatus::Paga => 'success',
                                CobrancaStatus::Pendente => 'warning',
                                default => 'muted',
                            };
                        @endphp
                        <tr>
                            <td data-label="Aluno"><x-ui.pessoa size="sm" :nome="$cobranca->matricula?->aluno_nome ?? 'Aluno #'.$cobranca->matricula?->uwata_user_id" /></td>
                            <td data-label="Competência">{{ $cobranca->competencia->format('m/Y') }}</td>
                            <td data-label="Vencimento">{{ $cobranca->vencimento->format('d/m/Y') }}@if($atraso)<span class="ac-sub is-danger"> · há {{ $diasAtraso }} {{ $diasAtraso === 1 ? 'dia' : 'dias' }}</span>@endif</td>
                            <td data-label="Valor" class="is-numeric ac-money @if($cobranca->status === CobrancaStatus::Cancelada) is-struck @endif">{{ Dinheiro::formatar($cobranca->valor_centavos) }}</td>
                            <td data-label="Situação"><x-ui.badge :tone="$tom">{{ $atraso ? 'Em atraso' : $cobranca->status->rotulo() }}</x-ui.badge></td>
                            <td data-label="Pagamento">@if($cobranca->pago_em){{ $cobranca->pago_em->format('d/m/Y') }}<span class="ac-sub"> · {{ $cobranca->forma_pagamento?->rotulo() }}</span>@else<span class="ac-sub">—</span>@endif</td>
                            <td data-label="Ações" class="ac-actions-cell">
                                @if($atraso && $cobranca->matricula && ($zap = \App\Support\Whatsapp::link($cobranca->matricula->telefone, \App\Support\MensagemDeContato::atraso($cobranca->matricula, $cobranca, $academia->nome))))
                                    <a class="ac-link" href="{{ $zap }}" target="_blank" rel="noopener noreferrer">Cobrar no WhatsApp<span class="sr-only"> (abre em nova aba)</span></a>
                                @endif
                                @if(! $atraso && $cobranca->status === CobrancaStatus::Pendente && $cobranca->matricula && $cobranca->vencimento->lte(now()->startOfDay()->addDays(3)) && ($lembrar = \App\Support\Whatsapp::link($cobranca->matricula->telefone, \App\Support\MensagemDeContato::lembrete($cobranca->matricula, $cobranca, $academia->nome))))
                                    <a class="ac-link" href="{{ $lembrar }}" target="_blank" rel="noopener noreferrer">Lembrar no WhatsApp<span class="sr-only"> (abre em nova aba)</span></a>
                                @endif
                                @if($cobranca->status === CobrancaStatus::Pendente && auth()->user()->can('update', $cobranca))
                                    <details class="ac-more">
                                        <summary aria-label="Ações da cobrança de {{ $cobranca->matricula?->aluno_nome ?? 'aluno' }}">Ações</summary>
                                        <div class="ac-more__menu ac-more__menu--form">
                                            <form method="post" action="{{ route('academia.cobrancas.pagar', [$academia, $cobranca]) }}" class="ac-pay">
                                                @csrf
                                                <label for="forma-{{ $cobranca->id }}">Forma de pagamento</label>
                                                <select id="forma-{{ $cobranca->id }}" name="forma" required>
                                                    @foreach(FormaPagamento::cases() as $forma)
                                                        <option value="{{ $forma->value }}">{{ $forma->rotulo() }}</option>
                                                    @endforeach
                                                </select>
                                                <x-ui.button type="submit" size="sm" :icon="false">Registrar pagamento</x-ui.button>
                                            </form>
                                            @if($gatewayLigado && $cobranca->gateway_id === null)
                                                <form method="post" action="{{ route('academia.cobrancas.emitir', [$academia, $cobranca]) }}" class="ac-pay">
                                                    @csrf
                                                    <label for="emitir-{{ $cobranca->id }}">Cobrar pelo gateway</label>
                                                    <select id="emitir-{{ $cobranca->id }}" name="forma" required>
                                                        <option value="pix">Pix</option>
                                                        <option value="boleto">Boleto</option>
                                                    </select>
                                                    @if(blank($cobranca->matricula->cpf_cnpj))
                                                        <label for="cpf-{{ $cobranca->id }}">CPF ou CNPJ do pagador</label>
                                                        <input id="cpf-{{ $cobranca->id }}" name="cpf_cnpj" inputmode="numeric" maxlength="18" autocomplete="off" required>
                                                    @endif
                                                    <x-ui.button type="submit" size="sm" variant="secondary" :icon="false">Emitir cobrança</x-ui.button>
                                                </form>
                                            @elseif($cobranca->link_pagamento)
                                                <a href="{{ $cobranca->link_pagamento }}" rel="noopener noreferrer" target="_blank">Abrir link de pagamento</a>
                                            @endif
                                            <form method="post" action="{{ route('academia.cobrancas.cancelar', [$academia, $cobranca]) }}">@csrf<button type="submit" class="is-danger">Cancelar cobrança</button></form>
                                        </div>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="3" data-label="Total">{{ $quantidadeDaLista }} {{ $quantidadeDaLista === 1 ? 'cobrança' : 'cobranças' }} nesta lista</td><td class="is-numeric ac-money" data-label="Total">{{ Dinheiro::formatar($totalDaLista) }}</td><td colspan="3"></td></tr></tfoot>
                </table>
            </div>
            @else
                <x-ui.empty title="Nenhuma cobrança nesta lista" boxed>As cobranças nascem com a matrícula e a cada renovação.</x-ui.empty>
            @endif
            {{ $cobrancas->links() }}
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
