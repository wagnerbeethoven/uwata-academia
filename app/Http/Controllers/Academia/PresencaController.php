<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\MatriculaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\RegistrarPresencaRequest;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Presenca;
use App\Services\GerirPresenca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PresencaController extends Controller
{
    public function index(Request $request, Academia $academia): View
    {
        Gate::authorize('viewAny', Presenca::class);

        $dia = $this->dia($request->query('dia'));
        $filialId = $request->integer('filial') ?: null;
        $presencas = Presenca::query()
            ->with(['matricula', 'filial'])
            ->whereBetween('entrada_em', [$dia->copy()->startOfDay(), $dia->copy()->endOfDay()])
            ->when($filialId, fn ($q) => $q->where('filial_id', $filialId))
            ->latest('entrada_em')
            ->paginate(50)
            ->withQueryString();

        return view('academia.presencas.index', [
            'academia' => $academia,
            'presencas' => $presencas,
            'dia' => $dia,
            'filialId' => $filialId,
            'filiais' => Filial::query()->orderBy('nome')->get(),
            'matriculas' => Matricula::query()->where('status', MatriculaStatus::Ativa)->orderBy('aluno_nome')->get(),
        ]);
    }

    public function store(RegistrarPresencaRequest $request, Academia $academia, GerirPresenca $presencas): RedirectResponse
    {
        $presenca = $presencas->registrar($request->user(), (int) $request->validated('matricula_id'), (int) $request->validated('filial_id'));

        // A entrada não é barrada por atraso (decisão pendente, ver issue); a recepção só é avisada.
        $atraso = Matricula::query()->find($presenca->matricula_id)?->emAtraso() ?? false;

        return to_route('academia.presencas.index', $academia)->with('status', $atraso ? 'Entrada registrada. Atenção: mensalidade em atraso.' : 'Entrada registrada.');
    }

    /** Data inválida ou ausente vale como hoje. */
    private function dia(mixed $valor): Carbon
    {
        if (is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1) {
            try {
                return Carbon::createFromFormat('!Y-m-d', $valor);
            } catch (\Throwable) {
                // cai para hoje
            }
        }

        return now()->startOfDay();
    }
}
