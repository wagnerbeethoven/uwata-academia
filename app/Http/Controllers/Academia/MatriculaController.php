<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\MatriculaStatus;
use App\Enums\PlanoStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Academia\CriarMatriculaRequest;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Services\Auditoria;
use App\Services\GerirCobranca;
use App\Services\GerirMatricula;
use App\Support\Whatsapp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MatriculaController extends Controller
{
    public function index(Request $request, Academia $academia): View
    {
        Gate::authorize('viewAny', Matricula::class);

        $busca = trim((string) $request->query('q'));
        $situacao = MatriculaStatus::tryFrom((string) $request->query('situacao'));
        $soAtraso = $request->boolean('atraso');

        return view('academia.matriculas.index', [
            'academia' => $academia,
            'busca' => $busca,
            'situacao' => $situacao,
            'soAtraso' => $soAtraso,
            'filtrado' => $busca !== '' || $situacao !== null || $soAtraso,
            'matriculas' => Matricula::query()->with(['plano', 'filial'])
                ->withExists(['cobrancas as em_atraso' => fn ($q) => $q->emAtraso()])
                ->when($busca !== '', fn ($q) => $q->where('aluno_nome', 'like', '%'.addcslashes($busca, '%_\\').'%'))
                ->when($situacao, fn ($q) => $q->where('status', $situacao))
                ->when($soAtraso, fn ($q) => $q->whereHas('cobrancas', fn ($c) => $c->emAtraso()))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function exportar(Request $request, Academia $academia): StreamedResponse
    {
        Gate::authorize('exportar', Matricula::class);

        $situacao = MatriculaStatus::tryFrom((string) $request->query('situacao'));
        $consulta = Matricula::query()->with(['plano', 'filial'])->when($situacao, fn ($q) => $q->where('status', $situacao))->orderBy('id');
        // Texto que começa com = + - @ vira fórmula na planilha: o apóstrofo desarma.
        $seguro = fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) === 1 ? "'".$v : $v;

        return response()->streamDownload(function () use ($consulta, $seguro): void {
            $saida = fopen('php://output', 'w') ?: throw new RuntimeException('Não foi possível abrir a saída do CSV.');
            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, ['Aluno', 'E-mail', 'WhatsApp', 'Plano', 'Filial', 'Situação', 'Início', 'Fim', 'Preço'], ';');
            foreach ($consulta->lazyById(500) as $m) {
                fputcsv($saida, [
                    $seguro((string) ($m->aluno_nome ?? 'Aluno #'.$m->uwata_user_id)),
                    $seguro((string) ($m->email ?? '')),
                    Whatsapp::formatar($m->telefone) ?? '',
                    $seguro((string) ($m->plano->nome)),
                    $seguro((string) ($m->filial->nome)),
                    $m->status->rotulo(),
                    $m->inicio->format('d/m/Y'),
                    $m->fim?->format('d/m/Y') ?? '',
                    number_format($m->preco_centavos / 100, 2, ',', ''),
                ], ';');
            }
            fclose($saida);
        }, 'matriculas-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Academia $academia, Matricula $matricula): View
    {
        Gate::authorize('view', $matricula);

        return view('academia.matriculas.show', [
            'academia' => $academia,
            'matricula' => $matricula->load(['plano', 'filial', 'contrato']),
            'cobrancas' => $matricula->cobrancas()->orderByDesc('competencia')->get(),
            'presencas' => Presenca::query()->where('matricula_id', $matricula->id)->with('filial')->latest('entrada_em')->limit(20)->get(),
        ]);
    }

    public function create(Academia $academia): View
    {
        Gate::authorize('create', Matricula::class);

        return view('academia.matriculas.create', [
            'academia' => $academia,
            'planos' => Plano::query()->where('status', PlanoStatus::Ativo)->orderBy('nome')->get(),
            'filiais' => Filial::query()->where('ativa', true)->orderBy('nome')->get(),
        ]);
    }

    public function store(CriarMatriculaRequest $request, Academia $academia, GerirMatricula $gerir): RedirectResponse
    {
        $gerir->criar($request->user(), $request->safe()->only(['email_aluno', 'telefone', 'plano_id', 'filial_id', 'inicio']));

        return to_route('academia.matriculas.index', $academia)->with('status', 'Matrícula criada.');
    }

    public function contato(Request $request, Academia $academia, Matricula $matricula): RedirectResponse
    {
        Gate::authorize('contato', $matricula);
        $dados = $request->validate([
            'telefone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\s-]{8,20}$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $matricula->update(['telefone' => Whatsapp::normalizar($dados['telefone'] ?? null)]);
        if ($request->has('email')) {
            $matricula->update(['email' => filled($dados['email'] ?? null) ? mb_strtolower($dados['email']) : null]);
        }
        Auditoria::registrar($request->user(), 'matricula.contato_atualizado', $matricula);

        return to_route('academia.matriculas.show', [$academia, $matricula])->with('status', 'Contato atualizado.');
    }

    /** Número da matrícula no leitor facial ou na catraca: é por ele que o equipamento diz quem entrou. */
    public function idExterno(Request $request, Academia $academia, Matricula $matricula): RedirectResponse
    {
        Gate::authorize('contato', $matricula);
        $dados = $request->validate(['id_externo' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('matriculas', 'id_externo')->where('academia_id', $academia->id)->ignore($matricula->id)]]);

        $matricula->update(['id_externo' => filled($dados['id_externo'] ?? null) ? $dados['id_externo'] : null]);
        Auditoria::registrar($request->user(), 'matricula.id_externo_atualizado', $matricula);

        return to_route('academia.matriculas.show', [$academia, $matricula])->with('status', 'Número no leitor atualizado.');
    }

    public function suspender(Request $request, Academia $academia, Matricula $matricula, GerirMatricula $gerir): RedirectResponse
    {
        return $this->mudar($request, $academia, $matricula, $gerir, MatriculaStatus::Suspensa, 'Matrícula suspensa.');
    }

    public function reativar(Request $request, Academia $academia, Matricula $matricula, GerirMatricula $gerir): RedirectResponse
    {
        return $this->mudar($request, $academia, $matricula, $gerir, MatriculaStatus::Ativa, 'Matrícula reativada.');
    }

    public function renovar(Request $request, Academia $academia, Matricula $matricula, GerirCobranca $cobrancas): RedirectResponse
    {
        Gate::authorize('update', $matricula);
        $cobrancas->renovar($request->user(), $matricula);

        return to_route('academia.matriculas.index', $academia)->with('status', 'Matrícula renovada e cobrança gerada.');
    }

    public function cancelar(Request $request, Academia $academia, Matricula $matricula, GerirMatricula $gerir): RedirectResponse
    {
        return $this->mudar($request, $academia, $matricula, $gerir, MatriculaStatus::Cancelada, 'Matrícula cancelada.');
    }

    private function mudar(Request $request, Academia $academia, Matricula $matricula, GerirMatricula $gerir, MatriculaStatus $destino, string $mensagem): RedirectResponse
    {
        Gate::authorize('update', $matricula);
        $gerir->mudarPara($request->user(), $matricula, $destino);

        return to_route('academia.matriculas.index', $academia)->with('status', $mensagem);
    }
}
