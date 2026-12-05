<?php

namespace Database\Factories;

use App\Models\Matricula;
use App\Models\Presenca;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Presenca> */
class PresencaFactory extends Factory
{
    public function definition(): array
    {
        $matricula = Matricula::factory()->create();

        return [
            'academia_id' => $matricula->academia_id,
            'filial_id' => $matricula->filial_id,
            'matricula_id' => $matricula->id,
            'uwata_user_id' => $matricula->uwata_user_id,
            'entrada_em' => now(),
        ];
    }
}
