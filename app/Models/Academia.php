<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AcademiaStatus;
use Database\Factories\AcademiaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tenant. Não é escopada: quem administra academias é o painel interno.
 *
 * @property AcademiaStatus $status
 */
#[Fillable(['nome', 'slug', 'documento', 'status', 'logo', 'cor_primaria', 'gateway_carteira_id', 'avisos_por_email'])]
class Academia extends Model
{
    /** @use HasFactory<AcademiaFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['status' => AcademiaStatus::class, 'avisos_por_email' => 'boolean', 'catraca_token_gerado_em' => 'datetime'];
    }

    public function estaAtiva(): bool
    {
        return $this->status === AcademiaStatus::Ativa;
    }

    /** @return BelongsToMany<User, $this> */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'academia_usuarios')->withPivot('papel')->withTimestamps();
    }

    /** @return HasMany<Filial, $this> */
    public function filiais(): HasMany
    {
        return $this->hasMany(Filial::class);
    }
}
