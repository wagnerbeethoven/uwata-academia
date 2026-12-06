<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Models\Academia;
use Illuminate\Foundation\Http\FormRequest;

class SalvarConfiguracoesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $academia = $this->route('academia');

        return $academia instanceof Academia && ($this->user()?->can('configurar', $academia) ?? false);
    }

    /** Caixa de seleção desmarcada não vem no formulário: vale como desligado. */
    protected function prepareForValidation(): void
    {
        $this->merge(['avisos_por_email' => $this->boolean('avisos_por_email')]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'documento' => ['nullable', 'string', 'max:18'],
            'cor_primaria' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avisos_por_email' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['cor_primaria.regex' => 'Use uma cor no formato #RRGGBB.'];
    }
}
