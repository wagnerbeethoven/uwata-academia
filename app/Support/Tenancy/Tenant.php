<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

/**
 * Academia do pedido atual. Sem academia definida, as consultas escopadas não devolvem nada (falha fechada).
 * O painel interno (super-admin) sai do escopo de forma explícita, com `semEscopo()`.
 */
final class Tenant
{
    private ?int $academiaId = null;

    private bool $semEscopo = false;

    public function definir(int $academiaId): void
    {
        $this->academiaId = $academiaId;
        $this->semEscopo = false;
    }

    public function limpar(): void
    {
        $this->academiaId = null;
        $this->semEscopo = false;
    }

    public function id(): ?int
    {
        return $this->academiaId;
    }

    public function semEscopo(): bool
    {
        return $this->semEscopo;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function executarSemEscopo(callable $callback): mixed
    {
        $anterior = $this->semEscopo;
        $this->semEscopo = true;

        try {
            return $callback();
        } finally {
            $this->semEscopo = $anterior;
        }
    }
}
