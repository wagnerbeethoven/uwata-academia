<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as RegraDeSenha;
use Illuminate\View\View;

/**
 * Recuperação de senha por e-mail (D23). O pedido sempre dá a mesma resposta, exista a conta ou não. Quem veio do Uwata
 * e ainda não tem senha local também cria a primeira por aqui.
 */
class RedefinirSenhaController extends Controller
{
    public function pedir(): View
    {
        return view('auth.esqueci-senha');
    }

    public function enviar(Request $request): RedirectResponse
    {
        $dados = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        Password::sendResetLink(['email' => mb_strtolower($dados['email'])]);

        return back()->with('status', 'Se esse e-mail tem conta, enviamos o link para criar uma nova senha. Olhe também o spam.');
    }

    public function formulario(Request $request, string $token): View
    {
        return view('auth.redefinir-senha', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function salvar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', RegraDeSenha::min(12)],
        ]);

        $resultado = Password::reset(
            ['email' => mb_strtolower($dados['email']), 'password' => $dados['password'], 'password_confirmation' => $dados['password'], 'token' => $dados['token']],
            function (User $usuario, string $senha): void {
                $usuario->forceFill(['password' => $senha, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($usuario));
            },
        );

        if ($resultado !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Esse link venceu ou já foi usado. Peça um novo.']);
        }

        return to_route('login')->with('status', 'Senha criada. Entre com a nova senha.');
    }
}
