<?php

use App\Enums\CobrancaStatus;
use App\Enums\MatriculaStatus;
use App\Mail\AvisoDeCobranca;
use App\Mail\RedefinirSenha;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 09:00:00');
    Mail::fake();
});
afterEach(fn () => Carbon::setTestNow());

function cenarioDeAviso(bool $ligado = true, ?string $email = 'bia@exemplo.com', MatriculaStatus $situacao = MatriculaStatus::Ativa): array
{
    $semEscopo = fn (callable $c) => app(Tenant::class)->executarSemEscopo($c);
    $academia = Academia::factory()->create(['nome' => 'Forma Viva', 'avisos_por_email' => $ligado]);
    $matricula = $semEscopo(fn () => Matricula::factory()->create([
        'academia_id' => $academia->id, 'aluno_nome' => 'Bia', 'email' => $email, 'status' => $situacao,
        'plano_id' => Plano::factory()->create(['academia_id' => $academia->id]), 'filial_id' => Filial::factory()->create(['academia_id' => $academia->id]),
    ]));

    return [$academia, $matricula, fn (string $vencimento, CobrancaStatus $status = CobrancaStatus::Pendente) => $semEscopo(fn () => Cobranca::query()->create([
        'academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'competencia' => $vencimento, 'valor_centavos' => 12990, 'vencimento' => $vencimento, 'status' => $status,
    ]))];
}

it('sends the reminder three days before and the late notices after one and seven days', function () {
    [, , $cobranca] = cenarioDeAviso();
    $cobranca('2026-12-18');
    $cobranca('2026-12-14');
    $cobranca('2026-12-08');
    $cobranca('2026-12-20');

    $this->artisan('avisos:enviar')->expectsOutput('3 aviso(s) enviado(s).')->assertSuccessful();

    Mail::assertSent(AvisoDeCobranca::class, 3);
    Mail::assertSent(AvisoDeCobranca::class, fn (AvisoDeCobranca $m) => $m->hasTo('bia@exemplo.com') && str_contains($m->render(), 'vence em') && str_contains($m->render(), 'R$ 129,90'));
});

it('does not repeat a notice when the scheduler runs twice', function () {
    [, , $cobranca] = cenarioDeAviso();
    $cobranca('2026-12-18');

    $this->artisan('avisos:enviar');
    $this->artisan('avisos:enviar')->expectsOutput('0 aviso(s) enviado(s).');

    Mail::assertSent(AvisoDeCobranca::class, 1);
});

it('stays quiet when the academia did not turn it on, or without e-mail, or when it is not an active enrollment, or already paid', function () {
    foreach ([[false, 'a@exemplo.com', MatriculaStatus::Ativa], [true, null, MatriculaStatus::Ativa], [true, 'a@exemplo.com', MatriculaStatus::Cancelada]] as [$ligado, $email, $situacao]) {
        [, , $cobranca] = cenarioDeAviso($ligado, $email, $situacao);
        $cobranca('2026-12-18');
    }
    [, , $paga] = cenarioDeAviso();
    $paga('2026-12-18', CobrancaStatus::Paga);

    $this->artisan('avisos:enviar')->expectsOutput('0 aviso(s) enviado(s).');

    Mail::assertNothingSent();
});

it('does not send to a suspended academia', function () {
    [$academia, , $cobranca] = cenarioDeAviso();
    $cobranca('2026-12-18');
    $academia->update(['status' => 'suspensa']);

    $this->artisan('avisos:enviar');

    Mail::assertNothingSent();
});

it('lets the owner turn the notices on and off in the settings', function () {
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    $this->actingAs($dono)->get(route('academia.configuracoes.edit', $academia))->assertOk()->assertSee('Avisar o aluno por e-mail');
    $this->put(route('academia.configuracoes.update', $academia), ['nome' => $academia->nome, 'avisos_por_email' => '1'])->assertRedirect();
    expect($academia->fresh()->avisos_por_email)->toBeTrue();

    $this->put(route('academia.configuracoes.update', $academia), ['nome' => $academia->nome])->assertRedirect();
    expect($academia->fresh()->avisos_por_email)->toBeFalse();
});

it('schedules the command every day', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('avisos:enviar')->assertSuccessful();
});

it('renders every e-mail with the Uwata 2.0 layout: card, header with the product name and wide button', function () {
    $convite = new RedefinirSenha('a@exemplo.com', 'token');
    $html = $convite->render();

    expect($html)->toContain('v2-card')->toContain('v2-header')->toContain('v2-button')->toContain('favicons/android-chrome-192x192.png')
        ->toContain(config('app.name'))->toContain('mailto:'.config('mail.from.address'));
});
