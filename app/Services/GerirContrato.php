<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContratoStatus;
use App\Enums\FormaDeAceite;
use App\Mail\ContratoPorEmail;
use App\Models\Contrato;
use App\Models\Matricula;
use App\Models\ModeloDeContrato;
use App\Models\User;
use App\Support\ContratoPadrao;
use App\Support\Dinheiro;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Contrato de matrícula. O modelo é da academia e versionado; o contrato de cada matrícula é uma cópia preenchida e
 * congelada do modelo vigente, com hash. O aceite do aluno é registrado pela academia (papel ou recepção): o sistema
 * guarda quem registrou e quando, sem afirmar assinatura eletrônica.
 */
final class GerirContrato
{
    public function modeloAtivo(): ?ModeloDeContrato
    {
        return ModeloDeContrato::query()->where('ativo', true)->orderByDesc('versao')->first();
    }

    /** Salva uma nova versão e aposenta a anterior. Contratos já gerados seguem com o texto que tinham. */
    public function salvarModelo(User $ator, string $titulo, string $corpo): ModeloDeContrato
    {
        $desconhecidas = $this->variaveisDesconhecidas($corpo.' '.$titulo);
        if ($desconhecidas !== []) {
            throw ValidationException::withMessages(['corpo' => 'Variável desconhecida: '.implode(', ', array_map(fn (string $v) => '{{'.$v.'}}', $desconhecidas)).'. Use só as listadas ao lado.']);
        }

        return DB::transaction(function () use ($ator, $titulo, $corpo): ModeloDeContrato {
            $ultima = (int) ModeloDeContrato::query()->max('versao');
            ModeloDeContrato::query()->where('ativo', true)->update(['ativo' => false]);

            $modelo = ModeloDeContrato::query()->create([
                'versao' => $ultima + 1,
                'titulo' => trim($titulo),
                'corpo' => str_replace("\r\n", "\n", trim($corpo)),
                'ativo' => true,
                'criado_por' => $ator->id,
            ]);
            Auditoria::registrar($ator, 'contrato.modelo_salvo', $modelo, ['versao' => $modelo->versao]);

            return $modelo;
        });
    }

    /** Gera o contrato da matrícula com o modelo vigente. Quem já tem contrato recebe o mesmo; sem modelo, devolve null. */
    public function gerar(?User $ator, Matricula $matricula): ?Contrato
    {
        $existente = Contrato::query()->where('matricula_id', $matricula->id)->first();
        if ($existente !== null) {
            return $existente;
        }

        $modelo = $this->modeloAtivo();
        if ($modelo === null) {
            return null;
        }

        $titulo = $this->preencher($modelo->titulo, $matricula);
        $corpo = $this->preencher($modelo->corpo, $matricula);

        $contrato = Contrato::query()->create([
            'matricula_id' => $matricula->id,
            'modelo_id' => $modelo->id,
            'versao_modelo' => $modelo->versao,
            'titulo' => $titulo,
            'corpo' => $corpo,
            'hash' => Contrato::hashDe($titulo, $corpo),
            'status' => ContratoStatus::Pendente,
            'registrado_por' => null,
        ]);
        Auditoria::registrar($ator, 'contrato.gerado', $contrato, ['matricula_id' => $matricula->id, 'versao_modelo' => $modelo->versao]);

        return $contrato;
    }

    public function registrarAceite(User $ator, Contrato $contrato, FormaDeAceite $forma): Contrato
    {
        if ($contrato->status !== ContratoStatus::Pendente) {
            throw ValidationException::withMessages(['contrato' => 'Esse contrato já foi assinado.']);
        }
        if (! $contrato->integro()) {
            throw ValidationException::withMessages(['contrato' => 'O texto deste contrato não confere com o código gravado. Chame o suporte antes de assinar.']);
        }

        $contrato->update(['status' => ContratoStatus::Assinado, 'assinado_em' => now(), 'forma_aceite' => $forma, 'registrado_por' => $ator->id]);
        Auditoria::registrar($ator, 'contrato.assinado', $contrato, ['forma' => $forma->value]);

        return $contrato;
    }

    /** Manda o contrato ao e-mail guardado na matrícula. Sem e-mail, avisa em vez de falhar calado. */
    public function enviarPorEmail(User $ator, Contrato $contrato): void
    {
        $matricula = $contrato->matricula()->firstOrFail();
        if (! filled($matricula->email)) {
            throw ValidationException::withMessages(['contrato' => 'Esta matrícula não tem e-mail do aluno. Informe o e-mail na matrícula e envie de novo.']);
        }
        if (! $contrato->integro()) {
            throw ValidationException::withMessages(['contrato' => 'O texto deste contrato não confere com o código gravado. Chame o suporte antes de enviar.']);
        }

        Mail::to((string) $matricula->email)->send(new ContratoPorEmail($contrato->loadMissing('academia')));
        $contrato->update(['enviado_em' => now()]);
        Auditoria::registrar($ator, 'contrato.enviado', $contrato);
    }

    /** Troca {{variavel}} pelos dados da matrícula. O que não é variável conhecida fica como está. */
    public function preencher(string $texto, Matricula $matricula): string
    {
        $matricula->loadMissing(['plano', 'filial', 'academia']);

        $valores = [
            'aluno' => (string) ($matricula->aluno_nome ?? 'Aluno #'.$matricula->uwata_user_id),
            'academia' => (string) $matricula->academia->nome,
            'cnpj' => (string) ($matricula->academia->documento ?? 'não informado'),
            'filial' => (string) $matricula->filial?->nome,
            'plano' => (string) $matricula->plano?->nome,
            'ciclo' => $matricula->plano === null ? '' : mb_strtolower($matricula->plano->ciclo->rotulo()),
            'valor' => Dinheiro::formatar($matricula->preco_centavos),
            'inicio' => $matricula->inicio->format('d/m/Y'),
            'fim' => $matricula->fim?->format('d/m/Y') ?? 'sem data final',
        ];

        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn (array $m): string => $valores[$m[1]] ?? $m[0], $texto);
    }

    /** @return list<string> */
    private function variaveisDesconhecidas(string $texto): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z_]+)\s*\}\}/', $texto, $m);

        return array_values(array_unique(array_filter($m[1], fn (string $v): bool => ! array_key_exists($v, ContratoPadrao::VARIAVEIS))));
    }
}
