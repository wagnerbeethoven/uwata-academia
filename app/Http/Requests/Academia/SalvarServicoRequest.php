<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Models\Servico;
use Illuminate\Foundation\Http\FormRequest;

class SalvarServicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $servico = $this->route('servico');

        return $servico instanceof Servico
            ? ($this->user()?->can('update', $servico) ?? false)
            : ($this->user()?->can('create', Servico::class) ?? false);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['nome' => ['required', 'string', 'max:120']];
    }
}
