<?php

declare(strict_types=1);

namespace App\Integrations\Uwata;

/** Identidade devolvida pelo `userinfo` do Uwata com o escopo `identity`. */
final readonly class OAuthIdentity
{
    /** @param list<string> $roles */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public bool $emailVerified,
        public array $roles,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        foreach (['id', 'nome', 'email'] as $key) {
            if (! isset($data[$key])) {
                throw new UwataUnavailable('Resposta de identidade do Uwata incompleta.');
            }
        }

        return new self(
            id: (int) $data['id'],
            name: (string) $data['nome'],
            email: (string) $data['email'],
            emailVerified: (bool) ($data['email_verificado'] ?? false),
            roles: array_values(array_map(strval(...), (array) ($data['papeis'] ?? []))),
        );
    }
}
