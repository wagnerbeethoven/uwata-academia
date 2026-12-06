<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\CobrancaStatus;
use App\Enums\MatriculaStatus;
use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Services\Financeiro;
use App\Services\Indicadores;
use App\Services\Retencao;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RelatorioController extends Controller
{
    public function index(Academia $academia, Retencao $retencao, Financeiro $financeiro, Indicadores $indicadores): View
    {
        Gate::authorize('gerir', $academia);

        $inicio = now()->startOfMonth()->subMonths(5);
        $pagas = Cobranca::query()->where('status', CobrancaStatus::Paga)->where('pago_em', '>=', $inicio)->get(['pago_em', 'valor_centavos']);
        $receita = [];
        for ($i = 0; $i < 6; $i++) {
            $mes = $inicio->copy()->addMonths($i);
            $receita[$mes->format('m/Y')] = (int) $pagas->filter(fn (Cobranca $c) => $c->pago_em !== null && $c->pago_em->format('Y-m') === $mes->format('Y-m'))->sum('valor_centavos');
        }

        $desde = now()->subDays(30)->startOfDay();
        $porFilial = Presenca::query()->where('entrada_em', '>=', $desde)->selectRaw('filial_id, count(*) as total')->groupBy('filial_id')->pluck('total', 'filial_id');

        return view('academia.relatorios.index', [
            'academia' => $academia,
            'receita' => $receita,
            'resumo' => $financeiro->resumo(),
            'base' => $indicadores->da(),
            'fluxo' => $financeiro->fluxoMensal(),
            'porForma' => $financeiro->recebidoPorForma(),
            'previsao' => $retencao->previsaoDeCaixa(),
            'pendente' => (int) Cobranca::query()->where('status', CobrancaStatus::Pendente)->sum('valor_centavos'),
            'emAtraso' => (int) Cobranca::query()->emAtraso()->sum('valor_centavos'),
            'porStatus' => Matricula::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'statusRotulos' => collect(MatriculaStatus::cases())->mapWithKeys(fn (MatriculaStatus $s) => [$s->value => $s->rotulo()]),
            'porPlano' => Matricula::query()->where('status', MatriculaStatus::Ativa)->selectRaw('plano_id, count(*) as total')->groupBy('plano_id')->pluck('total', 'plano_id'),
            'planos' => Plano::withTrashed()->pluck('nome', 'id'),
            'porFilial' => $porFilial,
            'filiais' => Filial::withTrashed()->pluck('nome', 'id'),
        ]);
    }
}
