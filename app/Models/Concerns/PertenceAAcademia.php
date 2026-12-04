<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Academia;
use App\Support\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Escopa o model pela academia do pedido e preenche `academia_id` ao criar. Sem academia, não devolve nada. */
trait PertenceAAcademia
{
    public static function bootPertenceAAcademia(): void
    {
        static::addGlobalScope('academia', function (Builder $query): void {
            $tenant = app(Tenant::class);
            if ($tenant->semEscopo()) {
                return;
            }

            $id = $tenant->id();
            $id === null
                ? $query->whereRaw('1 = 0')
                : $query->where($query->getModel()->getTable().'.academia_id', $id);
        });

        static::saving(function ($model): void {
            if ($model->academia_id === null) {
                $model->academia_id = app(Tenant::class)->id();
            }
        });
    }

    /** @return BelongsTo<Academia, $this> */
    public function academia(): BelongsTo
    {
        return $this->belongsTo(Academia::class);
    }
}
