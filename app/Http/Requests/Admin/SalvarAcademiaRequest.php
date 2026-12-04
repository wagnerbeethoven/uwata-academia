<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Academia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarAcademiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $academia = $this->route('academia');

        return $academia instanceof Academia
            ? ($this->user()?->can('update', $academia) ?? false)
            : ($this->user()?->can('create', Academia::class) ?? false);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $academia = $this->route('academia');
        $regras = [
            'nome' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:80', 'alpha_dash', Rule::unique('academias', 'slug')->ignore($academia instanceof Academia ? $academia->id : null)],
            'documento' => ['nullable', 'string', 'max:18'],
            'cor_primaria' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];

        if (! $academia instanceof Academia) {
            $regras['email_dono'] = ['required', 'email', 'max:255'];
        }

        return $regras;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.unique' => 'Já existe uma academia com esse endereço.',
            'cor_primaria.regex' => 'Use uma cor no formato #RRGGBB.',
        ];
    }
}
