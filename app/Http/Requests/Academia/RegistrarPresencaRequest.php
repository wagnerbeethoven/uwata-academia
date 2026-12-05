<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Models\Academia;
use App\Models\Presenca;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarPresencaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Presenca::class) ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        // `exists` consulta pelo query builder, sem o escopo do model: o filtro por academia é explícito aqui.
        $academia = $this->route('academia');
        $academiaId = $academia instanceof Academia ? $academia->id : 0;

        return [
            'matricula_id' => ['required', 'integer', Rule::exists('matriculas', 'id')->where('academia_id', $academiaId)],
            'filial_id' => ['required', 'integer', Rule::exists('filiais', 'id')->where('academia_id', $academiaId)->whereNull('deleted_at')],
        ];
    }
}
