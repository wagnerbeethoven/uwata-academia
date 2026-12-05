<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Services\Retencao;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RetencaoController extends Controller
{
    public function index(Academia $academia, Retencao $retencao): View
    {
        Gate::authorize('gerir', $academia);

        return view('academia.retencao.index', [
            'academia' => $academia,
            'diasSemVir' => Retencao::DIAS_SEM_VIR,
            'emRisco' => $retencao->emRisco(),
            'receita' => $retencao->receitaRecorrente(),
            'coortes' => $retencao->coortes(),
            'picos' => $retencao->picos(),
        ]);
    }
}
