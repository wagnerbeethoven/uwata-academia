<?php

use App\Mail\RedefinirSenha;
use App\Models\Academia;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    RateLimiter::clear('login:pessoa@exemplo.com|127.0.0.1');
});

/** @return array{0: Academia, 1: User} */
function pessoaDaAcademia(string $papel = 'recepcao', bool $segundoFator = false): array
{
    $academia = Academia::factory()->create();
    $fabrica = $segundoFator ? User::factory() : User::factory()->semSegundoFator();
    $pessoa = $fabrica->create(['email' => 'pessoa@exemplo.com', 'password' => 'senha-bem-longa-1']);
    $academia->usuarios()->attach($pessoa->id, ['papel' => $papel]);

    return [$academia, $pessoa];
}

function entrarComSenha($teste, string $senha = 'senha-bem-longa-1')
{
    return $teste->post(route('login.store'), ['email' => 'pessoa@exemplo.com', 'password' => $senha]);
}

it('shows the Uwata button only when the OAuth client is configured, and always the password form', function () {
    $this->get(route('login'))->assertOk()->assertSee('Esqueci a senha')->assertDontSee('Entrar com Uwata');

    config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.oauth.client_id' => 'c', 'services.uwata.oauth.client_secret' => 's']);
    $this->get(route('login'))->assertOk()->assertSee('Entrar com Uwata')->assertSee('Esqueci a senha');
});

it('logs a receptionist in with the local password and lands on the attendance screen', function () {
    [$academia, $pessoa] = pessoaDaAcademia();

    entrarComSenha($this)->assertRedirect(route('academia.painel.index', $academia));
    $this->assertAuthenticatedAs($pessoa);
    $this->get(route('academia.painel.index', $academia))->assertRedirect(route('academia.presencas.index', $academia));
});

it('gives the same answer for a wrong password and an unknown e-mail', function () {
    pessoaDaAcademia();

    $errada = entrarComSenha($this, 'senha-errada-123');
    $this->post(route('login.store'), ['email' => 'ninguem@exemplo.com', 'password' => 'senha-errada-123'])
        ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    $errada->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    $this->assertGuest();
});

it('locks after five wrong passwords', function () {
    pessoaDaAcademia();

    foreach (range(1, 5) as $i) {
        entrarComSenha($this, 'senha-errada-123');
    }
    entrarComSenha($this)->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('refuses an account without password or without any academia', function () {
    User::factory()->semSegundoFator()->create(['email' => 'pessoa@exemplo.com', 'password' => null]);
    entrarComSenha($this)->assertSessionHasErrors('email');

    User::query()->firstOrFail()->update(['password' => 'senha-bem-longa-1']);
    entrarComSenha($this)->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('asks for the authenticator code after the password, and only then logs in', function () {
    [$academia, $pessoa] = pessoaDaAcademia('dono', true);

    entrarComSenha($this)->assertRedirect(route('login.codigo'));
    $this->assertGuest();
    $this->get(route('login.codigo'))->assertOk();

    $this->post(route('login.codigo.store'), ['codigo' => '000000'])->assertSessionHasErrors('codigo');
    $this->assertGuest();

    $this->post(route('login.codigo.store'), ['codigo' => Totp::codigo((string) $pessoa->two_factor_secret)])->assertRedirect(route('academia.painel.index', $academia));
    $this->assertAuthenticatedAs($pessoa);
});

it('does not accept the same code twice', function () {
    [, $pessoa] = pessoaDaAcademia('dono', true);
    $codigo = Totp::codigo((string) $pessoa->two_factor_secret);

    entrarComSenha($this);
    $this->post(route('login.codigo.store'), ['codigo' => $codigo])->assertRedirect();
    auth()->logout();

    entrarComSenha($this);
    $this->post(route('login.codigo.store'), ['codigo' => $codigo])->assertSessionHasErrors('codigo');
    $this->assertGuest();
});

it('sends the code screen back to the login when the password step was skipped', function () {
    $this->get(route('login.codigo'))->assertRedirect(route('login'));
    $this->post(route('login.codigo.store'), ['codigo' => '123456'])->assertRedirect(route('login'));
    $this->assertGuest();
});

it('keeps the Uwata team out of the password-only path', function () {
    $equipe = User::factory()->semSegundoFator()->create(['email' => 'pessoa@exemplo.com', 'password' => 'senha-bem-longa-1', 'is_super_admin' => true]);

    entrarComSenha($this)->assertSessionHasErrors('email');
    $this->assertGuest();
    expect($equipe->fresh()->is_super_admin)->toBeTrue();
});

it('forces owners and managers without authenticator to activate it, and lets reception skip it', function (string $papel, bool $obrigatorio) {
    [$academia, $pessoa] = pessoaDaAcademia($papel);

    $resposta = $this->actingAs($pessoa)->get(route('academia.presencas.index', $academia));
    $obrigatorio ? $resposta->assertRedirect(route('conta.seguranca')) : $resposta->assertOk();
})->with([['dono', true], ['gestor', true], ['recepcao', false]]);

it('activates the authenticator only after the right code, and the secret stays out of the database until then', function () {
    [$academia, $pessoa] = pessoaDaAcademia('dono');

    $this->actingAs($pessoa)->get(route('conta.seguranca'))->assertOk()->assertSee('obrigatório');
    $segredo = session('segundo_fator_novo');
    expect($segredo)->toBeString()->and($pessoa->fresh()->two_factor_secret)->toBeNull();

    $this->post(route('conta.seguranca.store'), ['codigo' => '000000'])->assertSessionHasErrors('codigo');
    expect($pessoa->fresh()->two_factor_secret)->toBeNull();

    $this->post(route('conta.seguranca.store'), ['codigo' => Totp::codigo($segredo)])->assertRedirect(route('academia.painel.index', $academia));
    expect($pessoa->fresh()->two_factor_secret)->toBe($segredo);
    $this->get(route('academia.painel.index', $academia))->assertOk();
});

it('sends the reset link with the same answer for known and unknown e-mails', function () {
    Mail::fake();
    pessoaDaAcademia();

    $a = $this->post(route('senha.enviar'), ['email' => 'pessoa@exemplo.com']);
    $b = $this->post(route('senha.enviar'), ['email' => 'ninguem@exemplo.com']);

    expect(session('status'))->not->toBeNull();
    $a->assertSessionHas('status');
    $b->assertSessionHas('status');
    Mail::assertSent(RedefinirSenha::class, 1);
    Mail::assertSent(RedefinirSenha::class, fn ($m) => $m->hasTo('pessoa@exemplo.com'));
});

it('resets the password once with a valid token and refuses weak or reused ones', function () {
    [, $pessoa] = pessoaDaAcademia();
    $token = Password::createToken($pessoa);
    $dados = ['token' => $token, 'email' => 'pessoa@exemplo.com', 'password' => 'nova-senha-bem-longa', 'password_confirmation' => 'nova-senha-bem-longa'];

    $this->get(route('senha.redefinir', ['token' => $token, 'email' => 'pessoa@exemplo.com']))->assertOk();
    $this->post(route('senha.salvar'), ['password' => 'curta', 'password_confirmation' => 'curta'] + $dados)->assertSessionHasErrors('password');
    $this->post(route('senha.salvar'), $dados)->assertRedirect(route('login'));
    expect(password_verify('nova-senha-bem-longa', (string) $pessoa->fresh()->password))->toBeTrue();

    $this->post(route('senha.salvar'), $dados)->assertSessionHasErrors('email');
    $this->post(route('senha.salvar'), ['token' => 'forjado'] + $dados)->assertSessionHasErrors('email');
});

it('lets a person who came from the Uwata without a local password create the first one by reset', function () {
    Mail::fake();
    User::factory()->create(['email' => 'pessoa@exemplo.com', 'password' => null, 'uwata_user_id' => 5]);

    $this->post(route('senha.enviar'), ['email' => 'pessoa@exemplo.com']);

    Mail::assertSent(RedefinirSenha::class, 1);
});

it('removes the authenticator of an account with the command', function () {
    $pessoa = User::factory()->create(['email' => 'pessoa@exemplo.com']);

    $this->artisan('equipe:resetar-2fa', ['email' => 'nao@existe.com'])->assertFailed();
    $this->artisan('equipe:resetar-2fa', ['email' => 'PESSOA@exemplo.com'])->assertSuccessful();
    expect($pessoa->fresh()->two_factor_secret)->toBeNull();
});
