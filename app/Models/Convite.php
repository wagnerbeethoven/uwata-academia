<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PapelNaAcademia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Convite de e-mail para entrar na equipe de uma academia (D23). Não é escopado: o aceite acontece sem sessão, pelo token.
 *
 * @property PapelNaAcademia $papel
 * @property Carbon $expira_em
 * @property Carbon|null $aceito_em
 */
#[Fillable(['academia_id', 'email', 'papel', 'token_hash', 'convidado_por', 'expira_em', 'aceito_em'])]
class Convite extends Model
{
    protected function casts(): array
    {
        return ['papel' => PapelNaAcademia::class, 'expira_em' => 'datetime', 'aceito_em' => 'datetime'];
    }

    /** @return BelongsTo<Academia, $this> */
    public function academia(): BelongsTo
    {
        return $this->belongsTo(Academia::class);
    }

    public static function hashDe(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @param  Builder<Convite>  $consulta */
    public function scopePendentes(Builder $consulta): void
    {
        $consulta->whereNull('aceito_em')->where('expira_em', '>', now());
    }

    public function estaPendente(): bool
    {
        return $this->aceito_em === null && $this->expira_em->isFuture();
    }
}
