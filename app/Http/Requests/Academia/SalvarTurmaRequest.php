<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Enums\DiaDaSemana;
use App\Models\Filial;
use App\Models\Turma;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarTurmaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $turma = $this->route('turma');

        return $turma instanceof Turma
            ? ($this->user()?->can('update', $turma) ?? false)
            : ($this->user()?->can('create', Turma::class) ?? false);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'filial_id' => ['required', 'integer', Rule::exists(Filial::class, 'id')->where('academia_id', app(Tenant::class)->id())],
            'dia_semana' => ['required', Rule::enum(DiaDaSemana::class)],
            'inicio' => ['required', 'date_format:H:i'],
            'fim' => ['required', 'date_format:H:i', 'after:inicio'],
            'capacidade' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['fim.after' => 'O fim precisa ser depois do início.', 'capacidade.min' => 'A turma precisa ter ao menos 1 vaga.'];
    }
}
