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
