<?php

namespace Database\Factories;

use App\Models\Academia;
use App\Models\Professor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Professor> */
class ProfessorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academia_id' => Academia::factory(),
            'uwata_user_id' => fake()->unique()->numberBetween(1, 999999),
            'nome' => fake()->name(),
            'ativo' => true,
        ];
    }
}
