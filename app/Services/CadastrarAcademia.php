<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AcademiaStatus;
use App\Enums\PapelNaAcademia;
use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataUnavailable;
use App\Models\Academia;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Cria a academia e liga o dono, que precisa ter conta no Uwata (D3). Uma transação; auditoria no fim. */
final class CadastrarAcademia
{
    /** @param  array<string, mixed>  $dados  nome, email_dono e, opcionais, slug, documento, cor_primaria (já validados) */
    public function executar(User $ator, array $dados): Academia
    {
        try {
            $dono = app(UwataClient::class)->userByEmail((string) $dados['email_dono']);
        } catch (UwataUnavailable) {
            throw ValidationException::withMessages(['email_dono' => 'Não foi possível consultar o Uwata agora. Tente de novo em instantes.']);
        }

        if ($dono === null || ! $dono->active) {
            throw ValidationException::withMessages(['email_dono' => 'Esse e-mail não tem conta ativa no Uwata.']);
        }

        return DB::transaction(function () use ($ator, $dados, $dono): Academia {
            $academia = Academia::query()->create([
                'nome' => (string) $dados['nome'],
                'slug' => ($dados['slug'] ?? null) ?: Str::slug((string) $dados['nome']),
                'documento' => $dados['documento'] ?? null,
                'cor_primaria' => $dados['cor_primaria'] ?? null,
                'status' => AcademiaStatus::Ativa,
            ]);

            $usuario = User::query()->firstOrCreate(
                ['uwata_user_id' => $dono->id],
                ['name' => $dono->name, 'email' => $dono->email],
            );
            $academia->usuarios()->attach($usuario->id, ['papel' => PapelNaAcademia::Dono->value]);

            Auditoria::registrar($ator, 'academia.criada', $academia, ['dono_user_id' => $usuario->id]);

            return $academia;
        });
    }
}
