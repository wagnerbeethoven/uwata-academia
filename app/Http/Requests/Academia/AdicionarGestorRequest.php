<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Models\Academia;
use Illuminate\Foundation\Http\FormRequest;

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
        return ['email_gestor' => ['required', 'email', 'max:255']];
    }
}
