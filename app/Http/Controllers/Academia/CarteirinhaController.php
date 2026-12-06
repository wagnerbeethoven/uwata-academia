<?php

declare(strict_types=1);

namespace App\Http\Controllers\Academia;

use App\Http\Controllers\Controller;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Presenca;
use App\Services\Carteirinha;
use App\Services\GerirPresenca;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Carteirinha com QR do aluno e a leitura dela na recepção (#33). */
class CarteirinhaController extends Controller
{
    public function show(Academia $academia, Matricula $matricula, Carteirinha $carteirinha): View
    {
        Gate::authorize('view', $matricula);

        return view('academia.carteirinha.show', ['academia' => $academia, 'matricula' => $matricula, 'qr' => QrCode::svg($carteirinha->codigo($matricula), 240)]);
    }

    public function leitor(Academia $academia): View
    {
        Gate::authorize('create', Presenca::class);

        return view('academia.carteirinha.leitor', ['academia' => $academia, 'filiais' => Filial::query()->where('ativa', true)->orderBy('nome')->get()]);
    }

    public function ler(Request $request, Academia $academia, Carteirinha $carteirinha, GerirPresenca $presencas): RedirectResponse
    {
        Gate::authorize('create', Presenca::class);
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:80'],
            'filial_id' => ['required', 'integer', Rule::exists('filiais', 'id')->where('academia_id', $academia->id)->whereNull('deleted_at')],
        ]);

        $matricula = $carteirinha->resolver($dados['codigo']);
        if ($matricula === null) {
            throw ValidationException::withMessages(['codigo' => 'Carteirinha não reconhecida. Confira se é a carteirinha desta academia.']);
        }

        try {
            $presencas->registrar($request->user(), $matricula->id, (int) $dados['filial_id']);
        } catch (ValidationException $e) {
            // O serviço fala em matrícula/filial; na leitura o campo visível é o código.
            throw ValidationException::withMessages(['codigo' => collect($e->errors())->flatten()->first()]);
        }

        $nome = $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id;
        $atraso = $matricula->emAtraso();

        return to_route('academia.carteirinha.leitor', $academia)
            ->with('status', $atraso ? "Entrada de {$nome} registrada. Atenção: mensalidade em atraso." : "Entrada de {$nome} registrada.")
            ->with('atraso', $atraso)
            ->withInput(['filial_id' => $dados['filial_id']]);
    }
}
