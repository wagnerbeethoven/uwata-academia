<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Enums\CicloPlano;
use App\Models\Plano;
use App\Support\Dinheiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarPlanoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $plano = $this->route('plano');

        return $plano instanceof Plano
            ? ($this->user()?->can('update', $plano) ?? false)
            : ($this->user()?->can('create', Plano::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        // "129,90" vira 12990 centavos; texto inválido vira null e cai na regra "required".
        $this->merge(['preco_centavos' => Dinheiro::paraCentavos($this->input('preco'))]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'preco_centavos' => ['required', 'integer', 'min:1', 'max:99999999'],
            'ciclo' => ['required', Rule::enum(CicloPlano::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['preco_centavos.required' => 'Informe o preço no formato 129,90.', 'preco_centavos.min' => 'O preço precisa ser maior que zero.'];
    }
}
