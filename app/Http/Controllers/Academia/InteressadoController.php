<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\InteressadoStatus;
use App\Enums\MatriculaStatus;
use App\Enums\OrigemDoInteressado;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\SalvarInteressadoRequest;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Interessado;
use App\Models\Matricula;
use App\Services\Auditoria;
use App\Support\Whatsapp;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Funil de quem ainda não é aluno: do primeiro contato à aula experimental e à matrícula. */
class InteressadoController extends Controller
{
    public function index(Request $request, Academia $academia): View
    {
        Gate::authorize('viewAny', Interessado::class);

        $situacao = InteressadoStatus::tryFrom((string) $request->query('situacao'));
        $porSituacao = Interessado::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $total = (int) $porSituacao->sum();
        $matriculados = (int) ($porSituacao[InteressadoStatus::Matriculado->value] ?? 0);

        return view('academia.interessados.index', [
            'academia' => $academia,
            'situacao' => $situacao,
            'porSituacao' => $porSituacao,
            'total' => $total,
            'matriculados' => $matriculados,
            'conversao' => $total > 0 ? round($matriculados / $total * 100, 1) : null,
            'interessados' => Interessado::query()->with('filial')
                ->when($situacao, fn ($q) => $q->where('status', $situacao))
                ->orderByRaw('case when aula_em is null then 1 else 0 end')->orderBy('aula_em')->latest('id')
                ->paginate(25)->withQueryString(),
        ]);
    }

    public function create(Academia $academia): View
    {
        Gate::authorize('create', Interessado::class);

        return view('academia.interessados.form', ['academia' => $academia, 'interessado' => null, 'filiais' => Filial::query()->where('ativa', true)->orderBy('nome')->get(), 'indicadores' => $this->indicadores()]);
    }

    public function store(SalvarInteressadoRequest $request, Academia $academia): RedirectResponse
    {
        $interessado = Interessado::query()->create($this->dados($request) + ['status' => InteressadoStatus::Novo]);
        Auditoria::registrar($request->user(), 'interessado.criado', $interessado, ['origem' => $interessado->origem->value]);

        return to_route('academia.interessados.index', $academia)->with('status', 'Interessado cadastrado.');
    }

    public function edit(Academia $academia, Interessado $interessado): View
    {
        Gate::authorize('update', $interessado);

        return view('academia.interessados.form', ['academia' => $academia, 'interessado' => $interessado, 'filiais' => Filial::query()->where('ativa', true)->orderBy('nome')->get(), 'indicadores' => $this->indicadores(), 'zap' => $this->linkDaAula($academia, $interessado)]);
    }

    public function update(SalvarInteressadoRequest $request, Academia $academia, Interessado $interessado): RedirectResponse
    {
        $interessado->update($this->dados($request));
        Auditoria::registrar($request->user(), 'interessado.atualizado', $interessado);

        return to_route('academia.interessados.index', $academia)->with('status', 'Interessado atualizado.');
    }

    /** Muda a etapa do funil. Aula agendada pede a data; perdido pede o motivo; os dois ficam registrados. */
    public function situacao(Request $request, Academia $academia, Interessado $interessado): RedirectResponse
    {
        Gate::authorize('update', $interessado);
        $dados = $request->validate([
            'status' => ['required', Rule::enum(InteressadoStatus::class)],
            'aula_em' => ['nullable', 'date', 'after_or_equal:today', 'required_if:status,'.InteressadoStatus::AulaAgendada->value],
            'motivo_perda' => ['nullable', 'string', 'max:160', 'required_if:status,'.InteressadoStatus::Perdido->value],
        ], ['aula_em.required_if' => 'Informe o dia e a hora da aula.', 'aula_em.after_or_equal' => 'A aula precisa ser de hoje em diante.', 'motivo_perda.required_if' => 'Diga em poucas palavras por que a pessoa não entrou.']);

        $novo = InteressadoStatus::from($dados['status']);
        $anterior = $interessado->status;
        $interessado->update([
            'status' => $novo,
            'aula_em' => $novo === InteressadoStatus::AulaAgendada ? $dados['aula_em'] : $interessado->aula_em,
            'motivo_perda' => $novo === InteressadoStatus::Perdido ? $dados['motivo_perda'] : null,
        ]);
        Auditoria::registrar($request->user(), 'interessado.etapa', $interessado, ['de' => $anterior->value, 'para' => $novo->value]);

        return to_route('academia.interessados.index', $academia)->with('status', 'Situação atualizada para '.mb_strtolower($novo->rotulo()).'.');
    }

    /**
     * Alunos que podem indicar: matrícula ativa.
     *
     * @return Collection<int, Matricula>
     */
    private function indicadores()
    {
        return Matricula::query()->where('status', MatriculaStatus::Ativa)->orderBy('aluno_nome')->limit(300)->get(['id', 'aluno_nome', 'uwata_user_id']);
    }

    /** Marca (ou desmarca) que a academia deu o benefício combinado a quem indicou. Só vale para indicado que virou aluno. */
    public function beneficio(Request $request, Academia $academia, Interessado $interessado): RedirectResponse
    {
        Gate::authorize('update', $interessado);
        abort_unless($interessado->indicado_por_matricula_id !== null && $interessado->status === InteressadoStatus::Matriculado, 422, 'O benefício só vale para indicado que virou aluno.');

        $interessado->update(['beneficio_em' => $interessado->beneficio_em === null ? now() : null]);
        Auditoria::registrar($request->user(), $interessado->beneficio_em !== null ? 'interessado.beneficio_dado' : 'interessado.beneficio_desfeito', $interessado);

        $matricula = Matricula::query()->whereKey($interessado->indicado_por_matricula_id)->firstOrFail();

        return to_route('academia.alunos.show', [$academia, $matricula->uwata_user_id])->with('status', $interessado->beneficio_em !== null ? 'Benefício marcado como dado.' : 'Benefício desmarcado.');
    }

    /** @return array<string, mixed> */
    private function dados(SalvarInteressadoRequest $request): array
    {
        $dados = $request->validated();
        $dados['telefone'] = Whatsapp::normalizar($dados['telefone'] ?? null);
        $dados['email'] = filled($dados['email'] ?? null) ? mb_strtolower($dados['email']) : null;
        // Quem foi indicado por um aluno veio por indicação, sem precisar escolher duas vezes.
        if (filled($dados['indicado_por_matricula_id'] ?? null)) {
            $dados['origem'] = OrigemDoInteressado::Indicacao->value;
        }

        return $dados;
    }

    private function linkDaAula(Academia $academia, Interessado $interessado): ?string
    {
        if ($interessado->aula_em === null) {
            return null;
        }

        return Whatsapp::link($interessado->telefone, "Oi, {$interessado->nome}! Aqui é da {$academia->nome}. Sua aula experimental está marcada para ".$interessado->aula_em->format('d/m \à\s H:i').'. Te esperamos!');
    }
}
