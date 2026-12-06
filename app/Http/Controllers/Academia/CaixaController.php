<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Enums\CobrancaStatus;
use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Fechamento do caixa: o que entrou em um dia, por forma de pagamento e por quem registrou. */
class CaixaController extends Controller
{
    private const MESES = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

    public function index(Request $request, Academia $academia): View
    {
        Gate::authorize('caixa', Cobranca::class);

        $dia = $this->dia((string) $request->query('data'));
        $pagamentos = Cobranca::query()->with('matricula')->where('status', CobrancaStatus::Paga)
            ->whereBetween('pago_em', [$dia->copy()->startOfDay(), $dia->copy()->endOfDay()])
            ->orderBy('pago_em')->orderBy('id')->get();

        $porForma = [];
        foreach ($pagamentos->groupBy(fn (Cobranca $c) => $c->forma_pagamento?->rotulo() ?? 'Outro') as $forma => $itens) {
            $porForma[] = ['forma' => (string) $forma, 'quantidade' => $itens->count(), 'valor' => (int) $itens->sum('valor_centavos')];
        }
        usort($porForma, fn (array $a, array $b) => $b['valor'] <=> $a['valor']);

        $ids = $pagamentos->pluck('registrada_por')->filter()->unique()->all();

        return view('academia.caixa.index', [
            'academia' => $academia,
            'dia' => $dia,
            'ehHoje' => $dia->isToday(),
            'anterior' => $dia->copy()->subDay()->toDateString(),
            'proximo' => $dia->isToday() ? null : $dia->copy()->addDay()->toDateString(),
            'pagamentos' => $pagamentos,
            'total' => (int) $pagamentos->sum('valor_centavos'),
            'porForma' => $porForma,
            'operadores' => User::query()->whereIn('id', $ids)->pluck('name', 'id'),
            'calendario' => $this->calendario($dia),
            'noMes' => (int) Cobranca::query()->where('status', CobrancaStatus::Paga)->whereBetween('pago_em', [$dia->copy()->startOfMonth(), $dia->copy()->endOfDay()])->sum('valor_centavos'),
        ]);
    }

    /**
     * Grade do mês do dia escolhido: cada célula diz se tem movimento (quantidade e total pagos),
     * se é futura e se é o dia aberto. Semana começa no domingo.
     *
     * @return array{titulo: string, mesAnterior: string, mesSeguinte: ?string, semanas: list<list<array<string, mixed>|null>>}
     */
    private function calendario(Carbon $dia): array
    {
        $inicio = $dia->copy()->startOfMonth();
        $fim = $dia->copy()->endOfMonth();
        $hoje = now()->startOfDay();

        $porDia = [];
        foreach (Cobranca::query()->where('status', CobrancaStatus::Paga)->whereBetween('pago_em', [$inicio, $fim])->get(['pago_em', 'valor_centavos']) as $c) {
            $chave = $c->pago_em?->format('Y-m-d');
            if ($chave !== null) {
                $porDia[$chave] = ['quantidade' => ($porDia[$chave]['quantidade'] ?? 0) + 1, 'valor' => ($porDia[$chave]['valor'] ?? 0) + $c->valor_centavos];
            }
        }

        $celulas = array_fill(0, $inicio->dayOfWeek, null);
        for ($d = $inicio->copy(); $d->lte($fim); $d->addDay()) {
            $chave = $d->format('Y-m-d');
            $celulas[] = [
                'dia' => $d->day, 'data' => $chave, 'futuro' => $d->gt($hoje), 'hoje' => $d->isSameDay($hoje),
                'aberto' => $d->isSameDay($dia), 'quantidade' => $porDia[$chave]['quantidade'] ?? 0, 'valor' => $porDia[$chave]['valor'] ?? 0,
            ];
        }
        while (count($celulas) % 7 !== 0) {
            $celulas[] = null;
        }

        $seguinte = $inicio->copy()->addMonth();

        return [
            'titulo' => self::MESES[$inicio->month - 1].' de '.$inicio->year,
            'mesAnterior' => $inicio->copy()->subMonth()->toDateString(),
            'mesSeguinte' => $seguinte->gt($hoje) ? null : $seguinte->toDateString(),
            'semanas' => array_chunk($celulas, 7),
        ];
    }

    /** Data da query string; vazia, inválida ou futura vira hoje. */
    private function dia(string $texto): Carbon
    {
        $hoje = now()->startOfDay();
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto) !== 1) {
            return $hoje;
        }
        try {
            $data = Carbon::createFromFormat('!Y-m-d', $texto);
        } catch (\Throwable) {
            return $hoje;
        }

        return $data === null || $data->gt($hoje) || $data->format('Y-m-d') !== $texto ? $hoje : $data;
    }
}
