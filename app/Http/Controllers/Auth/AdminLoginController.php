<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login próprio da equipe do Uwata (D22): e-mail, senha e código do autenticador. Só super-admin com senha e segundo
 * fator definidos entra. Qualquer falha dá a mesma mensagem, para não revelar se o e-mail existe.
 */
class AdminLoginController extends Controller
{
    private const MAX_TENTATIVAS = 5;

    public function create(): View
    {
        return view('auth.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'codigo' => ['required', 'string', 'max:20'],
        ]);

        $chave = 'admin-login:'.mb_strtolower($dados['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($chave, self::MAX_TENTATIVAS)) {
            throw ValidationException::withMessages(['email' => 'Muitas tentativas. Aguarde '.RateLimiter::availableIn($chave).' segundos.']);
        }

        $usuario = User::query()->where('email', $dados['email'])->first();

        if (! $this->confere($usuario, $dados['password'], $dados['codigo'])) {
            RateLimiter::hit($chave, 300);

            throw ValidationException::withMessages(['email' => 'Dados de acesso inválidos.']);
        }

        RateLimiter::clear($chave);
        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('admin.academias.index');
    }

    /** Sempre confere a senha (mesmo sem usuário) para o tempo de resposta não revelar se o e-mail existe. */
    private function confere(?User $usuario, string $senha, string $codigo): bool
    {
        $senhaOk = Hash::check($senha, $usuario->password ?? Hash::make(Str::random(24)));

        if (! $senhaOk || $usuario === null || ! $usuario->is_super_admin || $usuario->password === null || $usuario->two_factor_secret === null) {
            return false;
        }

        $passo = Totp::verificar((string) $usuario->two_factor_secret, $codigo);

        // Cada código vale uma vez só: um código visto (ou espiado) não entra de novo.
        return $passo !== null && Cache::add('totp-usado:'.$usuario->id.':'.$passo, true, 120);
    }
}
