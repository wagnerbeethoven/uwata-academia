<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AceitarConvite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Página pública do convite de equipe (D23). O token é o único segredo; convite inválido, vencido ou usado dá 404. */
class ConviteController extends Controller
{
    public function mostrar(string $token): View
    {
        $convite = AceitarConvite::achar($token);
        abort_if($convite === null, 404);

        return view('auth.convite', [
            'convite' => $convite,
            'token' => $token,
            'contaExistente' => AceitarConvite::contaExistente($convite) !== null,
        ]);
    }

    public function aceitar(Request $request, string $token, AceitarConvite $aceitar): RedirectResponse
    {
        $convite = AceitarConvite::achar($token);
        abort_if($convite === null, 404);

        // Aceitar com o Uwata (D25): sem senha aqui; o vínculo vem do e-mail verificado na entrada.
        if ($request->input('via') === 'uwata') {
            $aceitar->executar($convite, null, null, comUwata: true);

            return to_route('login.uwata');
        }

        $existente = AceitarConvite::contaExistente($convite) !== null;
        $dados = $existente ? [] : $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)],
        ]);

        [$usuario, $senhaDefinida] = $aceitar->executar($convite, $dados['name'] ?? null, $dados['password'] ?? null);

        if (! $senhaDefinida) {
            return to_route('login')->with('status', 'Pronto: você entrou para a equipe. Entre com a sua senha.');
        }

        Auth::login($usuario);
        $request->session()->regenerate();

        return to_route('academia.painel.index', $convite->academia);
    }
}
