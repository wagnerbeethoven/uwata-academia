<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Services\EmitirCobrancaNoGateway;
use App\Services\Financeiro;
use App\Services\GerirCobranca;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CobrancaController extends Controller
{
    /** Filtros da lista: o valor da query string e o que cada um pede ao banco. */
    public const FILTROS = ['pendentes' => 'Pendentes', 'atraso' => 'Em atraso', 'pagas' => 'Pagas', 'canceladas' => 'Canceladas'];

    public function index(Request $request, Academia $academia, Financeiro $financeiro): View
    {
        Gate::authorize('viewAny', Cobranca::class);

        [$filtro, $busca] = $this->criterios($request);
        $consulta = $this->consulta($filtro, $busca);

        return view('academia.cobrancas.index', [
            'academia' => $academia,
            'cobrancas' => (clone $consulta)->with('matricula')->orderBy('vencimento')->orderBy('id')->paginate(25)->withQueryString(),
            'totalDaLista' => (int) (clone $consulta)->sum('valor_centavos'),
            'quantidadeDaLista' => (clone $consulta)->count(),
            'filtro' => $filtro,
            'filtros' => self::FILTROS,
            'busca' => $busca,
            'contagens' => collect(self::FILTROS)->map(fn ($r, $chave) => $this->consulta($chave, '')->count())->all(),
            'resumo' => $financeiro->resumo(),
            'emAtraso' => Cobranca::query()->emAtraso()->count(),
            'gatewayLigado' => EmitirCobrancaNoGateway::disponivel(),
        ]);
    }

    /** Baixa a lista filtrada em CSV (separador ponto e vírgula, como o Excel brasileiro espera). */
    public function exportar(Request $request, Academia $academia): StreamedResponse
    {
        Gate::authorize('exportar', Cobranca::class);

        [$filtro, $busca] = $this->criterios($request);
        $consulta = $this->consulta($filtro, $busca)->with('matricula')->orderBy('vencimento')->orderBy('id');
        // Texto que começa com = + - @ vira fórmula na planilha: o apóstrofo desarma.
        $seguro = fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) === 1 ? "'".$v : $v;

        return response()->streamDownload(function () use ($consulta, $seguro): void {
            $saida = fopen('php://output', 'w') ?: throw new RuntimeException('Não foi possível abrir a saída do CSV.');
            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, ['Aluno', 'Competência', 'Vencimento', 'Valor', 'Situação', 'Pago em', 'Forma'], ';');
            foreach ($consulta->lazyById(500) as $c) {
                fputcsv($saida, [
                    $seguro((string) ($c->matricula->aluno_nome ?? 'Aluno #'.$c->matricula->uwata_user_id)),
                    $c->competencia->format('m/Y'),
                    $c->vencimento->format('d/m/Y'),
                    number_format($c->valor_centavos / 100, 2, ',', ''),
                    $c->emAtraso() ? 'Em atraso' : $c->status->rotulo(),
                    $c->pago_em?->format('d/m/Y') ?? '',
                    $c->forma_pagamento?->rotulo() ?? '',
                ], ';');
            }
            fclose($saida);
        }, 'cobrancas-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: string, 1: string} filtro e busca válidos da query string */
    private function criterios(Request $request): array
    {
        $filtro = array_key_exists((string) $request->query('situacao'), self::FILTROS) ? (string) $request->query('situacao') : 'pendentes';

        return [$filtro, mb_substr(trim((string) $request->query('q')), 0, 80)];
    }

    /** @return Builder<Cobranca> */
    private function consulta(string $filtro, string $busca): Builder
    {
        return Cobranca::query()
            ->when($filtro === 'pendentes', fn ($q) => $q->where('status', CobrancaStatus::Pendente))
            ->when($filtro === 'atraso', fn ($q) => $q->emAtraso())
            ->when($filtro === 'pagas', fn ($q) => $q->where('status', CobrancaStatus::Paga))
            ->when($filtro === 'canceladas', fn ($q) => $q->where('status', CobrancaStatus::Cancelada))
            ->when($busca !== '', fn ($q) => $q->whereHas('matricula', fn ($m) => $m->where('aluno_nome', 'like', '%'.addcslashes($busca, '%_\\').'%')));
    }

    public function pagar(Request $request, Academia $academia, Cobranca $cobranca, GerirCobranca $cobrancas): RedirectResponse
    {
        Gate::authorize('update', $cobranca);
        $dados = $request->validate(['forma' => ['required', Rule::enum(FormaPagamento::class)]]);
        $cobrancas->registrarPagamento($request->user(), $cobranca, FormaPagamento::from($dados['forma']));

        return back()->with('status', 'Pagamento registrado.');
    }

    public function emitir(Request $request, Academia $academia, Cobranca $cobranca, EmitirCobrancaNoGateway $emitir): RedirectResponse
    {
        Gate::authorize('update', $cobranca);
        $dados = $request->validate([
            'forma' => ['required', Rule::in([FormaPagamento::Pix->value, FormaPagamento::Boleto->value])],
            'cpf_cnpj' => ['nullable', 'string', 'max:20'],
        ]);
        $emitida = $emitir->executar($request->user(), $cobranca, FormaPagamento::from($dados['forma']), $dados['cpf_cnpj'] ?? null);

        return back()->with('status', 'Cobrança emitida. Link de pagamento: '.($emitida->link_pagamento ?? 'em instantes, pelo gateway').'.');
    }

    public function cancelar(Request $request, Academia $academia, Cobranca $cobranca, GerirCobranca $cobrancas): RedirectResponse
    {
        Gate::authorize('update', $cobranca);
        $cobrancas->cancelar($request->user(), $cobranca);

        return back()->with('status', 'Cobrança cancelada.');
    }
}
