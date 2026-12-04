<?php

namespace Database\Factories;

use App\Enums\CicloPlano;
use App\Enums\PlanoStatus;
use App\Models\Academia;
use App\Models\Plano;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plano> */
class PlanoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academia_id' => Academia::factory(),
            'nome' => 'Plano '.fake()->word(),
            'preco_centavos' => 12990,
            'ciclo' => CicloPlano::Mensal,
            'status' => PlanoStatus::Ativo,
        ];
    }
}
