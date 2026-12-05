<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Models\Academia;
use App\Models\Matricula;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CriarMatriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Matricula::class) ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        // `exists` consulta pelo query builder, sem o escopo do model: o filtro por academia é explícito aqui.
        $academia = $this->route('academia');
        $academiaId = $academia instanceof Academia ? $academia->id : 0;

        return [
            'email_aluno' => ['required', 'email', 'max:255'],
            'plano_id' => ['required', 'integer', Rule::exists('planos', 'id')->where('academia_id', $academiaId)->whereNull('deleted_at')],
            'filial_id' => ['required', 'integer', Rule::exists('filiais', 'id')->where('academia_id', $academiaId)->whereNull('deleted_at')],
            'telefone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\s-]{8,20}$/'],
            'inicio' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
