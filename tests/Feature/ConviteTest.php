<?php

use App\Enums\PapelNaAcademia;
use App\Mail\ConviteDeEquipe;
use App\Models\Academia;
use App\Models\Convite;
use App\Models\User;
use App\Services\GerirEquipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/** @return array{0: Academia, 1: string} academia e o token do convite enviado */
function convidar(string $email = 'rita@exemplo.com', PapelNaAcademia $papel = PapelNaAcademia::Recepcao): array
{
    Mail::fake();
    $academia = Academia::factory()->create();
    app(GerirEquipe::class)->convidar(null, $academia, $email, $papel);
    $token = '';
    Mail::assertSent(ConviteDeEquipe::class, function (ConviteDeEquipe $m) use (&$token) {
        $token = $m->token;

        return true;
    });

    return [$academia, $token];
}

it('stores only the hash of the token and mails the link', function () {
    [, $token] = convidar();

    $convite = Convite::query()->firstOrFail();
    expect($convite->token_hash)->toBe(hash('sha256', $token))->and($convite->token_hash)->not->toBe($token);
});

it('creates the account with the chosen password and logs the person in', function () {
    [$academia, $token] = convidar();

    $this->get(route('convite.mostrar', $token))->assertOk()->assertSee('rita@exemplo.com')->assertSee('Recepção');
    $this->post(route('convite.aceitar', $token), ['name' => 'Rita Lima', 'password' => 'senha-bem-longa-1', 'password_confirmation' => 'senha-bem-longa-1'])
        ->assertRedirect(route('academia.painel.index', $academia));

    $usuario = User::query()->where('email', 'rita@exemplo.com')->firstOrFail();
    expect($usuario->name)->toBe('Rita Lima')
        ->and(password_verify('senha-bem-longa-1', (string) $usuario->password))->toBeTrue()
        ->and($usuario->email_verified_at)->not->toBeNull()
        ->and($academia->usuarios()->whereKey($usuario->id)->first()->pivot->papel)->toBe('recepcao');
    $this->assertAuthenticatedAs($usuario);
});

it('burns the link after one use, and refuses unknown or expired tokens', function () {
    [, $token] = convidar();
    $dados = ['name' => 'Rita', 'password' => 'senha-bem-longa-1', 'password_confirmation' => 'senha-bem-longa-1'];

    $this->post(route('convite.aceitar', $token), $dados)->assertRedirect();
    auth()->logout();
    $this->get(route('convite.mostrar', $token))->assertNotFound();
    $this->post(route('convite.aceitar', $token), $dados)->assertNotFound();
    $this->get(route('convite.mostrar', 'token-que-nao-existe'))->assertNotFound();

    [, $velho] = convidar('outra@exemplo.com');
    Convite::query()->where('email', 'outra@exemplo.com')->update(['expira_em' => now()->subMinute()]);
    $this->get(route('convite.mostrar', $velho))->assertNotFound();
});

it('rejects a weak or unconfirmed password and does not burn the invite', function () {
    [, $token] = convidar();

    $this->post(route('convite.aceitar', $token), ['name' => 'Rita', 'password' => 'curta', 'password_confirmation' => 'curta'])->assertSessionHasErrors('password');
    $this->post(route('convite.aceitar', $token), ['name' => 'Rita', 'password' => 'senha-bem-longa-1', 'password_confirmation' => 'outra-coisa-longa'])->assertSessionHasErrors('password');
    expect(Convite::query()->firstOrFail()->aceito_em)->toBeNull()->and(User::query()->count())->toBe(0);
});

it('replaces the pending invite when the same e-mail is invited again', function () {
    [$academia, $primeiro] = convidar();
    app(GerirEquipe::class)->convidar(null, $academia, 'RITA@exemplo.com', PapelNaAcademia::Gestor);

    expect(Convite::query()->count())->toBe(1)->and(Convite::query()->firstOrFail()->papel)->toBe(PapelNaAcademia::Gestor);
    $this->get(route('convite.mostrar', $primeiro))->assertNotFound();
});

it('only links, without touching the password, when the person already has an account', function () {
    [$academia, $token] = convidar();
    $existente = User::factory()->create(['email' => 'rita@exemplo.com', 'password' => 'minha-senha-antiga']);
    $antes = $existente->password;

    $this->get(route('convite.mostrar', $token))->assertOk()->assertSee('já tem senha');
    $this->post(route('convite.aceitar', $token), ['password' => 'invasor-invasor-1', 'password_confirmation' => 'invasor-invasor-1'])->assertRedirect(route('login'));

    expect($existente->fresh()->password)->toBe($antes)
        ->and($academia->usuarios()->whereKey($existente->id)->exists())->toBeTrue();
    $this->assertGuest();
});

it('sets a password for a person who exists without one (created from the Uwata)', function () {
    [$academia, $token] = convidar();
    $existente = User::factory()->create(['email' => 'rita@exemplo.com', 'password' => null, 'uwata_user_id' => 77]);

    $this->post(route('convite.aceitar', $token), ['name' => 'Rita Lima', 'password' => 'senha-bem-longa-1', 'password_confirmation' => 'senha-bem-longa-1'])->assertRedirect();

    expect($existente->fresh()->uwata_user_id)->toBe(77)
        ->and(password_verify('senha-bem-longa-1', (string) $existente->fresh()->password))->toBeTrue()
        ->and($academia->usuarios()->whereKey($existente->id)->exists())->toBeTrue();
});

it('accepts the invite without a password so the person enters with the Uwata (D25)', function () {
    [$academia, $token] = convidar();

    $this->post(route('convite.aceitar', $token), ['via' => 'uwata'])->assertRedirect(route('login.uwata'));

    $usuario = User::query()->where('email', 'rita@exemplo.com')->firstOrFail();
    expect($usuario->password)->toBeNull()
        ->and($academia->usuarios()->whereKey($usuario->id)->first()->pivot->papel)->toBe('recepcao');
    $this->assertGuest();
    $this->get(route('convite.mostrar', $token))->assertNotFound();
});
