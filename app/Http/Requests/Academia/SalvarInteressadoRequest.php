<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Enums\OrigemDoInteressado;
use App\Models\Filial;
use App\Models\Interessado;
use App\Models\Matricula;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarInteressadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $interessado = $this->route('interessado');

        return $interessado instanceof Interessado
            ? ($this->user()?->can('update', $interessado) ?? false)
            : ($this->user()?->can('create', Interessado::class) ?? false);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\s-]{8,20}$/', 'required_without:email'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'required_without:telefone'],
            'origem' => ['required', Rule::enum(OrigemDoInteressado::class)],
            'filial_id' => ['nullable', 'integer', Rule::exists(Filial::class, 'id')->where('academia_id', app(Tenant::class)->id())],
            'observacao' => ['nullable', 'string', 'max:1000'],
            'indicado_por_matricula_id' => ['nullable', 'integer', Rule::exists(Matricula::class, 'id')->where('academia_id', app(Tenant::class)->id())],
        ];
    }

    public function messages(): array
    {
        return ['telefone.required_without' => 'Informe o WhatsApp ou o e-mail para poder chamar a pessoa.', 'email.required_without' => 'Informe o WhatsApp ou o e-mail para poder chamar a pessoa.'];
    }
}
