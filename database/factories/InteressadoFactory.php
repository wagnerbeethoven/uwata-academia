<?php

namespace Database\Factories;

use App\Enums\InteressadoStatus;
use App\Enums\OrigemDoInteressado;
use App\Models\Academia;
use App\Models\Interessado;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Interessado> */
class InteressadoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academia_id' => Academia::factory(),
            'nome' => fake()->name(),
            'telefone' => '11912345678',
            'origem' => OrigemDoInteressado::Instagram,
            'status' => InteressadoStatus::Novo,
        ];
    }
}
