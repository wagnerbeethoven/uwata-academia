<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContratoStatus;
use App\Enums\FormaDeAceite;
use App\Models\Concerns\PertenceAAcademia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $academia_id
 * @property int $matricula_id
 * @property int $versao_modelo
 * @property string $titulo
 * @property string $corpo
 * @property string $hash
 * @property ContratoStatus $status
 * @property Carbon|null $assinado_em
 * @property Carbon|null $enviado_em
 * @property FormaDeAceite|null $forma_aceite
 */
#[Fillable(['academia_id', 'matricula_id', 'modelo_id', 'versao_modelo', 'titulo', 'corpo', 'hash', 'status', 'assinado_em', 'forma_aceite', 'registrado_por', 'enviado_em'])]
class Contrato extends Model
{
    use PertenceAAcademia;

    protected function casts(): array
    {
        return ['status' => ContratoStatus::class, 'forma_aceite' => FormaDeAceite::class, 'assinado_em' => 'datetime', 'enviado_em' => 'datetime', 'versao_modelo' => 'integer'];
    }

    /** O que entra no hash: título e texto, nessa ordem. Mudar isto invalida todo contrato já gravado. */
    public static function hashDe(string $titulo, string $corpo): string
    {
        return hash('sha256', $titulo."\n\n".$corpo);
    }

    /** O texto gravado ainda bate com o hash gravado? Falso quer dizer que alguém mexeu direto no banco. */
    public function integro(): bool
    {
        return hash_equals($this->hash, self::hashDe($this->titulo, $this->corpo));
    }

    /** Código curto para conferir o documento impresso: 12 primeiros caracteres do hash, em grupos de 4. */
    public function codigo(): string
    {
        return strtoupper(implode('-', str_split(substr($this->hash, 0, 12), 4)));
    }

    /** @return BelongsTo<Matricula, $this> */
    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }
}
