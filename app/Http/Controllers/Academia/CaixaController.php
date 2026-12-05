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
    public function index(Request $request, Academia $academia): View
    {
        Gate::authorize('viewAny', Cobranca::class);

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
            'noMes' => (int) Cobranca::query()->where('status', CobrancaStatus::Paga)->whereBetween('pago_em', [$dia->copy()->startOfMonth(), $dia->copy()->endOfDay()])->sum('valor_centavos'),
        ]);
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
