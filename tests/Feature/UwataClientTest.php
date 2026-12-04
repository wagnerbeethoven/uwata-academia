<?php

use App\Integrations\Uwata\UwataClient;
use App\Integrations\Uwata\UwataUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function uwataPayload(array $overrides = []): array
{
    return array_merge(['id' => 12, 'nome' => 'Ana Lima', 'email' => 'ana@example.com', 'email_verificado' => true, 'papeis' => ['student'], 'ativo' => true], $overrides);
}

function uwataClient(): UwataClient
{
    return new UwataClient('https://uwata.test', 'uw_segredo');
}

it('fetches a user by id and sends the bearer token', function () {
    Http::fake(['uwata.test/api/integracoes/usuarios/12' => Http::response(['usuario' => uwataPayload()])]);

    $user = uwataClient()->userById(12);

    expect($user->id)->toBe(12)->and($user->name)->toBe('Ana Lima')->and($user->isStudent())->toBeTrue()->and($user->isTrainer())->toBeFalse();
    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer uw_segredo') && $request->method() === 'GET');
});

it('looks a user up by email', function () {
    Http::fake(['uwata.test/api/integracoes/usuarios?email=ana%40example.com' => Http::response(['usuario' => uwataPayload()])]);

    expect(uwataClient()->userByEmail('ana@example.com')->id)->toBe(12);
});

it('returns null when the Uwata says 404', function () {
    Http::fake(['*' => Http::response(['message' => 'x'], 404)]);

    expect(uwataClient()->userById(1))->toBeNull()
        ->and(uwataClient()->trainerOf(1))->toBeNull()
        ->and(uwataClient()->studentsOf(1))->toBeNull();
});

it('lists the active students of a trainer', function () {
    Http::fake(['uwata.test/api/integracoes/professores/7/alunos*' => Http::response([
        'alunos' => [['vinculo_desde' => '2026-10-01T09:00:00-03:00', 'gerenciado' => true, 'usuario' => uwataPayload()]],
        'pagina' => 1, 'ultima_pagina' => 1, 'total' => 1,
    ])]);

    $page = uwataClient()->studentsOf(7);

    expect($page['total'])->toBe(1)->and($page['alunos'][0]['user']->id)->toBe(12)->and($page['alunos'][0]['managed'])->toBeTrue();
});

it('shows the trainer of a student', function () {
    Http::fake(['uwata.test/api/integracoes/alunos/12/professor' => Http::response(['professor' => uwataPayload(['id' => 7, 'papeis' => ['trainer']])])]);

    expect(uwataClient()->trainerOf(12)->isTrainer())->toBeTrue();
});

it('fails loudly on a rejected token without leaking it', function () {
    Http::fake(['*' => Http::response(['message' => 'Token inválido'], 401)]);

    try {
        uwataClient()->userById(1);
        $this->fail('Esperava UwataUnavailable.');
    } catch (UwataUnavailable $e) {
        expect($e->getMessage())->toContain('401')->not->toContain('uw_segredo');
    }
});

it('retries a server error and then recovers', function () {
    Http::fake(['*' => Http::sequence()->push('', 503)->push(['usuario' => uwataPayload()])]);

    expect(uwataClient()->userById(12)->id)->toBe(12);
});

it('turns a connection failure into UwataUnavailable', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    expect(fn () => uwataClient()->userById(1))->toThrow(UwataUnavailable::class);
});

it('refuses to build from missing config', function () {
    config(['services.uwata.url' => null, 'services.uwata.token' => null]);

    expect(fn () => UwataClient::fromConfig())->toThrow(UwataUnavailable::class);
});
