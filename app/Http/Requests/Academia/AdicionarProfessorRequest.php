<?php

declare(strict_types=1);

namespace App\Http\Requests\Academia;

use App\Models\Professor;
use Illuminate\Foundation\Http\FormRequest;

class AdicionarProfessorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Professor::class) ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['email_professor' => ['required', 'email', 'max:255']];
    }
}
