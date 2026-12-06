<?php

use App\Enums\CobrancaStatus;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Support\MensagemDeContato;
use App\Support\Tenancy\Tenant;
use App\Support\Whatsapp;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function academiaComMatricula(string $papel = 'recepcao', ?string $telefone = '(11) 91234-5678'): array
{
    $semEscopo = fn (callable $c) => app(Tenant::class)->executarSemEscopo($c);
    $academia = Academia::factory()->create(['nome' => 'Forma Viva']);
    $pessoa = User::factory()->create();
    $academia->usuarios()->attach($pessoa->id, ['papel' => $papel]);
    $plano = $semEscopo(fn () => Plano::factory()->create(['academia_id' => $academia->id]));
    $filial = $semEscopo(fn () => Filial::factory()->create(['academia_id' => $academia->id]));
    $matricula = $semEscopo(fn () => Matricula::factory()->create([
        'academia_id' => $academia->id, 'plano_id' => $plano->id, 'filial_id' => $filial->id,
        'aluno_nome' => 'Bia Souza', 'telefone' => Whatsapp::normalizar($telefone),
        'inicio' => now()->subDays(40)->toDateString(),
    ]));

    return [$academia, $pessoa, $matricula, $semEscopo];
}

it('normalizes Brazilian phones and refuses what is not a phone', function (?string $entrada, ?string $esperado) {
    expect(Whatsapp::normalizar($entrada))->toBe($esperado);
})->with([
    ['(11) 91234-5678', '5511912345678'],
    ['11 1234-5678', '551112345678'],
    ['+55 11 91234-5678', '5511912345678'],
    ['011912345678', '5511912345678'],
    ['12345', null],
    ['', null],
    [null, null],
]);

it('formats the phone for display and builds the wa.me link with the message encoded', function () {
    expect(Whatsapp::formatar('5511912345678'))->toBe('(11) 91234-5678')
        ->and(Whatsapp::formatar('551112345678'))->toBe('(11) 1234-5678')
        ->and(Whatsapp::link('11912345678', 'Oi, tudo bem?'))->toBe('https://wa.me/5511912345678?text=Oi%2C%20tudo%20bem%3F')
        ->and(Whatsapp::link('abc', 'x'))->toBeNull();
});

it('writes the overdue and the at-risk messages with the first name and the academia', function () {
    [$academia, , $matricula, $semEscopo] = academiaComMatricula();
    $cobranca = $semEscopo(fn () => Cobranca::factory()->create(['academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'competencia' => '2026-11-01', 'vencimento' => '2026-11-10', 'valor_centavos' => 12990]));

    expect(MensagemDeContato::atraso($matricula, $cobranca, 'Forma Viva'))->toContain('Oi, Bia!')->toContain('Forma Viva')->toContain('11/2026')->toContain('R$ 129,90')->toContain('10/11')
        ->and(MensagemDeContato::risco($matricula, 21, 'Forma Viva'))->toContain('Oi, Bia!')->toContain('21 dias');
});

it('stores the phone encrypted and normalized on the matricula', function () {
    [, , $matricula] = academiaComMatricula();

    expect($matricula->fresh()->telefone)->toBe('5511912345678')
        ->and(DB::table('matriculas')->where('id', $matricula->id)->value('telefone'))->not->toBe('5511912345678');
});

it('offers the WhatsApp link on an overdue charge and on an at-risk student', function () {
    [$academia, $pessoa, $matricula, $semEscopo] = academiaComMatricula('dono');
    $semEscopo(fn () => Cobranca::factory()->create(['academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'status' => CobrancaStatus::Pendente, 'vencimento' => now()->subDays(5)->toDateString(), 'competencia' => now()->subDays(5)->toDateString()]));

    $this->actingAs($pessoa)->get(route('academia.cobrancas.index', $academia))->assertOk()->assertSee('Cobrar no WhatsApp')->assertSee('https://wa.me/5511912345678', false);
    $this->actingAs($pessoa)->get(route('academia.retencao.index', $academia))->assertOk()->assertSee('Chamar no WhatsApp')->assertSee('https://wa.me/5511912345678', false);
});

it('hides the link when the student has no phone', function () {
    [$academia, $pessoa] = academiaComMatricula('dono', null);

    $this->actingAs($pessoa)->get(route('academia.retencao.index', $academia))->assertOk()->assertDontSee('Chamar no WhatsApp');
});

it('lets reception update the contact, validates it and keeps other academies out', function () {
    [$academia, $pessoa, $matricula] = academiaComMatricula();
    [$outra, , $alheia] = academiaComMatricula();

    $this->actingAs($pessoa)->put(route('academia.matriculas.contato', [$academia, $matricula]), ['telefone' => '(21) 99876-5432'])->assertRedirect();
    expect($matricula->fresh()->telefone)->toBe('5521998765432');
    $this->put(route('academia.matriculas.contato', [$academia, $matricula]), ['telefone' => 'abc'])->assertSessionHasErrors('telefone');
    $this->put(route('academia.matriculas.contato', [$academia, $matricula]), ['telefone' => ''])->assertRedirect();
    expect($matricula->fresh()->telefone)->toBeNull();
    $this->put(route('academia.matriculas.contato', [$academia, $alheia]), ['telefone' => '11912345678'])->assertNotFound();
});

it('saves the WhatsApp typed in the new matricula form', function () {
    config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.token' => 't']);
    Http::fake(['uwata.test/*' => Http::response(['usuario' => ['id' => 700, 'nome' => 'Caio Lima', 'email' => 'caio@exemplo.com', 'email_verificado' => true, 'papeis' => ['student'], 'ativo' => true]])]);
    [$academia, $pessoa, $matricula, $semEscopo] = academiaComMatricula();

    $this->actingAs($pessoa)->post(route('academia.matriculas.store', $academia), [
        'email_aluno' => 'caio@exemplo.com', 'telefone' => '(31) 98888-7777',
        'plano_id' => $matricula->plano_id, 'filial_id' => $matricula->filial_id, 'inicio' => now()->toDateString(),
    ])->assertRedirect();

    $nova = $semEscopo(fn () => Matricula::query()->where('uwata_user_id', 700)->firstOrFail());
    expect($nova->telefone)->toBe('5531988887777');
});

it('offers a friendly reminder only for a charge about to fall due, never for a far one', function () {
    [$academia, $pessoa, $matricula, $semEscopo] = academiaComMatricula('dono');
    $semEscopo(fn () => Cobranca::factory()->create(['academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'status' => CobrancaStatus::Pendente, 'vencimento' => now()->addDays(2)->toDateString(), 'competencia' => now()->addDays(2)->toDateString()]));

    $this->actingAs($pessoa)->get(route('academia.cobrancas.index', $academia))->assertOk()->assertSee('Lembrar no WhatsApp')->assertDontSee('Cobrar no WhatsApp');
    Cobranca::query()->update(['vencimento' => now()->addDays(20)->toDateString()]);
    $this->get(route('academia.cobrancas.index', $academia))->assertOk()->assertDontSee('Lembrar no WhatsApp');
    expect(MensagemDeContato::lembrete($matricula, Cobranca::query()->firstOrFail(), 'Forma Viva'))->toContain('Oi, Bia!')->toContain('vence em');
});
