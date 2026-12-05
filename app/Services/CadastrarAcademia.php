<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AcademiaStatus;
use App\Enums\PapelNaAcademia;
use App\Models\Academia;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Cria a academia e convida o dono por e-mail (D23): ele cria a senha ao aceitar. Uma transação; auditoria no fim. */
final class CadastrarAcademia
{
    /** @param  array<string, mixed>  $dados  nome, email_dono e, opcionais, slug, documento, cor_primaria (já validados) */
    public function executar(User $ator, array $dados): Academia
    {
        return DB::transaction(function () use ($ator, $dados): Academia {
            $academia = Academia::query()->create([
                'nome' => (string) $dados['nome'],
                'slug' => ($dados['slug'] ?? null) ?: Str::slug((string) $dados['nome']),
                'documento' => $dados['documento'] ?? null,
                'cor_primaria' => $dados['cor_primaria'] ?? null,
                'status' => AcademiaStatus::Ativa,
            ]);

            app(GerirEquipe::class)->convidar($ator, $academia, (string) $dados['email_dono'], PapelNaAcademia::Dono);

            Auditoria::registrar($ator, 'academia.criada', $academia, ['dono_email_convidado' => mb_strtolower((string) $dados['email_dono'])]);

            return $academia;
        });
    }
}
