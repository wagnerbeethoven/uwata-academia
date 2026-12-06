<?php

namespace Database\Factories;

use App\Enums\DiaDaSemana;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Turma;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Turma> */
class TurmaFactory extends Factory
{
    public function definition(): array
    {
        $academia = Academia::factory()->create();

        return [
            'academia_id' => $academia->id,
            'filial_id' => Filial::factory()->state(['academia_id' => $academia->id]),
            'nome' => 'Spinning',
            'dia_semana' => DiaDaSemana::Segunda,
            'inicio' => '07:00',
            'fim' => '08:00',
            'capacidade' => 2,
            'ativa' => true,
        ];
    }
}
