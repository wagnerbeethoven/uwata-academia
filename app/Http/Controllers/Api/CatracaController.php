<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\MatriculaStatus;
use App\Http\Controllers\Controller;
use App\Models\Filial;
use App\Models\Matricula;
use App\Services\Carteirinha;
use App\Services\Catraca;
use App\Services\GerirPresenca;
use App\Support\Tenancy\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Validação de entrada para catraca de qualquer fabricante (#28). A catraca (ou o software dela) manda o código lido da
 * carteirinha com a chave da academia; a resposta diz se libera. Sem sessão e sem CSRF: a credencial é a chave.
 *
 * POST /catraca/entrada  Authorization: Bearer cat_...   {"codigo": "UA1....", "filial_id": 3}
 * Leitor facial: no lugar de "codigo", {"id_externo": "123", "filial_id": 3}, o número do aluno cadastrado no equipamento.
 */
class CatracaController extends Controller
{
    public function entrada(Request $request, Catraca $catraca, Carteirinha $carteirinha, GerirPresenca $presencas, Tenant $tenant): JsonResponse
    {
        $academia = $catraca->academiaDaChave($request->bearerToken());
        if ($academia === null) {
            return response()->json(['liberado' => false, 'motivo' => 'chave inválida'], 401);
        }

        $tenant->definir($academia->id);

        $codigo = $request->input('codigo');
        $idExterno = $request->input('id_externo');
        $filialId = $request->input('filial_id');
        if ((! is_string($codigo) && ! (is_string($idExterno) || is_int($idExterno))) || ! is_numeric($filialId)) {
            return response()->json(['liberado' => false, 'motivo' => 'informe codigo (QR) ou id_externo (leitor facial) e filial_id'], 422);
        }

        $filial = Filial::query()->whereKey((int) $filialId)->first();
        if ($filial === null || ! $filial->ativa) {
            return response()->json(['liberado' => false, 'motivo' => 'filial desconhecida ou desativada'], 422);
        }

        // QR da carteirinha ou número cadastrado no leitor facial: os dois chegam à mesma matrícula e à mesma regra.
        $matricula = is_string($codigo)
            ? $carteirinha->resolver($codigo)
            : Matricula::query()->with('filial')->where('id_externo', (string) $idExterno)->first();
        if ($matricula === null) {
            return response()->json(['liberado' => false, 'motivo' => is_string($codigo) ? 'carteirinha não reconhecida' : 'pessoa não cadastrada'], 403);
        }

        $nome = $matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id;
        $atraso = $matricula->emAtraso();

        // Quem já entrou há pouco passa de novo sem duplicar a presença (catraca de entrada e saída, toque duplo).
        if ($matricula->status === MatriculaStatus::Ativa && ! $matricula->inicio->isFuture() && $presencas->repetida($matricula->id, $filial->id)) {
            return response()->json(['liberado' => true, 'aluno' => $nome, 'atraso' => $atraso, 'repetida' => true]);
        }

        try {
            $presencas->registrar(null, $matricula->id, $filial->id);
        } catch (ValidationException $e) {
            return response()->json(['liberado' => false, 'aluno' => $nome, 'motivo' => (string) collect($e->errors())->flatten()->first()], 403);
        }

        // A mensalidade em atraso não barra a entrada (decisão da academia, ver #28); a catraca recebe o aviso para mostrar.
        return response()->json(['liberado' => true, 'aluno' => $nome, 'atraso' => $atraso, 'repetida' => false]);
    }
}
