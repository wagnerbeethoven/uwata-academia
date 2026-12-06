<?php

use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;

/*
 * Toda rota exige autenticação ou está nesta lista explícita de públicas. Rota nova sem `auth` falha
 * aqui até alguém decidir, por escrito, que ela é pública. Policy por recurso entra com cada módulo
 * (M01 em diante) como teste próprio; este guarda só o nível da rota.
 */

/** Nome da rota => motivo de ser pública. */
const PUBLIC_ROUTES = [
    'home' => 'página inicial',
    'login' => 'tela de entrada (e-mail e senha)',
    'login.store' => 'entrada por senha: mesma mensagem para qualquer falha, limite de tentativas; com autenticador, segue para o código',
    'login.codigo' => 'tela do código do autenticador (só com a senha já conferida na sessão)',
    'login.codigo.store' => 'confere o código do autenticador: uso único, limite de tentativas',
    'senha.pedir' => 'tela de esqueci a senha',
    'senha.enviar' => 'pedido do link de nova senha: mesma resposta exista a conta ou não, limite de taxa',
    'senha.redefinir' => 'tela de nova senha (token do e-mail)',
    'senha.salvar' => 'grava a nova senha: token de uso único com validade, limite de taxa',
    'login.uwata' => 'inicia o login com o Uwata',
    'login.uwata.retorno' => 'retorno do login com o Uwata (valida state e code)',
    'convite.mostrar' => 'página do convite de equipe (token do e-mail; 404 se inválido, vencido ou usado)',
    'convite.aceitar' => 'aceite do convite: define a senha, token de uso único, limite de taxa',
    'admin.entrar' => 'endereço antigo da entrada da equipe: só redireciona para a tela única (D25)',
    'webhooks.pagamento' => 'aviso do gateway de pagamento (credencial do driver, 404 sem driver configurado)',
    'catraca.entrada' => 'validação de entrada da catraca (chave da academia em Bearer, guardada só como hash; 401 sem chave válida)',
];

/** Rotas de pacote e do framework (assets do Flux e do Livewire, storage local, health check): fora do guarda. */
const FRAMEWORK_URI_PREFIXES = ['flux/', 'livewire-', 'storage/'];

const FRAMEWORK_URIS = ['up'];

/** @return list<LaravelRoute> */
function productRoutes(): array
{
    return array_values(array_filter(
        Route::getRoutes()->getRoutes(),
        fn (LaravelRoute $route) => ! in_array($route->uri(), FRAMEWORK_URIS, true) && ! collect(FRAMEWORK_URI_PREFIXES)->contains(
            fn (string $prefix) => str_starts_with($route->uri(), $prefix)
        )
    ));
}

function requiresAuthentication(LaravelRoute $route): bool
{
    return collect($route->gatherMiddleware())->contains(
        fn ($middleware) => is_string($middleware) && ($middleware === 'auth' || str_starts_with($middleware, 'auth:'))
    );
}

it('requires authentication on every route that is not explicitly public', function () {
    $open = [];
    foreach (productRoutes() as $route) {
        if (! requiresAuthentication($route) && ! array_key_exists((string) $route->getName(), PUBLIC_ROUTES)) {
            $open[] = implode('|', $route->methods()).' /'.ltrim($route->uri(), '/');
        }
    }

    expect($open)->toBe([], "Rota sem auth e fora de PUBLIC_ROUTES:\n".implode("\n", $open));
});

it('keeps the public list free of routes that no longer exist', function () {
    $names = array_map(fn (LaravelRoute $route) => $route->getName(), productRoutes());

    expect(array_diff(array_keys(PUBLIC_ROUTES), $names))->toBe([]);
});

it('never lists a route that already requires authentication as public', function () {
    $listedButProtected = [];
    foreach (productRoutes() as $route) {
        if (requiresAuthentication($route) && array_key_exists((string) $route->getName(), PUBLIC_ROUTES)) {
            $listedButProtected[] = $route->getName();
        }
    }

    expect($listedButProtected)->toBe([]);
});
