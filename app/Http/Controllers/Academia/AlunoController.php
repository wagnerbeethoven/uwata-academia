<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\CobrancaStatus;
use App\Enums\MatriculaStatus;
use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Interessado;
use App\Models\Matricula;
use App\Models\Presenca;
use App\Services\Conquistas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Aluno é a pessoa (uwata_user_id); aqui ele aparece pelas matrículas que tem na academia. */
class AlunoController extends Controller
{
    public function index(Request $request, Academia $academia): View
    {
        Gate::authorize('viewAny', Matricula::class);

        $busca = trim((string) $request->query('q'));
        $alunos = Matricula::query()
            ->selectRaw('uwata_user_id, max(aluno_nome) as nome, count(*) as total, sum(case when status = ? then 1 else 0 end) as ativas', [MatriculaStatus::Ativa->value])
            ->when($busca !== '', fn ($q) => $q->where('aluno_nome', 'like', '%'.addcslashes($busca, '%_\\').'%'))
            ->groupBy('uwata_user_id')
            ->orderByRaw('max(aluno_nome)')
            ->paginate(25)->withQueryString();

        return view('academia.alunos.index', ['academia' => $academia, 'alunos' => $alunos, 'busca' => $busca]);
    }

    public function show(Academia $academia, int $aluno, Conquistas $conquistas): View
    {
        Gate::authorize('viewAny', Matricula::class);

        $matriculas = Matricula::query()->with(['plano', 'filial'])->where('uwata_user_id', $aluno)->latest('id')->get();
        abort_if($matriculas->isEmpty(), 404);
        $ids = $matriculas->pluck('id');

        return view('academia.alunos.show', [
            'academia' => $academia,
            'nome' => $matriculas->first()->aluno_nome ?? 'Aluno #'.$aluno,
            'matriculas' => $matriculas,
            'pago' => (int) Cobranca::query()->whereIn('matricula_id', $ids)->where('status', CobrancaStatus::Paga)->sum('valor_centavos'),
            'emAtraso' => (int) Cobranca::query()->whereIn('matricula_id', $ids)->emAtraso()->sum('valor_centavos'),
            'entradas' => Presenca::query()->whereIn('matricula_id', $ids)->count(),
            'ultimaEntrada' => Presenca::query()->whereIn('matricula_id', $ids)->max('entrada_em'),
            'indicacoes' => Interessado::query()->whereIn('indicado_por_matricula_id', $ids)->orderByDesc('id')->get(),
            'conquistas' => $conquistas->de(Presenca::query()->whereIn('matricula_id', $ids)->pluck('entrada_em')),
        ]);
    }
}
