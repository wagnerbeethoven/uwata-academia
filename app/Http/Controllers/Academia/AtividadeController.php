<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\User;
use App\Support\AtividadeLegivel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Quem fez o quê na academia: o registro de auditoria em linguagem de gente, para o dono e o gestor conferirem. */
class AtividadeController extends Controller
{
    public function index(Request $request, Academia $academia): View
    {
        Gate::authorize('gerir', $academia);

        $area = (string) $request->query('area', '');
        $area = array_key_exists($area, AtividadeLegivel::areas()) ? $area : '';

        $eventos = AuditoriaEvento::query()
            ->where('academia_id', $academia->id)
            ->when($area !== '', fn ($q) => $q->where('acao', 'like', $area.'.%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $atores = User::query()->whereIn('id', $eventos->pluck('ator_id')->filter()->unique())->pluck('name', 'id');

        return view('academia.atividade.index', [
            'academia' => $academia,
            'eventos' => $eventos,
            'atores' => $atores,
            'area' => $area,
            'areas' => AtividadeLegivel::areas(),
        ]);
    }
}
