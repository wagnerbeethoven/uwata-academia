<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Integrations\Uwata\UwataOAuth;
use App\Models\User;
use App\Services\SegundoFator;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Entrada única (D25) de quem trabalha na academia e da equipe do Uwata: e-mail e senha locais (o botão do Uwata fica na mesma tela); com autenticador ativo, pede o código em seguida.
 * Qualquer falha da senha dá a mesma mensagem, para não revelar se o e-mail existe.
 */
class LoginController extends Controller
{
    private const MAX_TENTATIVAS = 5;

    public const SESSAO_PENDENTE = 'login_segundo_fator';

    public function create(): View
    {
        return view('auth.login', ['uwataConfigurado' => UwataOAuth::configurado()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $chave = 'login:'.mb_strtolower($dados['email']).'|'.$request->ip();
        $this->limitar($chave);

        $usuario = User::query()->whereRaw('lower(email) = ?', [mb_strtolower($dados['email'])])->first();

        if (! $this->senhaConfere($usuario, $dados['password'])) {
            RateLimiter::hit($chave, 300);

            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        /** @var User $usuario */
        if ($usuario->two_factor_secret !== null) {
            $request->session()->put(self::SESSAO_PENDENTE, ['id' => $usuario->id, 'ate' => time() + 300]);

            return to_route('login.codigo');
        }

        // A equipe do Uwata só entra por senha com o segundo fator definido pelo servidor (D22).
        if ($usuario->is_super_admin) {
            RateLimiter::hit($chave, 300);

            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        RateLimiter::clear($chave);

        return $this->entrar($request, $usuario);
    }

    public function codigo(Request $request): View|RedirectResponse
    {
        $usuario = $this->pendente($request);
        if ($usuario === null) {
            return to_route('login');
        }

        // Só em desenvolvimento local: mostra o código do momento para não depender de aplicativo no celular.
        $codigoLocal = app()->isLocal() && config('app.debug') && $usuario->two_factor_secret !== null ? Totp::codigo($usuario->two_factor_secret) : null;

        return view('auth.login-codigo', ['codigoLocal' => $codigoLocal]);
    }

    public function verificarCodigo(Request $request): RedirectResponse
    {
        $dados = $request->validate(['codigo' => ['required', 'string', 'max:20']]);
        $usuario = $this->pendente($request);
        if ($usuario === null) {
            return to_route('login')->with('error', 'Sua tentativa de entrar expirou. Comece de novo.');
        }

        $chave = 'login-codigo:'.$usuario->id.'|'.$request->ip();
        $this->limitar($chave, 'codigo');

        if (! SegundoFator::conferir($usuario, $dados['codigo'])) {
            RateLimiter::hit($chave, 300);

            throw ValidationException::withMessages(['codigo' => 'Código inválido ou já usado.']);
        }

        RateLimiter::clear($chave);
        $request->session()->forget(self::SESSAO_PENDENTE);

        return $this->entrar($request, $usuario);
    }

    private function entrar(Request $request, User $usuario): RedirectResponse
    {
        $destino = $usuario->paginaInicial();
        if ($destino === null) {
            throw ValidationException::withMessages(['email' => 'Sua conta ainda não tem acesso a nenhuma academia. Peça um convite ao dono.']);
        }

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->intended($destino);
    }

    private function pendente(Request $request): ?User
    {
        $pendente = $request->session()->get(self::SESSAO_PENDENTE);
        if (! is_array($pendente) || ($pendente['ate'] ?? 0) < time()) {
            return null;
        }

        return User::query()->whereKey((int) ($pendente['id'] ?? 0))->first();
    }

    private function limitar(string $chave, string $campo = 'email'): void
    {
        if (RateLimiter::tooManyAttempts($chave, self::MAX_TENTATIVAS)) {
            throw ValidationException::withMessages([$campo => 'Muitas tentativas. Aguarde '.RateLimiter::availableIn($chave).' segundos.']);
        }
    }

    /** Sempre confere a senha (mesmo sem usuário) para o tempo de resposta não revelar se o e-mail existe. */
    private function senhaConfere(?User $usuario, string $senha): bool
    {
        $confere = Hash::check($senha, $usuario->password ?? Hash::make(Str::random(24)));

        return $confere && $usuario !== null && $usuario->password !== null;
    }
}
