<?php

namespace App\Http\Requests\Api\V1;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ControlDeudaUsuariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('control_deuda'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string|Closure>
     */
    public function rules(): array
    {
        return [
            'user_ids' => ['present', 'array'],
            'user_ids.*' => [
                'integer', 'distinct', Rule::exists('users', 'id')->whereNull('deleted_at'),
                fn (string $atributo, mixed $valor, Closure $falla) => User::find($valor)?->hasRole('admin_institucion', 'api')
                    ?: $falla('Solo se pueden asignar usuarios con el rol admin_institucion.'),
            ],
        ];
    }
}
