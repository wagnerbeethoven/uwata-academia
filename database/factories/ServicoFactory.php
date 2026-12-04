<?php

namespace Database\Factories;

use App\Models\Academia;
use App\Models\Servico;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Servico> */
class ServicoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academia_id' => Academia::factory(),
            'nome' => 'Serviço '.fake()->word(),
            'ativo' => true,
        ];
    }
}
