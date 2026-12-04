<?php

namespace Database\Factories;

use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Matricula> */
class MatriculaFactory extends Factory
{
    public function definition(): array
    {
        $academia = Academia::factory();

        return [
            'academia_id' => $academia,
            'filial_id' => Filial::factory()->state(['academia_id' => $academia]),
            'plano_id' => Plano::factory()->state(['academia_id' => $academia]),
            'uwata_user_id' => fake()->unique()->numberBetween(1, 999999),
            'status' => MatriculaStatus::Ativa,
            'inicio' => now()->toDateString(),
            'preco_centavos' => 12990,
        ];
    }
}
