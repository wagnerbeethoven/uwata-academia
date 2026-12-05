<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\MatriculaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\AdicionarProfessorRequest;
use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataUnavailable;
use App\Models\Academia;
use App\Models\Matricula;
use App\Models\Professor;
use App\Services\Auditoria;
use App\Services\GerirProfessor;
use App\Services\Retencao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfessorController extends Controller
{
    public function index(Academia $academia): View
    {
        Gate::authorize('viewAny', Professor::class);

        return view('academia.professores.index', ['academia' => $academia, 'professores' => Professor::query()->orderBy('nome')->get()]);
    }

    public function create(Academia $academia): View
    {
        Gate::authorize('create', Professor::class);

        return view('academia.professores.create', ['academia' => $academia]);
    }

    public function store(AdicionarProfessorRequest $request, Academia $academia, GerirProfessor $professores): RedirectResponse
    {
        $professores->adicionar($request->user(), (string) $request->validated('email_professor'));

        return to_route('academia.professores.index', $academia)->with('status', 'Professor adicionado.');
    }

    /** Alunos do professor no Uwata, marcando quais têm matrícula ativa nesta academia. */
    public function show(Academia $academia, Professor $professor): View
    {
        Gate::authorize('view', $professor);

        $alunos = null;
        try {
            $alunos = app(UwataClient::class)->studentsOf($professor->uwata_user_id, 1, 100);
        } catch (UwataUnavailable) {
            // A tela abre sem a lista; o aviso explica.
        }

        $matriculados = Matricula::query()
            ->whereIn('status', array_map(fn (MatriculaStatus $s) => $s->value, array_filter(MatriculaStatus::cases(), fn (MatriculaStatus $s) => $s->ocupaVaga())))
            ->pluck('uwata_user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        return view('academia.professores.show', ['academia' => $academia, 'professor' => $professor, 'alunos' => $alunos, 'matriculados' => $matriculados, 'diasSemVir' => app(Retencao::class)->diasSemVirPorAluno(), 'limiteRisco' => Retencao::DIAS_SEM_VIR]);
    }

    public function alternar(Request $request, Academia $academia, Professor $professor): RedirectResponse
    {
        Gate::authorize('update', $professor);
        $professor->update(['ativo' => ! $professor->ativo]);
        Auditoria::registrar($request->user(), $professor->ativo ? 'professor.reativado' : 'professor.desativado', $professor);

        return to_route('academia.professores.index', $academia)->with('status', $professor->ativo ? 'Professor reativado.' : 'Professor desativado.');
    }
}
