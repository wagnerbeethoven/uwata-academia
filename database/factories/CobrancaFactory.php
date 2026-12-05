<?php

namespace Database\Factories;

use App\Enums\CobrancaStatus;
use App\Models\Cobranca;
use App\Models\Matricula;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cobranca> */
class CobrancaFactory extends Factory
{
    public function definition(): array
    {
        $matricula = Matricula::factory()->create();

        return [
            'academia_id' => $matricula->academia_id,
            'matricula_id' => $matricula->id,
            'competencia' => $matricula->inicio->toDateString(),
            'valor_centavos' => $matricula->preco_centavos,
            'vencimento' => $matricula->inicio->toDateString(),
            'status' => CobrancaStatus::Pendente,
        ];
    }
}
