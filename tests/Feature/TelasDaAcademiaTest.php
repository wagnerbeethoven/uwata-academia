<?php

use App\Enums\CobrancaStatus;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Models\User;
use App\Services\Retencao;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.token' => 't']));

function papelTela(string $papel = 'dono'): array
{
    $academia = Academia::factory()->create();
    $user = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($user->id, ['papel' => $papel]);

    return [$academia, $user];
}

function semEscopoTela(callable $callback): mixed
{
    return app(Tenant::class)->executarSemEscopo($callback);
}

function matriculaTela(Academia $academia, array $atributos = []): Matricula
{
    return semEscopoTela(function () use ($academia, $atributos) {
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $plano = Plano::factory()->create(['academia_id' => $academia->id, 'preco_centavos' => 10000]);

        return Matricula::factory()->create($atributos + ['academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id, 'aluno_nome' => 'Bia Aluna', 'preco_centavos' => 10000, 'fim' => now()->addDays(10)->toDateString()]);
    });
}

it('shows the dashboard numbers', function () {
    [$academia, $user] = papelTela();
    $matricula = matriculaTela($academia);
    semEscopoTela(fn () => Cobranca::query()->create(['academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'competencia' => now()->subMonth()->toDateString(), 'valor_centavos' => 10000, 'vencimento' => now()->subDays(2)->toDateString(), 'status' => CobrancaStatus::Pendente]));

    $this->actingAs($user)->get(route('academia.painel.index', $academia))->assertOk()
        ->assertSee('Matrículas ativas')->assertSee('1 cobrança em atraso')->assertSee('R$ 100,00')->assertSee('Bia Aluna');
});

it('lands on the dashboard of an empty academy', function () {
    [$academia, $user] = papelTela('gestor');

    $this->actingAs($user)->get('/academia/'.$academia->slug)->assertOk()->assertSee('Ninguém em atraso');
});

it('shows a matricula with its cobrancas and entries', function () {
    [$academia, $user] = papelTela();
    $matricula = matriculaTela($academia);
    semEscopoTela(fn () => Presenca::query()->create(['academia_id' => $academia->id, 'filial_id' => $matricula->filial_id, 'matricula_id' => $matricula->id, 'uwata_user_id' => $matricula->uwata_user_id, 'entrada_em' => now()]));

    $this->actingAs($user)->get(route('academia.matriculas.show', [$academia, $matricula]))->assertOk()->assertSee('Bia Aluna')->assertSee('Cobranças')->assertSee('Últimas entradas');
    $this->actingAs($user)->get(route('academia.matriculas.index', $academia))->assertSee('Detalhes');
});

it('shows the reports', function () {
    [$academia, $user] = papelTela();
    $matricula = matriculaTela($academia);
    semEscopoTela(fn () => Cobranca::query()->create(['academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'competencia' => now()->toDateString(), 'valor_centavos' => 25000, 'vencimento' => now()->toDateString(), 'status' => CobrancaStatus::Paga, 'pago_em' => now()]));

    $this->actingAs($user)->get(route('academia.relatorios.index', $academia))->assertOk()->assertSee('Recebido por mês')->assertSee('R$ 250,00');
});

it('lets the owner edit the academy data and keeps the slug', function () {
    [$academia, $dono] = papelTela();
    $slug = $academia->slug;

    $this->actingAs($dono)->get(route('academia.configuracoes.edit', $academia))->assertOk();
    $this->actingAs($dono)->put(route('academia.configuracoes.update', $academia), ['nome' => 'Nova Academia', 'cor_primaria' => '#112233', 'slug' => 'invasor'])->assertRedirect();
    $this->actingAs($dono)->put(route('academia.configuracoes.update', $academia), ['nome' => 'X', 'cor_primaria' => 'azul'])->assertSessionHasErrors('cor_primaria');

    expect($academia->fresh()->nome)->toBe('Nova Academia')->and($academia->fresh()->slug)->toBe($slug)
        ->and(AuditoriaEvento::query()->where('acao', 'academia.configurada')->count())->toBe(1);
});

it('keeps settings and team management away from managers', function () {
    [$academia, $gestor] = papelTela('gestor');

    $this->actingAs($gestor)->get(route('academia.configuracoes.edit', $academia))->assertForbidden();
    $this->actingAs($gestor)->put(route('academia.configuracoes.update', $academia), ['nome' => 'Hack'])->assertForbidden();
    $this->actingAs($gestor)->post(route('academia.equipe.store', $academia), ['email_gestor' => 'a@b.com'])->assertForbidden();
    $this->actingAs($gestor)->get(route('academia.equipe.index', $academia))->assertOk()->assertDontSee('Adicionar gestor');
    expect($academia->fresh()->nome)->not->toBe('Hack');
});

it('adds and removes a manager through the Uwata', function () {
    [$academia, $dono] = papelTela();
    Http::fake(['uwata.test/*' => Http::response(['usuario' => ['id' => 900, 'nome' => 'Gil Gestor', 'email' => 'gil@x.com', 'email_verificado' => true, 'papeis' => ['student'], 'ativo' => true]])]);

    $this->actingAs($dono)->post(route('academia.equipe.store', $academia), ['email_gestor' => 'gil@x.com'])->assertRedirect();
    $this->actingAs($dono)->post(route('academia.equipe.store', $academia), ['email_gestor' => 'gil@x.com'])->assertSessionHasErrors('email_gestor');
    $gil = User::query()->where('uwata_user_id', 900)->firstOrFail();
    expect($academia->usuarios()->whereKey($gil->id)->first()->pivot->papel)->toBe('gestor');

    $this->actingAs($dono)->delete(route('academia.equipe.destroy', [$academia, $dono->id]))->assertSessionHasErrors('gestor');
    $this->actingAs($dono)->delete(route('academia.equipe.destroy', [$academia, $gil->id]))->assertRedirect();
    expect($academia->usuarios()->whereKey($gil->id)->exists())->toBeFalse();
});

it('refuses an unknown e-mail for manager', function () {
    [$academia, $dono] = papelTela();
    Http::fake(['uwata.test/*' => Http::response([], 404)]);

    $this->actingAs($dono)->post(route('academia.equipe.store', $academia), ['email_gestor' => 'nao@x.com'])->assertSessionHasErrors('email_gestor');
});

it('does not reach other academies, forged matricula ids or guests', function () {
    [$academia, $user] = papelTela();
    [$outra] = papelTela();
    $alheia = matriculaTela($outra);
    $outroUser = User::query()->whereHas('academias', fn ($q) => $q->whereKey($outra->id))->firstOrFail();

    $this->get(route('academia.painel.index', $academia))->assertRedirect(route('login'));
    $this->actingAs($user)->get(route('academia.painel.index', $outra))->assertNotFound();
    $this->actingAs($user)->get(route('academia.relatorios.index', $outra))->assertNotFound();
    $this->actingAs($user)->get(route('academia.matriculas.show', [$academia, $alheia]))->assertNotFound();
    $this->actingAs($user)->delete(route('academia.equipe.destroy', [$academia, $outroUser->id]))->assertNotFound();
    $this->actingAs($user)->put(route('academia.configuracoes.update', $outra), ['nome' => 'Hack'])->assertNotFound();
});

it('filters the matriculas by name, status and arrears', function () {
    [$academia, $user] = papelTela();
    matriculaTela($academia, ['aluno_nome' => 'Ana Silva']);
    $b = matriculaTela($academia, ['aluno_nome' => 'Bruno Costa']);
    semEscopoTela(fn () => Cobranca::query()->create(['academia_id' => $academia->id, 'matricula_id' => $b->id, 'competencia' => now()->subMonth()->toDateString(), 'valor_centavos' => 10000, 'vencimento' => now()->subDays(2)->toDateString(), 'status' => CobrancaStatus::Pendente]));

    $this->actingAs($user)->get(route('academia.matriculas.index', [$academia, 'q' => 'ana']))->assertSee('Ana Silva')->assertDontSee('Bruno Costa');
    $this->actingAs($user)->get(route('academia.matriculas.index', [$academia, 'atraso' => 1]))->assertSee('Bruno Costa')->assertDontSee('Ana Silva');
    $this->actingAs($user)->get(route('academia.matriculas.index', [$academia, 'situacao' => 'cancelada']))->assertSee('Nenhuma matrícula com esses filtros');
    $this->actingAs($user)->get(route('academia.matriculas.index', [$academia, 'q' => '%', 'situacao' => 'lixo']))->assertOk();
});

it('lists students and shows one student across matriculas', function () {
    [$academia, $user] = papelTela();
    $m = matriculaTela($academia, ['aluno_nome' => 'Carla Dias']);
    semEscopoTela(fn () => Cobranca::query()->create(['academia_id' => $academia->id, 'matricula_id' => $m->id, 'competencia' => now()->toDateString(), 'valor_centavos' => 12000, 'vencimento' => now()->toDateString(), 'status' => CobrancaStatus::Paga, 'pago_em' => now()]));

    $this->actingAs($user)->get(route('academia.alunos.index', $academia))->assertOk()->assertSee('Carla Dias')->assertSee('1 matrícula, 1 ativa');
    $this->actingAs($user)->get(route('academia.alunos.index', [$academia, 'q' => 'zzz']))->assertSee('Nenhum aluno');
    $this->actingAs($user)->get(route('academia.alunos.show', [$academia, $m->uwata_user_id]))->assertOk()->assertSee('Carla Dias')->assertSee('R$ 120,00');
});

it('does not show a student from another academy', function () {
    [$academia, $user] = papelTela();
    [$outra] = papelTela();
    $alheia = matriculaTela($outra);

    $this->actingAs($user)->get(route('academia.alunos.show', [$academia, $alheia->uwata_user_id]))->assertNotFound();
});

it('renders friendly error pages', function () {
    $this->get('/pagina-que-nao-existe')->assertNotFound()->assertSee('Página não encontrada');
    [$academia, $gestor] = papelTela('gestor');
    $this->actingAs($gestor)->get(route('academia.configuracoes.edit', $academia))->assertForbidden()->assertSee('Acesso negado');
});

it('lists active students who stopped coming and skips the recent ones', function () {
    [$academia, $user] = papelTela();
    $sumido = matriculaTela($academia, ['aluno_nome' => 'Davi Sumido', 'inicio' => now()->subDays(60)->toDateString()]);
    semEscopoTela(fn () => Presenca::query()->create(['academia_id' => $academia->id, 'filial_id' => $sumido->filial_id, 'matricula_id' => $sumido->id, 'uwata_user_id' => $sumido->uwata_user_id, 'entrada_em' => now()->subDays(20)]));
    $nunca = matriculaTela($academia, ['aluno_nome' => 'Eva Nunca', 'inicio' => now()->subDays(30)->toDateString()]);
    $assiduo = matriculaTela($academia, ['aluno_nome' => 'Fabio Assiduo', 'inicio' => now()->subDays(60)->toDateString()]);
    semEscopoTela(fn () => Presenca::query()->create(['academia_id' => $academia->id, 'filial_id' => $assiduo->filial_id, 'matricula_id' => $assiduo->id, 'uwata_user_id' => $assiduo->uwata_user_id, 'entrada_em' => now()->subDays(2)]));
    matriculaTela($academia, ['aluno_nome' => 'Gil Novato', 'inicio' => now()->subDays(3)->toDateString()]);

    $this->actingAs($user)->get(route('academia.retencao.index', $academia))->assertOk()
        ->assertSee('Davi Sumido')->assertSee('Sem vir há 20 dias')->assertSee('Eva Nunca')->assertSee('Ainda não veio desde a matrícula')
        ->assertDontSee('Fabio Assiduo')->assertDontSee('Gil Novato');
    $this->actingAs($user)->get(route('academia.painel.index', $academia))->assertSee('2 alunos ativos estão sem vir');
});

it('computes monthly recurring revenue from the cycle of each plan', function () {
    [$academia, $user] = papelTela();
    $m = matriculaTela($academia, ['preco_centavos' => 30000]);
    semEscopoTela(fn () => $m->plano()->update(['ciclo' => 'trimestral']));
    matriculaTela($academia, ['preco_centavos' => 10000]);

    expect(app(Tenant::class)->executarSemEscopo(function () use ($academia) {
        app(Tenant::class)->definir($academia->id);

        return app(Retencao::class)->receitaRecorrente();
    }))->toBe(10000 + 10000);
});

it('shows retention by cohort and peak hours, isolated per academy', function () {
    [$academia, $user] = papelTela();
    [$outra] = papelTela();
    matriculaTela($academia, ['inicio' => now()->toDateString()]);
    matriculaTela($outra, ['inicio' => now()->toDateString()]);

    $this->actingAs($user)->get(route('academia.retencao.index', $academia))->assertSee('1 de 1 ativas (100%)')->assertSee('Quando o espaço enche');
    $this->actingAs($user)->get(route('academia.retencao.index', $outra))->assertNotFound();
});

it('forecasts cash from pending cobrancas and estimates renewals only with history', function () {
    [$academia, $user] = papelTela();
    $m = matriculaTela($academia, ['inicio' => now()->subDays(10)->toDateString(), 'fim' => now()->addDays(20)->toDateString(), 'preco_centavos' => 20000]);
    semEscopoTela(fn () => Cobranca::query()->create(['academia_id' => $academia->id, 'matricula_id' => $m->id, 'competencia' => now()->toDateString(), 'valor_centavos' => 5000, 'vencimento' => now()->addDays(5)->toDateString(), 'status' => CobrancaStatus::Pendente]));

    $this->actingAs($user)->get(route('academia.relatorios.index', $academia))->assertOk()->assertSee('Previsão de caixa')->assertSee('R$ 50,00 em cobranças')->assertSee('renovações sem histórico para estimar');
});

it('estimates renewals when older cohorts exist', function () {
    [$academia, $user] = papelTela();
    matriculaTela($academia, ['inicio' => now()->subMonths(3)->toDateString(), 'fim' => now()->addDays(20)->toDateString(), 'preco_centavos' => 20000]);

    $this->actingAs($user)->get(route('academia.relatorios.index', $academia))->assertSee('cerca de R$ 200,00 em renovações');
});

it('shows days without coming for each student of a trainer', function () {
    [$academia, $user] = papelTela();
    $m = matriculaTela($academia, ['inicio' => now()->subDays(40)->toDateString()]);
    $dias = app(Tenant::class)->executarSemEscopo(function () use ($academia) {
        app(Tenant::class)->definir($academia->id);

        return app(Retencao::class)->diasSemVirPorAluno();
    });

    expect($dias[$m->uwata_user_id])->toBe(40);
});
