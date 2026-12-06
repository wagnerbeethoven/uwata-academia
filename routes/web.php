<?php

use App\Http\Controllers\Academia\AlunoController;
use App\Http\Controllers\Academia\AtividadeController;
use App\Http\Controllers\Academia\CaixaController;
use App\Http\Controllers\Academia\CarteirinhaController;
use App\Http\Controllers\Academia\CobrancaController;
use App\Http\Controllers\Academia\ConfiguracaoController;
use App\Http\Controllers\Academia\ContratoController;
use App\Http\Controllers\Academia\EquipeController;
use App\Http\Controllers\Academia\FilialController;
use App\Http\Controllers\Academia\InteressadoController;
use App\Http\Controllers\Academia\MatriculaController;
use App\Http\Controllers\Academia\ModeloDeContratoController;
use App\Http\Controllers\Academia\PainelController;
use App\Http\Controllers\Academia\PlanoController;
use App\Http\Controllers\Academia\PresencaController;
use App\Http\Controllers\Academia\ProfessorController;
use App\Http\Controllers\Academia\ReajusteDePlanoController;
use App\Http\Controllers\Academia\RelatorioController;
use App\Http\Controllers\Academia\RetencaoController;
use App\Http\Controllers\Academia\ServicoController;
use App\Http\Controllers\Academia\TurmaController;
use App\Http\Controllers\Admin\AcademiaController;
use App\Http\Controllers\Api\CatracaController;
use App\Http\Controllers\Auth\ConviteController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RedefinirSenhaController;
use App\Http\Controllers\Auth\UwataLoginController;
use App\Http\Controllers\Conta\SegurancaController;
use App\Http\Controllers\Webhooks\PagamentoWebhookController;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Entrada de quem trabalha na academia (D23): senha local, com código do autenticador quando ativo, e recuperação de senha.
Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'create'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
    Route::get('/entrar/codigo', [LoginController::class, 'codigo'])->name('login.codigo');
    Route::post('/entrar/codigo', [LoginController::class, 'verificarCodigo'])->middleware('throttle:20,1')->name('login.codigo.store');
    Route::get('/esqueci-senha', [RedefinirSenhaController::class, 'pedir'])->name('senha.pedir');
    Route::post('/esqueci-senha', [RedefinirSenhaController::class, 'enviar'])->middleware('throttle:5,1')->name('senha.enviar');
    Route::get('/redefinir-senha/{token}', [RedefinirSenhaController::class, 'formulario'])->name('senha.redefinir');
    Route::post('/redefinir-senha', [RedefinirSenhaController::class, 'salvar'])->middleware('throttle:10,1')->name('senha.salvar');
});

// Login com Uwata (OAuth 2 com PKCE, D8): botão na tela única de entrada (D25).
Route::get('/entrar/uwata', [UwataLoginController::class, 'redirect'])->name('login.uwata');
Route::get('/entrar/uwata/retorno', [UwataLoginController::class, 'callback'])->name('login.uwata.retorno');
Route::post('/sair', [UwataLoginController::class, 'logout'])->middleware('auth')->name('logout');

// Aviso de pagamento do gateway: sem sessão, autenticado pela credencial do driver, com limite de taxa.
Route::post('webhooks/pagamento/{gateway}', PagamentoWebhookController::class)->middleware('throttle:120,1')->name('webhooks.pagamento');
Route::post('catraca/entrada', [CatracaController::class, 'entrada'])->middleware('throttle:240,1')->name('catraca.entrada');

// Convite de equipe (D23): o token do e-mail é o segredo; sem token válido, 404.
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/convite/{token}', [ConviteController::class, 'mostrar'])->name('convite.mostrar');
    Route::post('/convite/{token}', [ConviteController::class, 'aceitar'])->name('convite.aceitar');
});

// Entrada única (D25): a equipe do Uwata usa o mesmo /entrar. O endereço antigo só redireciona.
Route::redirect('/admin/entrar', '/entrar')->name('admin.entrar');

// Painel interno da equipe do Uwata (D7). Quem não é super-admin recebe 404.
Route::middleware(['auth', 'super-admin', '2fa'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('academias', [AcademiaController::class, 'index'])->name('academias.index');
    Route::get('academias/nova', [AcademiaController::class, 'create'])->name('academias.create');
    Route::post('academias', [AcademiaController::class, 'store'])->name('academias.store');
    Route::get('academias/{academia}', [AcademiaController::class, 'edit'])->whereNumber('academia')->name('academias.edit');
    Route::put('academias/{academia}', [AcademiaController::class, 'update'])->whereNumber('academia')->name('academias.update');
    Route::post('academias/{academia}/suspender', [AcademiaController::class, 'suspender'])->whereNumber('academia')->name('academias.suspender');
    Route::post('academias/{academia}/reativar', [AcademiaController::class, 'reativar'])->whereNumber('academia')->name('academias.reativar');
});

// Área da academia (dono e gestor). A academia vem da URL e é fixada antes do binding (ResolverAcademia);
// quem não é membro recebe 404.
// Ativação do autenticador: obrigatória para dono, gestor e equipe do Uwata; opcional para a recepção (D23).
Route::middleware('auth')->prefix('conta')->name('conta.')->group(function () {
    Route::get('seguranca', [SegurancaController::class, 'show'])->name('seguranca');
    Route::post('seguranca', [SegurancaController::class, 'store'])->middleware('throttle:10,1')->name('seguranca.store');
});

Route::middleware(['auth', 'academia', '2fa'])->prefix('academia/{academia:slug}')->name('academia.')->group(function () {
    Route::get('/', [PainelController::class, 'index'])->name('painel.index');
    Route::get('alunos', [AlunoController::class, 'index'])->name('alunos.index');
    Route::get('alunos/{aluno}', [AlunoController::class, 'show'])->whereNumber('aluno')->name('alunos.show');
    Route::get('retencao', [RetencaoController::class, 'index'])->name('retencao.index');
    Route::get('relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
    Route::get('atividade', [AtividadeController::class, 'index'])->name('atividade.index');
    Route::get('equipe', [EquipeController::class, 'index'])->name('equipe.index');
    Route::post('equipe', [EquipeController::class, 'store'])->name('equipe.store');
    Route::delete('equipe/convites/{convite}', [EquipeController::class, 'cancelarConvite'])->whereNumber('convite')->name('equipe.convites.destroy');
    Route::delete('equipe/{usuario}', [EquipeController::class, 'destroy'])->whereNumber('usuario')->name('equipe.destroy');
    Route::get('configuracoes/contrato', [ModeloDeContratoController::class, 'edit'])->name('contrato-modelo.edit');
    Route::put('configuracoes/contrato', [ModeloDeContratoController::class, 'update'])->name('contrato-modelo.update');
    Route::get('configuracoes', [ConfiguracaoController::class, 'edit'])->name('configuracoes.edit');
    Route::put('configuracoes', [ConfiguracaoController::class, 'update'])->name('configuracoes.update');
    Route::post('configuracoes/catraca', [ConfiguracaoController::class, 'gerarCatraca'])->name('configuracoes.catraca.gerar');
    Route::delete('configuracoes/catraca', [ConfiguracaoController::class, 'revogarCatraca'])->name('configuracoes.catraca.revogar');

    Route::get('filiais', [FilialController::class, 'index'])->name('filiais.index');
    Route::get('filiais/nova', [FilialController::class, 'create'])->name('filiais.create');
    Route::post('filiais', [FilialController::class, 'store'])->name('filiais.store');
    Route::get('filiais/{filial}', [FilialController::class, 'edit'])->whereNumber('filial')->name('filiais.edit');
    Route::put('filiais/{filial}', [FilialController::class, 'update'])->whereNumber('filial')->name('filiais.update');
    Route::post('filiais/{filial}/alternar', [FilialController::class, 'alternar'])->whereNumber('filial')->name('filiais.alternar');

    Route::get('planos', [PlanoController::class, 'index'])->name('planos.index');
    Route::get('planos/novo', [PlanoController::class, 'create'])->name('planos.create');
    Route::post('planos', [PlanoController::class, 'store'])->name('planos.store');
    Route::get('planos/{plano}', [PlanoController::class, 'edit'])->whereNumber('plano')->name('planos.edit');
    Route::put('planos/{plano}', [PlanoController::class, 'update'])->whereNumber('plano')->name('planos.update');
    Route::get('planos/{plano}/reajuste', [ReajusteDePlanoController::class, 'edit'])->whereNumber('plano')->name('planos.reajuste.edit');
    Route::put('planos/{plano}/reajuste', [ReajusteDePlanoController::class, 'update'])->whereNumber('plano')->name('planos.reajuste.update');
    Route::post('planos/{plano}/alternar', [PlanoController::class, 'alternar'])->whereNumber('plano')->name('planos.alternar');

    Route::get('turmas', [TurmaController::class, 'index'])->name('turmas.index');
    Route::get('turmas/nova', [TurmaController::class, 'create'])->name('turmas.create');
    Route::post('turmas', [TurmaController::class, 'store'])->name('turmas.store');
    Route::get('turmas/{turma}', [TurmaController::class, 'show'])->whereNumber('turma')->name('turmas.show');
    Route::get('turmas/{turma}/editar', [TurmaController::class, 'edit'])->whereNumber('turma')->name('turmas.edit');
    Route::put('turmas/{turma}', [TurmaController::class, 'update'])->whereNumber('turma')->name('turmas.update');
    Route::post('turmas/{turma}/alternar', [TurmaController::class, 'alternar'])->whereNumber('turma')->name('turmas.alternar');
    Route::post('turmas/{turma}/inscricoes', [TurmaController::class, 'inscrever'])->whereNumber('turma')->name('turmas.inscrever');
    Route::delete('turmas/{turma}/inscricoes/{inscricao}', [TurmaController::class, 'sair'])->whereNumber(['turma', 'inscricao'])->name('turmas.sair');

    Route::get('servicos', [ServicoController::class, 'index'])->name('servicos.index');
    Route::get('servicos/novo', [ServicoController::class, 'create'])->name('servicos.create');
    Route::post('servicos', [ServicoController::class, 'store'])->name('servicos.store');
    Route::get('servicos/{servico}', [ServicoController::class, 'edit'])->whereNumber('servico')->name('servicos.edit');
    Route::put('servicos/{servico}', [ServicoController::class, 'update'])->whereNumber('servico')->name('servicos.update');
    Route::post('servicos/{servico}/alternar', [ServicoController::class, 'alternar'])->whereNumber('servico')->name('servicos.alternar');

    Route::get('professores', [ProfessorController::class, 'index'])->name('professores.index');
    Route::get('professores/novo', [ProfessorController::class, 'create'])->name('professores.create');
    Route::post('professores', [ProfessorController::class, 'store'])->name('professores.store');
    Route::get('professores/{professor}', [ProfessorController::class, 'show'])->whereNumber('professor')->name('professores.show');
    Route::post('professores/{professor}/alternar', [ProfessorController::class, 'alternar'])->whereNumber('professor')->name('professores.alternar');

    Route::get('cobrancas', [CobrancaController::class, 'index'])->name('cobrancas.index');
    Route::get('caixa', [CaixaController::class, 'index'])->name('caixa.index');
    Route::get('cobrancas/exportar', [CobrancaController::class, 'exportar'])->name('cobrancas.exportar');
    Route::post('cobrancas/{cobranca}/pagar', [CobrancaController::class, 'pagar'])->whereNumber('cobranca')->name('cobrancas.pagar');
    Route::post('cobrancas/{cobranca}/emitir', [CobrancaController::class, 'emitir'])->whereNumber('cobranca')->name('cobrancas.emitir');
    Route::post('cobrancas/{cobranca}/cancelar', [CobrancaController::class, 'cancelar'])->whereNumber('cobranca')->name('cobrancas.cancelar');

    Route::get('frequencia', [PresencaController::class, 'index'])->name('presencas.index');
    Route::post('frequencia', [PresencaController::class, 'store'])->name('presencas.store');
    Route::get('frequencia/leitor', [CarteirinhaController::class, 'leitor'])->name('carteirinha.leitor');
    Route::post('frequencia/leitor', [CarteirinhaController::class, 'ler'])->middleware('throttle:60,1')->name('carteirinha.ler');
    Route::get('matriculas/{matricula}/carteirinha', [CarteirinhaController::class, 'show'])->whereNumber('matricula')->name('matriculas.carteirinha');

    Route::get('interessados', [InteressadoController::class, 'index'])->name('interessados.index');
    Route::get('interessados/novo', [InteressadoController::class, 'create'])->name('interessados.create');
    Route::post('interessados', [InteressadoController::class, 'store'])->name('interessados.store');
    Route::get('interessados/{interessado}', [InteressadoController::class, 'edit'])->whereNumber('interessado')->name('interessados.edit');
    Route::put('interessados/{interessado}', [InteressadoController::class, 'update'])->whereNumber('interessado')->name('interessados.update');
    Route::post('interessados/{interessado}/beneficio', [InteressadoController::class, 'beneficio'])->whereNumber('interessado')->name('interessados.beneficio');
    Route::post('interessados/{interessado}/situacao', [InteressadoController::class, 'situacao'])->whereNumber('interessado')->name('interessados.situacao');

    Route::get('matriculas', [MatriculaController::class, 'index'])->name('matriculas.index');
    Route::get('matriculas/exportar', [MatriculaController::class, 'exportar'])->name('matriculas.exportar');
    Route::get('matriculas/nova', [MatriculaController::class, 'create'])->name('matriculas.create');
    Route::post('matriculas', [MatriculaController::class, 'store'])->name('matriculas.store');
    Route::get('matriculas/{matricula}', [MatriculaController::class, 'show'])->whereNumber('matricula')->name('matriculas.show');
    Route::post('matriculas/{matricula}/contrato', [ContratoController::class, 'gerar'])->whereNumber('matricula')->name('matriculas.contrato');
    Route::get('contratos/{contrato}', [ContratoController::class, 'show'])->whereNumber('contrato')->name('contratos.show');
    Route::post('contratos/{contrato}/enviar', [ContratoController::class, 'enviar'])->middleware('throttle:10,1')->whereNumber('contrato')->name('contratos.enviar');
    Route::post('contratos/{contrato}/assinar', [ContratoController::class, 'assinar'])->whereNumber('contrato')->name('contratos.assinar');
    Route::put('matriculas/{matricula}/contato', [MatriculaController::class, 'contato'])->whereNumber('matricula')->name('matriculas.contato');
    Route::put('matriculas/{matricula}/leitor', [MatriculaController::class, 'idExterno'])->whereNumber('matricula')->name('matriculas.leitor');
    Route::post('matriculas/{matricula}/suspender', [MatriculaController::class, 'suspender'])->whereNumber('matricula')->name('matriculas.suspender');
    Route::post('matriculas/{matricula}/reativar', [MatriculaController::class, 'reativar'])->whereNumber('matricula')->name('matriculas.reativar');
    Route::post('matriculas/{matricula}/renovar', [MatriculaController::class, 'renovar'])->whereNumber('matricula')->name('matriculas.renovar');
    Route::post('matriculas/{matricula}/cancelar', [MatriculaController::class, 'cancelar'])->whereNumber('matricula')->name('matriculas.cancelar');
});

// Só em desenvolvimento local, e só pelo endereço local (127.0.0.1 ou localhost, nunca por túnel): entra como o dono da primeira academia, sem passar pelo Uwata. Não existe em produção nem nos testes.
if (app()->environment('local') && config('app.debug')) {
    Route::get('/dev/entrar', function (Request $request) {
        // Com um túnel público o app fica visível na internet: só vale pelo endereço local.
        abort_unless(in_array($request->getHost(), ['127.0.0.1', 'localhost'], true), 404);
        $dono = app(Tenant::class)->executarSemEscopo(fn () => User::query()->whereHas('academias', fn ($q) => $q->where('academia_usuarios.papel', 'dono'))->orderBy('id')->first());
        abort_if($dono === null, 404, 'Nenhum dono de academia no banco local.');
        // Dono sem autenticador cai na ativação obrigatória (D23); no banco local, a entrada de desenvolvimento já o leva pronto.
        if ($dono->two_factor_secret === null) {
            $dono->forceFill(['two_factor_secret' => Totp::novoSegredo()])->save();
        }
        Auth::login($dono);
        $academia = $dono->academias()->firstOrFail();

        return redirect()->route('academia.painel.index', $academia);
    })->name('dev.entrar');
}
