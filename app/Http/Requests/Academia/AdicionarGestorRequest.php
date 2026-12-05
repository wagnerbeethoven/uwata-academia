<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Enums\PapelNaAcademia;
use App\Models\Academia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Convite de equipe: e-mail e papel (gestor ou recepção). O dono não se convida por aqui. */
class AdicionarGestorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $academia = $this->route('academia');

        return $academia instanceof Academia && ($this->user()?->can('configurar', $academia) ?? false);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'email_convite' => ['required', 'email', 'max:255'],
            'papel' => ['required', Rule::in([PapelNaAcademia::Gestor->value, PapelNaAcademia::Recepcao->value])],
        ];
    }
}
