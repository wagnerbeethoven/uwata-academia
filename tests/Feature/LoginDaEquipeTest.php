<?php

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    RateLimiter::clear('admin-login:equipe@exemplo.com|127.0.0.1');
    $this->segredo = Totp::novoSegredo();
    $this->equipe = User::factory()->create([
        'email' => 'equipe@exemplo.com',
        'is_super_admin' => true,
        'password' => 'uma-senha-bem-longa-123',
        'two_factor_secret' => $this->segredo,
    ]);
});

function entrarComoEquipe($test, array $troca = []): TestResponse
{
    return $test->post(route('admin.entrar.store'), array_merge([
        'email' => 'equipe@exemplo.com',
        'password' => 'uma-senha-bem-longa-123',
        'codigo' => Totp::codigo($test->segredo),
    ], $troca));
}

it('shows the team login page to guests', function () {
    $this->get(route('admin.entrar'))->assertOk()->assertSee('Entrada da equipe')->assertSee('Código do autenticador');
});

it('links the team login from the main login and back', function () {
    $this->get(route('login'))->assertSee(route('admin.entrar'), false);
    $this->get(route('admin.entrar'))->assertSee(route('login'), false);
});

it('lets the team in with password and code, and opens the admin panel', function () {
    entrarComoEquipe($this)->assertRedirect(route('admin.academias.index'));

    $this->assertAuthenticatedAs($this->equipe);
    $this->get(route('admin.academias.index'))->assertOk();
});

it('refuses a wrong password, a wrong code and an unknown e-mail with the same message', function () {
    foreach ([['password' => 'errada-errada-errada'], ['codigo' => '000000'], ['email' => 'ninguem@exemplo.com']] as $troca) {
        entrarComoEquipe($this, $troca)->assertSessionHasErrors(['email' => 'Dados de acesso inválidos.']);
        $this->assertGuest();
    }
});

it('refuses someone who is not on the team even with the right password', function () {
    $this->equipe->forceFill(['is_super_admin' => false])->save();

    entrarComoEquipe($this)->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('refuses an account without a second factor', function () {
    $this->equipe->forceFill(['two_factor_secret' => null])->save();

    entrarComoEquipe($this, ['codigo' => '123456'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('does not accept the same code twice', function () {
    $codigo = Totp::codigo($this->segredo);

    entrarComoEquipe($this, ['codigo' => $codigo])->assertRedirect(route('admin.academias.index'));
    auth()->logout();
    $this->flushSession();

    entrarComoEquipe($this, ['codigo' => $codigo])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('locks the attempts after five failures, even with the right data', function () {
    foreach (range(1, 5) as $i) {
        entrarComoEquipe($this, ['password' => 'errada-errada-errada']);
    }

    entrarComoEquipe($this)->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('keeps the secret encrypted at rest and out of the serialized user', function () {
    $bruto = DB::table('users')->where('id', $this->equipe->id)->value('two_factor_secret');

    expect($bruto)->not->toBe($this->segredo)
        ->and($this->equipe->fresh()->two_factor_secret)->toBe($this->segredo)
        ->and($this->equipe->toArray())->not->toHaveKey('two_factor_secret')
        ->and($this->equipe->toArray())->not->toHaveKey('password');
});

it('sets the password and the second factor with the command, only for the team', function () {
    $outro = User::factory()->semSegundoFator()->create(['email' => 'aluno@exemplo.com', 'is_super_admin' => false]);

    $this->artisan('equipe:acesso', ['email' => 'aluno@exemplo.com'])->assertFailed();
    expect($outro->fresh()->two_factor_secret)->toBeNull();

    $this->artisan('equipe:acesso', ['email' => 'equipe@exemplo.com'])
        ->expectsQuestion('Senha (mínimo 14 caracteres)', 'outra-senha-bem-longa-9')
        ->expectsQuestion('Repita a senha', 'outra-senha-bem-longa-9')
        ->assertSuccessful();

    $novo = $this->equipe->fresh();
    expect(Hash::check('outra-senha-bem-longa-9', $novo->password))->toBeTrue()
        ->and($novo->two_factor_secret)->not->toBe($this->segredo);
});

it('rejects a short password in the command', function () {
    $this->artisan('equipe:acesso', ['email' => 'equipe@exemplo.com'])
        ->expectsQuestion('Senha (mínimo 14 caracteres)', 'curta')
        ->assertFailed();

    expect(Hash::check('uma-senha-bem-longa-123', $this->equipe->fresh()->password))->toBeTrue();
});

it('keeps regular users out of the team login result', function () {
    $this->get(route('admin.academias.index'))->assertRedirect(route('login'));
});
