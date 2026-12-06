<?php

use App\Integrations\Uwata\UwataOAuth;
use App\Models\Academia;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.uwata.url' => 'https://uwata.test',
        'services.uwata.token' => 'token-de-integracao',
        'services.uwata.oauth.client_id' => 'cliente-1',
        'services.uwata.oauth.client_secret' => 'segredo-oauth',
    ]);
});

/** Inicia o login e devolve [state, challenge] lidos da URL de autorização. */
function iniciarLogin($test): array
{
    $resposta = $test->get(route('login.uwata'));
    $resposta->assertRedirectContains('https://uwata.test/oauth/authorize?');
    parse_str((string) parse_url($resposta->headers->get('Location'), PHP_URL_QUERY), $query);

    return [$query['state'], $query];
}

function fakeUwata(int $id = 900, bool $verificado = true, int $tokenStatus = 200): void
{
    Http::fake([
        'uwata.test/api/oauth/token' => Http::response($tokenStatus === 200 ? ['access_token' => 'at-secreto', 'token_type' => 'Bearer'] : ['error' => 'invalid_grant'], $tokenStatus),
        'uwata.test/api/oauth/userinfo' => Http::response(['id' => $id, 'nome' => 'Equipe Uwata', 'email' => 'equipe@uwata.test', 'email_verificado' => $verificado, 'papeis' => ['trainer']]),
    ]);
}

it('redirects to the Uwata with PKCE S256, scope identity and a state', function () {
    [$state, $query] = iniciarLogin($this);

    expect($query)->toMatchArray([
        'client_id' => 'cliente-1', 'response_type' => 'code', 'scope' => 'identity',
        'code_challenge_method' => 'S256', 'redirect_uri' => route('login.uwata.retorno'),
    ])->and($state)->toHaveLength(40)->and(strlen($query['code_challenge']))->toBe(43)
        ->and($query)->not->toHaveKey('client_secret');
});

it('derives the challenge from the verifier as the RFC 7636 example', function () {
    // Exemplo do Apêndice B da RFC 7636.
    expect(UwataOAuth::challengeFor('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'))->toBe('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM');
});

it('logs in a staff member and sends the verifier, not the secret, in the URL', function () {
    $equipe = User::factory()->semSegundoFator()->create(['is_super_admin' => true, 'uwata_user_id' => 900, 'password' => null]);
    [$state] = iniciarLogin($this);
    fakeUwata();

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'codigo-1']))->assertRedirect(route('admin.academias.index'));

    $this->assertAuthenticatedAs($equipe);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/oauth/token')
        && $r['grant_type'] === 'authorization_code' && $r['code'] === 'codigo-1'
        && $r['client_secret'] === 'segredo-oauth' && strlen($r['code_verifier']) >= 43);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/oauth/userinfo') && $r->hasHeader('Authorization', 'Bearer at-secreto'));
});

it('logs in an academia member and sends them to their academia', function () {
    $dono = User::factory()->semSegundoFator()->create(['uwata_user_id' => 901, 'password' => null]);
    $academia = Academia::factory()->create();
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);
    [$state] = iniciarLogin($this);
    fakeUwata(id: 901);

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('academia.painel.index', $academia));
    $this->assertAuthenticatedAs($dono);
});

it('refuses a wrong or missing state and never calls the Uwata', function () {
    iniciarLogin($this);
    Http::fake();

    $this->get(route('login.uwata.retorno', ['state' => 'forjado', 'code' => 'c']))->assertRedirect(route('login'))->assertSessionHas('error');
    $this->assertGuest();

    $this->get(route('login.uwata.retorno', ['code' => 'c']))->assertRedirect(route('login'));
    Http::assertNothingSent();
});

it('uses the state only once', function () {
    User::factory()->semSegundoFator()->create(['is_super_admin' => true, 'uwata_user_id' => 900, 'password' => null]);
    [$state] = iniciarLogin($this);
    fakeUwata();

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('admin.academias.index'));
    auth()->logout();
    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('refuses when the Uwata rejects the code', function () {
    User::factory()->semSegundoFator()->create(['is_super_admin' => true, 'uwata_user_id' => 900, 'password' => null]);
    [$state] = iniciarLogin($this);
    fakeUwata(tokenStatus: 400);

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'ruim']))->assertRedirect(route('login'))->assertSessionHas('error');
    $this->assertGuest();
});

it('refuses an Uwata account with an unverified e-mail', function () {
    User::factory()->semSegundoFator()->create(['is_super_admin' => true, 'uwata_user_id' => 900, 'password' => null]);
    [$state] = iniciarLogin($this);
    fakeUwata(verificado: false);

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('does not create an account for someone with no access', function () {
    [$state] = iniciarLogin($this);
    fakeUwata(id: 777);

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Sua conta do Uwata ainda não tem acesso a nenhuma academia.');
    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

it('does not log in a known user who has no academia and is not staff', function () {
    User::factory()->semSegundoFator()->create(['uwata_user_id' => 902, 'password' => null]);
    [$state] = iniciarLogin($this);
    fakeUwata(id: 902);

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('shows a friendly error and leaks nothing when the Uwata is down', function () {
    User::factory()->semSegundoFator()->create(['is_super_admin' => true, 'uwata_user_id' => 900, 'password' => null]);
    [$state] = iniciarLogin($this);
    Http::fake(['uwata.test/*' => Http::response('boom', 500)]);

    $resposta = $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']));

    $resposta->assertRedirect(route('login'));
    expect(session('error'))->not->toContain('segredo-oauth')->not->toContain('at-secreto');
    $this->assertGuest();
});

it('handles a cancelled authorization from the Uwata', function () {
    [$state] = iniciarLogin($this);
    Http::fake();

    $this->get(route('login.uwata.retorno', ['state' => $state, 'error' => 'access_denied']))->assertRedirect(route('login'));
    Http::assertNothingSent();
});

it('does not start the login when the OAuth client is not configured', function () {
    config(['services.uwata.oauth.client_secret' => null]);

    $this->get(route('login.uwata'))->assertRedirect(route('login'))->assertSessionHas('error');
});

it('logs out and invalidates the session', function () {
    $this->actingAs(User::factory()->semSegundoFator()->create(['password' => null]))->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
});

it('updates the name and e-mail from the Uwata on login', function () {
    $equipe = User::factory()->semSegundoFator()->create(['is_super_admin' => true, 'uwata_user_id' => 900, 'name' => 'Antigo', 'email' => 'antigo@x.co', 'password' => null]);
    [$state] = iniciarLogin($this);
    fakeUwata();

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']));

    expect($equipe->fresh()->only(['name', 'email']))->toBe(['name' => 'Equipe Uwata', 'email' => 'equipe@uwata.test']);
});

it('links a local account with the same verified e-mail on the first Uwata login (D25)', function () {
    $dono = User::factory()->semSegundoFator()->create(['email' => 'equipe@uwata.test', 'password' => 'senha-local-1234', 'uwata_user_id' => null]);
    $academia = Academia::factory()->create();
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);
    [$state] = iniciarLogin($this);
    fakeUwata(id: 905);

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('academia.painel.index', $academia));

    expect($dono->fresh()->uwata_user_id)->toBe(905);
    $this->assertAuthenticatedAs($dono);
});

it('does not take over a local account already linked to another Uwata identity', function () {
    $dono = User::factory()->semSegundoFator()->create(['email' => 'equipe@uwata.test', 'uwata_user_id' => 12]);
    Academia::factory()->create()->usuarios()->attach($dono->id, ['papel' => 'dono']);
    [$state] = iniciarLogin($this);
    fakeUwata(id: 905);

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('login'));

    expect($dono->fresh()->uwata_user_id)->toBe(12);
    $this->assertGuest();
});

it('still asks for the local authenticator code after the Uwata login', function () {
    $equipe = User::factory()->create(['is_super_admin' => true, 'uwata_user_id' => 900, 'two_factor_secret' => Totp::novoSegredo()]);
    [$state] = iniciarLogin($this);
    fakeUwata();

    $this->get(route('login.uwata.retorno', ['state' => $state, 'code' => 'c']))->assertRedirect(route('login.codigo'));
    $this->assertGuest();

    $this->post(route('login.codigo.store'), ['codigo' => Totp::codigo($equipe->two_factor_secret)])->assertRedirect(route('admin.academias.index'));
    $this->assertAuthenticatedAs($equipe);
});
