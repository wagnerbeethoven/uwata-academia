<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.token' => 't']);
});

it('promotes an Uwata account to staff', function () {
    Http::fake(['uwata.test/*' => Http::response(['usuario' => ['id' => 5, 'nome' => 'Ana', 'email' => 'ana@uwata.test', 'email_verificado' => true, 'papeis' => [], 'ativo' => true]])]);

    $this->artisan('equipe:adicionar', ['email' => 'ana@uwata.test'])->assertSuccessful();

    expect(User::query()->where('uwata_user_id', 5)->firstOrFail()->is_super_admin)->toBeTrue();
});

it('refuses an e-mail that has no active account in the Uwata', function () {
    Http::fake(['uwata.test/*' => Http::response([], 404)]);

    $this->artisan('equipe:adicionar', ['email' => 'x@uwata.test'])->assertFailed();

    expect(User::query()->count())->toBe(0);
});

it('creates a local staff account without asking the Uwata, and promotes an existing one', function () {
    Http::fake();

    $this->artisan('equipe:adicionar', ['email' => 'Dona@Exemplo.com', '--nome' => 'Dona Forma'])->assertSuccessful();
    $this->artisan('equipe:adicionar', ['email' => 'dona@exemplo.com', '--nome' => 'Outro Nome'])->assertSuccessful();

    $usuario = User::query()->firstOrFail();
    expect(User::query()->count())->toBe(1)
        ->and($usuario->email)->toBe('dona@exemplo.com')->and($usuario->name)->toBe('Dona Forma')
        ->and($usuario->is_super_admin)->toBeTrue()->and($usuario->uwata_user_id)->toBeNull();
    Http::assertNothingSent();
});

it('generates a strong password and the authenticator key without any prompt', function () {
    $this->artisan('equipe:adicionar', ['email' => 'dona@exemplo.com', '--nome' => 'Dona Forma'])->assertSuccessful();
    $this->artisan('equipe:acesso', ['email' => 'dona@exemplo.com', '--gerar' => true])->expectsOutputToContain('Senha provisória: ')->assertSuccessful();

    $usuario = User::query()->firstOrFail();
    expect($usuario->password)->not->toBeNull()->and($usuario->two_factor_secret)->not->toBeNull();
});
