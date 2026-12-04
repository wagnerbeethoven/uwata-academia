<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\PlanoStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\SalvarPlanoRequest;
use App\Models\Academia;
use App\Models\Plano;
use App\Models\Servico;
use App\Services\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlanoController extends Controller
{
    public function index(Academia $academia): View
    {
        Gate::authorize('viewAny', Plano::class);

        return view('academia.planos.index', ['academia' => $academia, 'planos' => Plano::query()->with('servicos')->orderBy('status')->orderBy('nome')->get()]);
    }

    public function create(Academia $academia): View
    {
        Gate::authorize('create', Plano::class);

        return view('academia.planos.form', ['academia' => $academia, 'plano' => null, 'servicos' => Servico::query()->where('ativo', true)->orderBy('nome')->get(), 'marcados' => []]);
    }

    public function store(SalvarPlanoRequest $request, Academia $academia): RedirectResponse
    {
        $plano = Plano::query()->create($request->safe()->only(['nome', 'descricao', 'preco_centavos', 'ciclo']) + ['status' => PlanoStatus::Ativo]);
        $plano->servicos()->sync($request->validated('servicos') ?? []);
        Auditoria::registrar($request->user(), 'plano.criado', $plano, ['preco_centavos' => $plano->preco_centavos]);

        return to_route('academia.planos.index', $academia)->with('status', 'Plano cadastrado.');
    }

    public function edit(Academia $academia, Plano $plano): View
    {
        Gate::authorize('update', $plano);

        $marcados = $plano->servicos()->pluck('servicos.id')->map(fn ($id) => (int) $id)->all();
        $servicos = Servico::query()->where(fn ($q) => $q->where('ativo', true)->orWhereIn('id', $marcados))->orderBy('nome')->get();

        return view('academia.planos.form', ['academia' => $academia, 'plano' => $plano, 'servicos' => $servicos, 'marcados' => $marcados]);
    }

    /** Reajuste vale só para matrículas novas: cada matrícula guarda o preço de quando nasceu. */
    public function update(SalvarPlanoRequest $request, Academia $academia, Plano $plano): RedirectResponse
    {
        $plano->update($request->safe()->only(['nome', 'descricao', 'preco_centavos', 'ciclo']));
        $plano->servicos()->sync($request->validated('servicos') ?? []);
        Auditoria::registrar($request->user(), 'plano.atualizado', $plano, ['preco_centavos' => $plano->preco_centavos]);

        return to_route('academia.planos.index', $academia)->with('status', 'Plano atualizado.');
    }

    public function alternar(Request $request, Academia $academia, Plano $plano): RedirectResponse
    {
        Gate::authorize('update', $plano);
        $plano->update(['status' => $plano->status === PlanoStatus::Ativo ? PlanoStatus::Arquivado : PlanoStatus::Ativo]);
        Auditoria::registrar($request->user(), 'plano.'.($plano->status === PlanoStatus::Ativo ? 'reativado' : 'arquivado'), $plano);

        return to_route('academia.planos.index', $academia)->with('status', $plano->status === PlanoStatus::Ativo ? 'Plano reativado.' : 'Plano arquivado.');
    }
}
