<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatriculaStatus;
use App\Enums\PlanoStatus;
use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataUnavailable;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Support\Whatsapp;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Regras da matrícula: criação a partir de um aluno do Uwata e mudanças de situação permitidas. */
final class GerirMatricula
{
    /** @param  array<string, mixed>  $dados  email_aluno, plano_id, filial_id e inicio (já validados) */
    public function criar(User $ator, array $dados): Matricula
    {
        $plano = Plano::query()->findOrFail((int) $dados['plano_id']);
        $filial = Filial::query()->findOrFail((int) $dados['filial_id']);

        if ($plano->status !== PlanoStatus::Ativo) {
            throw ValidationException::withMessages(['plano_id' => 'Esse plano está arquivado.']);
        }
        if (! $filial->ativa) {
            throw ValidationException::withMessages(['filial_id' => 'Essa filial está desativada.']);
        }

        try {
            $aluno = app(UwataClient::class)->userByEmail((string) $dados['email_aluno']);
        } catch (UwataUnavailable) {
            throw ValidationException::withMessages(['email_aluno' => 'Não foi possível consultar o Uwata agora. Tente de novo em instantes.']);
        }

        if ($aluno === null || ! $aluno->active || ! $aluno->isStudent()) {
            throw ValidationException::withMessages(['email_aluno' => 'Esse e-mail não é de um aluno com conta ativa no Uwata.']);
        }

        app(LimiteDeAlunos::class)->verificar($aluno->id, 'email_aluno');

        $inicio = Carbon::parse((string) $dados['inicio'])->startOfDay();

        try {
            return DB::transaction(function () use ($ator, $plano, $filial, $aluno, $inicio, $dados): Matricula {
                $matricula = Matricula::query()->create([
                    'filial_id' => $filial->id,
                    'plano_id' => $plano->id,
                    'uwata_user_id' => $aluno->id,
                    'aluno_nome' => $aluno->name,
                    'telefone' => Whatsapp::normalizar($dados['telefone'] ?? null),
                    'email' => $aluno->email,
                    'status' => MatriculaStatus::Ativa,
                    'inicio' => $inicio->toDateString(),
                    'fim' => $inicio->copy()->addMonthsNoOverflow($plano->ciclo->meses())->toDateString(),
                    'preco_centavos' => $plano->preco_centavos,
                ]);
                Auditoria::registrar($ator, 'matricula.criada', $matricula, ['plano_id' => $plano->id, 'uwata_user_id' => $aluno->id]);
                app(GerirCobranca::class)->gerarPrimeira($ator, $matricula);
                app(GerirContrato::class)->gerar($ator, $matricula);

                return $matricula;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email_aluno' => 'Esse aluno já tem uma matrícula em andamento nesse plano.']);
        }
    }

    public function mudarPara(User $ator, Matricula $matricula, MatriculaStatus $destino): Matricula
    {
        if (! $matricula->status->podeIrPara($destino)) {
            throw ValidationException::withMessages(['status' => "Uma matrícula {$matricula->status->rotulo()} não pode ficar {$destino->rotulo()}."]);
        }

        if ($destino === MatriculaStatus::Ativa) {
            app(LimiteDeAlunos::class)->verificar($matricula->uwata_user_id, 'status');
        }

        $anterior = $matricula->status;
        $matricula->status = $destino;
        $matricula->suspensa_em = $destino === MatriculaStatus::Suspensa ? now() : null;
        $matricula->save();
        Auditoria::registrar($ator, 'matricula.'.$destino->value, $matricula, ['de' => $anterior->value]);
        if ($destino === MatriculaStatus::Cancelada) {
            app(GerirCobranca::class)->cancelarPendentesDaMatricula($ator, $matricula);
        }

        return $matricula;
    }
}
