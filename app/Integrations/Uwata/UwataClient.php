<?php

declare(strict_types=1);

namespace App\Integrations\Uwata;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cliente da API de integração do Uwata (`/api/integracoes`, ver `uwata/docs/desenvolvimento/api-integracoes.md`).
 * O Uwata é dono da identidade; aqui só se consulta. Ausente (404) vira `null`; qualquer outra falha vira
 * {@see UwataUnavailable}. O token só vai no cabeçalho e nunca entra em mensagem de erro nem em log.
 */
final class UwataClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $token,
        private readonly int $timeoutSeconds = 5,
    ) {}

    public static function fromConfig(): self
    {
        $url = config('services.uwata.url');
        $token = config('services.uwata.token');

        if (! is_string($url) || $url === '' || ! is_string($token) || $token === '') {
            throw new UwataUnavailable('Integração com o Uwata não configurada (UWATA_API_URL e UWATA_API_TOKEN).');
        }

        return new self($url, $token, (int) config('services.uwata.timeout', 5));
    }

    public function userById(int $id): ?UwataUser
    {
        $response = $this->get("usuarios/{$id}");

        return $response === null ? null : UwataUser::fromArray((array) $response->json('usuario'));
    }

    public function userByEmail(string $email): ?UwataUser
    {
        $response = $this->get('usuarios', ['email' => $email]);

        return $response === null ? null : UwataUser::fromArray((array) $response->json('usuario'));
    }

    /**
     * Alunos com vínculo ativo de um professor, uma página por vez.
     *
     * @return array{alunos: list<array{user: UwataUser, since: string|null, managed: bool}>, page: int, lastPage: int, total: int}|null
     */
    public function studentsOf(int $trainerId, int $page = 1, int $limit = 50): ?array
    {
        $response = $this->get("professores/{$trainerId}/alunos", ['page' => $page, 'limite' => $limit]);
        if ($response === null) {
            return null;
        }

        $students = [];
        foreach ((array) $response->json('alunos') as $row) {
            $students[] = [
                'user' => UwataUser::fromArray((array) $row['usuario']),
                'since' => isset($row['vinculo_desde']) ? (string) $row['vinculo_desde'] : null,
                'managed' => (bool) ($row['gerenciado'] ?? false),
            ];
        }

        return [
            'alunos' => $students,
            'page' => (int) $response->json('pagina'),
            'lastPage' => (int) $response->json('ultima_pagina'),
            'total' => (int) $response->json('total'),
        ];
    }

    /** Professor com vínculo ativo do aluno; `null` se não houver. */
    public function trainerOf(int $studentId): ?UwataUser
    {
        $response = $this->get("alunos/{$studentId}/professor");

        return $response === null ? null : UwataUser::fromArray((array) $response->json('professor'));
    }

    /** @param array<string, scalar> $query */
    private function get(string $path, array $query = []): ?Response
    {
        try {
            $response = $this->request()->get($path, $query);
        } catch (ConnectionException) {
            throw new UwataUnavailable('Uwata fora do ar ou lento demais.');
        }

        if ($response->status() === 404) {
            return null;
        }

        if ($response->failed()) {
            throw new UwataUnavailable("Uwata respondeu {$response->status()} em {$path}.");
        }

        return $response;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->baseUrl, '/').'/api/integracoes/')
            ->withToken($this->token)
            ->acceptJson()
            ->timeout($this->timeoutSeconds)
            // Repete só falha de conexão e 5xx; 4xx (token errado, 404) não adianta repetir.
            ->retry(2, 200, fn ($exception) => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()), throw: false);
    }
}
