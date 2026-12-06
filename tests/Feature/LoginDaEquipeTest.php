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
    RateLimiter::clear('login:equipe@exemplo.com|127.0.0.1');
    RateLimiter::clear('login-codigo:1|127.0.0.1');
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
    return $test->post(route('login.store'), array_merge([
        'email' => 'equipe@exemplo.com',
        'password' => 'uma-senha-bem-longa-123',
    ], $troca));
}

it('shows one login screen with the Uwata button and no separate team link', function () {
    config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.oauth.client_id' => 'c', 'services.uwata.oauth.client_secret' => 's']);
    $this->get(route('login'))->assertOk()->assertSee(route('login.uwata'), false)->assertDontSee('Sou da equipe do Uwata');
});

it('redirects the old team address to the single login', function () {
    $this->get('/admin/entrar')->assertRedirect('/entrar');
});

it('lets the team in with password and then the code, and opens the admin panel', function () {
    entrarComoEquipe($this)->assertRedirect(route('login.codigo'));
    $this->assertGuest();

    $this->post(route('login.codigo.store'), ['codigo' => Totp::codigo($this->segredo)])->assertRedirect(route('admin.academias.index'));

    $this->assertAuthenticatedAs($this->equipe);
    $this->get(route('admin.academias.index'))->assertOk();
});

it('refuses a wrong password and an unknown e-mail with the same message', function () {
    foreach ([['password' => 'errada-errada-errada'], ['email' => 'ninguem@exemplo.com']] as $troca) {
        entrarComoEquipe($this, $troca)->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        $this->assertGuest();
    }
});

it('refuses a wrong code', function () {
    entrarComoEquipe($this);

    $this->post(route('login.codigo.store'), ['codigo' => '000000'])->assertSessionHasErrors('codigo');
    $this->assertGuest();
});

it('refuses a team account without a second factor, even with the right password', function () {
    $this->equipe->forceFill(['two_factor_secret' => null])->save();

    entrarComoEquipe($this)->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('does not accept the same code twice', function () {
    $codigo = Totp::codigo($this->segredo);

    entrarComoEquipe($this);
    $this->post(route('login.codigo.store'), ['codigo' => $codigo])->assertRedirect(route('admin.academias.index'));
    auth()->logout();
    $this->flushSession();

    entrarComoEquipe($this);
    $this->post(route('login.codigo.store'), ['codigo' => $codigo])->assertSessionHasErrors('codigo');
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

it('shows the current code on the code screen only in local debug', function () {
    entrarComoEquipe($this);
    app()->detectEnvironment(fn () => 'local');
    config(['app.debug' => true]);
    $this->get(route('login.codigo'))->assertOk()->assertSee('Ambiente local')->assertSee(Totp::codigo($this->segredo));
    config(['app.debug' => false]);
    $this->get(route('login.codigo'))->assertOk()->assertDontSee('Ambiente local');

    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => true]);
    $this->get(route('login.codigo'))->assertOk()->assertDontSee('Ambiente local');
});

it('shows a QR code to activate the authenticator', function () {
    $dono = User::factory()->semSegundoFator()->create();

    $this->actingAs($dono)->get(route('conta.seguranca'))->assertOk()->assertSee('<svg', false)->assertSee('Escaneie o QR code');
});
