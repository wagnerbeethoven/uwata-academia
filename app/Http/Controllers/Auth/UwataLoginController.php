<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Integrations\Uwata\OAuthIdentity;
use App\Integrations\Uwata\UwataOAuth;
use App\Integrations\Uwata\UwataUnavailable;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Login com o Uwata (D8, botão na tela única da D25). Quem não tem acesso local (super-admin ou membro de academia) é barrado, sem criar conta. */
class UwataLoginController extends Controller
{
    private const SESSION_KEY = 'uwata_oauth';

    public function redirect(Request $request): RedirectResponse
    {
        try {
            $oauth = app(UwataOAuth::class);
        } catch (UwataUnavailable) {
            return to_route('login')->with('error', 'O login com o Uwata não está disponível agora.');
        }

        $state = Str::random(40);
        $verifier = UwataOAuth::newVerifier();
        $request->session()->put(self::SESSION_KEY, ['state' => $state, 'verifier' => $verifier]);

        return redirect()->away($oauth->authorizationUrl(route('login.uwata.retorno'), $state, $verifier));
    }

    public function callback(Request $request): RedirectResponse
    {
        // Uso único: o par state/verifier sai da sessão antes de qualquer validação.
        $saved = $request->session()->pull(self::SESSION_KEY);
        $state = $request->query('state');
        $code = $request->query('code');

        if (! is_array($saved) || ! is_string($state) || ! hash_equals((string) $saved['state'], $state)) {
            return $this->denied('Sua tentativa de entrar expirou. Tente de novo.');
        }
        if (! is_string($code) || $code === '' || $request->query('error') !== null) {
            return $this->denied('A entrada foi cancelada. Tente de novo quando quiser.');
        }

        try {
            $identity = app(UwataOAuth::class)->identity($code, (string) $saved['verifier'], route('login.uwata.retorno'));
        } catch (UwataUnavailable) {
            return $this->denied('Não foi possível falar com o Uwata agora. Tente de novo em instantes.');
        }

        if ($identity === null || ! $identity->emailVerified) {
            return $this->denied('Não foi possível confirmar sua conta no Uwata.');
        }

        $user = $this->usuarioDe($identity);
        $temAcesso = $user !== null && ($user->is_super_admin || $user->academias()->exists());
        if (! $temAcesso) {
            return $this->denied('Sua conta do Uwata ainda não tem acesso a nenhuma academia.');
        }

        $user->update(['name' => $identity->name, 'email' => $identity->email]);

        // O Uwata confirma só a identidade: quem ativou o autenticador aqui ainda passa pelo código, como na senha (D25).
        if ($user->two_factor_secret !== null) {
            $request->session()->put(LoginController::SESSAO_PENDENTE, ['id' => $user->id, 'ate' => time() + 300]);

            return to_route('login.codigo');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $academia = $user->is_super_admin ? null : $user->academias()->orderBy('nome')->first();

        return redirect()->intended($academia === null ? route('admin.academias.index') : route('academia.painel.index', $academia));
    }

    /**
     * Acha a conta pelo id do Uwata. Sem vínculo ainda, liga a conta local de mesmo e-mail (já verificado no Uwata
     * pelo chamador) que nunca foi ligada a outra identidade.
     */
    private function usuarioDe(OAuthIdentity $identity): ?User
    {
        $user = User::query()->where('uwata_user_id', $identity->id)->first();
        if ($user !== null) {
            return $user;
        }

        $local = User::query()->whereRaw('lower(email) = ?', [mb_strtolower($identity->email)])->whereNull('uwata_user_id')->first();
        $local?->forceFill(['uwata_user_id' => $identity->id])->save();

        return $local;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    private function denied(string $message): RedirectResponse
    {
        return to_route('login')->with('error', $message);
    }
}
