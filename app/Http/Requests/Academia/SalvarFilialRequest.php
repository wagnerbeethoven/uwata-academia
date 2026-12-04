<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Models\Filial;
use Illuminate\Foundation\Http\FormRequest;

class SalvarFilialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $filial = $this->route('filial');

        return $filial instanceof Filial
            ? ($this->user()?->can('update', $filial) ?? false)
            : ($this->user()?->can('create', Filial::class) ?? false);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'endereco' => ['nullable', 'string', 'max:255'],
        ];
    }
}
