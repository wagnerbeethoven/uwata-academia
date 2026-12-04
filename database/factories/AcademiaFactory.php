<?php

namespace Database\Factories;

use App\Enums\AcademiaStatus;
use App\Models\Academia;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Academia> */
class AcademiaFactory extends Factory
{
    public function definition(): array
    {
        $nome = fake()->unique()->company();

        return [
            'nome' => $nome,
            'slug' => Str::slug($nome).'-'.fake()->unique()->numberBetween(1, 99999),
            'status' => AcademiaStatus::Ativa,
        ];
    }

    public function suspensa(): static
    {
        return $this->state(['status' => AcademiaStatus::Suspensa]);
    }
}
