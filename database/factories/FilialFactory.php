<?php

namespace Database\Factories;

use App\Models\Academia;
use App\Models\Filial;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Filial> */
class FilialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academia_id' => Academia::factory(),
            'nome' => 'Unidade '.fake()->streetName(),
            'ativa' => true,
        ];
    }
}
