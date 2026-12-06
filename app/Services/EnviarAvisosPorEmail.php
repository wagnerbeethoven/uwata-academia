<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AcademiaStatus;
use App\Enums\CobrancaStatus;
use App\Enums\MatriculaStatus;
use App\Enums\TipoDeAviso;
use App\Mail\AvisoDeCobranca;
use App\Models\Academia;
use App\Models\AvisoEnviado;
use App\Models\Cobranca;
use App\Support\Tenancy\Tenant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Mail;

/**
 * Avisos de mensalidade por e-mail: um lembrete 3 dias antes do vencimento e dois avisos depois (1 e 7 dias).
 * Só para academia que ligou a opção e só para matrícula ativa com e-mail. Cada aviso sai uma vez por cobrança.
 */
final class EnviarAvisosPorEmail
{
    /** @return int quantos e-mails saíram */
    public function executar(): int
    {
        $tenant = app(Tenant::class);
        $academias = $tenant->executarSemEscopo(fn () => Academia::query()->where('status', AcademiaStatus::Ativa)->where('avisos_por_email', true)->get());
        $enviados = 0;

        foreach ($academias as $academia) {
            $tenant->definir($academia->id);

            try {
                foreach (TipoDeAviso::cases() as $tipo) {
                    $enviados += $this->daAcademia($academia, $tipo);
                }
            } finally {
                $tenant->limpar();
            }
        }

        return $enviados;
    }

    private function daAcademia(Academia $academia, TipoDeAviso $tipo): int
    {
        $dia = now()->startOfDay()->subDays($tipo->diasDoVencimento())->toDateString();
        $enviados = 0;

        $cobrancas = Cobranca::query()->with('matricula')
            ->where('status', CobrancaStatus::Pendente)->whereDate('vencimento', $dia)
            ->whereHas('matricula', fn ($q) => $q->where('status', MatriculaStatus::Ativa)->whereNotNull('email'))
            ->get();

        foreach ($cobrancas as $cobranca) {
            $email = (string) $cobranca->matricula->email;
            if ($email === '') {
                continue;
            }

            try {
                AvisoEnviado::query()->create(['academia_id' => $academia->id, 'cobranca_id' => $cobranca->id, 'tipo' => $tipo->value, 'enviado_em' => now()]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }

            Mail::to($email)->send(new AvisoDeCobranca($cobranca, $tipo, $academia->nome));
            $enviados++;
        }

        return $enviados;
    }
}
