<?php

use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Services\Auditoria;
use App\Support\AtividadeLegivel;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function atividadeDe(string $papel = 'dono'): array
{
    $academia = Academia::factory()->create();
    $pessoa = User::factory()->create(['name' => 'Marina Costa']);
    $academia->usuarios()->attach($pessoa->id, ['papel' => $papel]);

    return [$academia, $pessoa];
}

it('stamps the academia on every audit event, from the target or from the request', function () {
    [$academia, $pessoa] = atividadeDe();
    $outra = Academia::factory()->create();
    $matricula = app(Tenant::class)->executarSemEscopo(fn () => Matricula::factory()->create(['academia_id' => $outra->id, 'plano_id' => Plano::factory()->create(['academia_id' => $outra->id])->id, 'filial_id' => Filial::factory()->create(['academia_id' => $outra->id])->id]));

    Auditoria::registrar($pessoa, 'academia.configurada', $academia);
    Auditoria::registrar($pessoa, 'matricula.criada', $matricula);

    expect(AuditoriaEvento::query()->where('acao', 'academia.configurada')->value('academia_id'))->toBe($academia->id)
        ->and(AuditoriaEvento::query()->where('acao', 'matricula.criada')->value('academia_id'))->toBe($outra->id);
});

it('shows the academia activity in plain words, with who did it, and nothing from other academies', function () {
    [$academia, $pessoa] = atividadeDe();
    [$outra, $outroDono] = atividadeDe();
    Auditoria::registrar($pessoa, 'academia.configurada', $academia);
    Auditoria::registrar($outroDono, 'academia.configurada', $outra);
    AuditoriaEvento::query()->where('academia_id', $outra->id)->update(['acao' => 'cobranca.cancelada']);

    $this->actingAs($pessoa)->get(route('academia.atividade.index', $academia))->assertOk()
        ->assertSee('Dados da academia alterados')->assertSee('Marina Costa')->assertDontSee('Cobrança cancelada');
});

it('filters by area and ignores an unknown area', function () {
    [$academia, $pessoa] = atividadeDe();
    Auditoria::registrar($pessoa, 'academia.configurada', $academia);
    AuditoriaEvento::query()->create(['academia_id' => $academia->id, 'ator_id' => $pessoa->id, 'acao' => 'cobranca.paga', 'alvo_tipo' => 'x', 'alvo_id' => 1]);

    $this->actingAs($pessoa)->get(route('academia.atividade.index', ['academia' => $academia, 'area' => 'cobranca']))->assertOk()->assertSee('Cobrança marcada como paga')->assertDontSee('Dados da academia alterados');
    $this->get(route('academia.atividade.index', ['academia' => $academia, 'area' => '%']))->assertOk()->assertSee('Dados da academia alterados')->assertSee('Cobrança marcada como paga');
});

it('keeps activity away from reception and from strangers', function () {
    [$academia, $recepcao] = atividadeDe('recepcao');
    [, $intruso] = atividadeDe();

    $this->actingAs($recepcao)->get(route('academia.atividade.index', $academia))->assertForbidden();
    $this->actingAs($intruso)->get(route('academia.atividade.index', $academia))->assertNotFound();
});

it('translates known codes and leaves unknown ones as they are', function () {
    expect(AtividadeLegivel::frase('contrato.assinado'))->toBe('Contrato assinado')
        ->and(AtividadeLegivel::frase('coisa.nova'))->toBe('coisa.nova')
        ->and(AtividadeLegivel::area('equipe.convite_enviado'))->toBe('equipe');
});
