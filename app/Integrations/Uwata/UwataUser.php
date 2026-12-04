<?php

declare(strict_types=1);

namespace App\Integrations\Uwata;

/** Identidade mínima de um usuário do Uwata. A academia guarda só o `id`; o resto é consulta. */
final readonly class UwataUser
{
    /** @param list<string> $roles */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public bool $emailVerified,
        public array $roles,
        public bool $active,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            name: (string) $data['nome'],
            email: (string) $data['email'],
            emailVerified: (bool) $data['email_verificado'],
            roles: array_values(array_map(strval(...), (array) $data['papeis'])),
            active: (bool) $data['ativo'],
        );
    }

    public function isTrainer(): bool
    {
        return in_array('trainer', $this->roles, true);
    }

    public function isStudent(): bool
    {
        return in_array('student', $this->roles, true);
    }
}
