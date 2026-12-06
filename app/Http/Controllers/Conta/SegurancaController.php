<?php

declare(strict_types=1);

namespace App\Http\Controllers\Conta;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SegundoFator;
use App\Support\QrCode;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Ativação do autenticador (D23). O segredo novo fica na sessão e só vai para o banco depois que a pessoa prova que o
 * aplicativo gera o código certo; assim um cadastro pela metade não tranca ninguém para fora.
 */
class SegurancaController extends Controller
{
    private const SESSAO = 'segundo_fator_novo';

    public function show(Request $request): View
    {
        /** @var User $usuario */
        $usuario = $request->user();

        if ($usuario->two_factor_secret !== null) {
            return view('conta.seguranca', ['ativo' => true, 'obrigatorio' => false, 'segredo' => null, 'uri' => null, 'qr' => null, 'volta' => $usuario->paginaInicial()]);
        }

        $segredo = $request->session()->get(self::SESSAO);
        if (! is_string($segredo)) {
            $segredo = Totp::novoSegredo();
            $request->session()->put(self::SESSAO, $segredo);
        }

        return view('conta.seguranca', [
            'ativo' => false,
            'obrigatorio' => $usuario->precisaDeSegundoFator(),
            'segredo' => trim(chunk_split($segredo, 4, ' ')),
            'uri' => $uri = Totp::uri($segredo, $usuario->email, (string) config('app.name')),
            'qr' => QrCode::svg($uri, 192),
            'volta' => $usuario->paginaInicial(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate(['codigo' => ['required', 'string', 'max:20']]);
        /** @var User $usuario */
        $usuario = $request->user();
        $segredo = $request->session()->get(self::SESSAO);

        if ($usuario->two_factor_secret !== null || ! is_string($segredo)) {
            return to_route('conta.seguranca');
        }

        // Confere com o segredo novo, ainda fora do banco.
        $candidato = (new User)->forceFill(['id' => $usuario->id, 'two_factor_secret' => $segredo]);
        if (! SegundoFator::conferir($candidato, $dados['codigo'])) {
            throw ValidationException::withMessages(['codigo' => 'Esse código não confere. Confira a hora do celular e tente o código novo.']);
        }

        $usuario->forceFill(['two_factor_secret' => $segredo])->save();
        $request->session()->forget(self::SESSAO);

        return redirect()->to($usuario->paginaInicial() ?? route('home'))->with('status', 'Autenticador ativado. Nas próximas entradas, o código será pedido.');
    }
}
