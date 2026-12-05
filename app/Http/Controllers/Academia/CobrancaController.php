<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Services\GerirCobranca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CobrancaController extends Controller
{
    /** Filtros da lista: o valor da query string e o que cada um pede ao banco. */
    public const FILTROS = ['pendentes' => 'Pendentes', 'atraso' => 'Em atraso', 'pagas' => 'Pagas', 'canceladas' => 'Canceladas'];

    public function index(Request $request, Academia $academia): View
    {
        Gate::authorize('viewAny', Cobranca::class);

        $filtro = array_key_exists((string) $request->query('situacao'), self::FILTROS) ? (string) $request->query('situacao') : 'pendentes';
        $cobrancas = Cobranca::query()->with('matricula')
            ->when($filtro === 'pendentes', fn ($q) => $q->where('status', CobrancaStatus::Pendente))
            ->when($filtro === 'atraso', fn ($q) => $q->emAtraso())
            ->when($filtro === 'pagas', fn ($q) => $q->where('status', CobrancaStatus::Paga))
            ->when($filtro === 'canceladas', fn ($q) => $q->where('status', CobrancaStatus::Cancelada))
            ->orderBy('vencimento')->orderBy('id')
            ->paginate(25)->withQueryString();

        return view('academia.cobrancas.index', [
            'academia' => $academia,
            'cobrancas' => $cobrancas,
            'filtro' => $filtro,
            'filtros' => self::FILTROS,
            'emAtraso' => Cobranca::query()->emAtraso()->count(),
        ]);
    }

    public function pagar(Request $request, Academia $academia, Cobranca $cobranca, GerirCobranca $cobrancas): RedirectResponse
    {
        Gate::authorize('update', $cobranca);
        $dados = $request->validate(['forma' => ['required', Rule::enum(FormaPagamento::class)]]);
        $cobrancas->registrarPagamento($request->user(), $cobranca, FormaPagamento::from($dados['forma']));

        return back()->with('status', 'Pagamento registrado.');
    }

    public function cancelar(Request $request, Academia $academia, Cobranca $cobranca, GerirCobranca $cobrancas): RedirectResponse
    {
        Gate::authorize('update', $cobranca);
        $cobrancas->cancelar($request->user(), $cobranca);

        return back()->with('status', 'Cobrança cancelada.');
    }
}
