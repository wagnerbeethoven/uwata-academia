<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Plano;
use App\Services\ReajustarPlano;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReajusteDePlanoController extends Controller
{
    public function edit(Request $request, Academia $academia, Plano $plano, ReajustarPlano $reajuste): View
    {
        Gate::authorize('update', $plano);

        $centesimos = ReajustarPlano::percentualParaCentesimos($request->query('percentual'));

        return view('academia.planos.reajuste', [
            'academia' => $academia,
            'plano' => $plano,
            'percentual' => (string) $request->query('percentual', ''),
            'centesimos' => $centesimos,
            'invalido' => $request->filled('percentual') && $centesimos === null,
            'previa' => $centesimos === null ? null : $reajuste->previa($plano, $centesimos),
        ]);
    }

    public function update(Request $request, Academia $academia, Plano $plano, ReajustarPlano $reajuste): RedirectResponse
    {
        Gate::authorize('update', $plano);

        $dados = $request->validate(['percentual' => ['required', 'string', 'max:10'], 'atualizar_plano' => ['nullable', 'boolean']]);
        $centesimos = ReajustarPlano::percentualParaCentesimos($dados['percentual']);
        if ($centesimos === null) {
            throw ValidationException::withMessages(['percentual' => 'Informe um percentual entre -50 e 100, como 5 ou 4,5.']);
        }

        $quantas = $reajuste->aplicar($request->user(), $plano, $centesimos, $request->boolean('atualizar_plano'));

        return to_route('academia.planos.index', $academia)->with('status', "Reajuste aplicado a {$quantas} ".($quantas === 1 ? 'matrícula' : 'matrículas').'. Vale a partir das próximas cobranças.');
    }
}
