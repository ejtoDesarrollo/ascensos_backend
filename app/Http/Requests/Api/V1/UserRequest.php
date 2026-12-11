<?php

namespace App\Http\Requests\Api\V1;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserRequest extends FormRequest
{
    /**
     * Se autoriza antes de validar, para que un usuario sin permiso no pueda averiguar qué correos existen.
     */
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            ? $this->user()->can('update', $target)
            : $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'email' => [
                $isUpdate ? 'sometimes' : 'required',
                'string',
                'email',
                'max:255',
                // Incluye a los desactivados: el índice único de la tabla también los cuenta.
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'password' => [$isUpdate ? 'sometimes' : 'required', 'string', 'confirmed', Password::defaults()],
            'roles' => ['sometimes', 'array', $this->rolesRule()],
            'roles.*' => ['integer', 'distinct', Rule::exists('roles', 'id')->where('guard_name', 'api')],
        ];
    }

    /**
     * Evita la escalada de privilegios: nadie cambia sus propios roles y solo un SuperAdmin asigna el rol SuperAdmin.
     */
    private function rolesRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            /** @var User $actor */
            $actor = $this->user();
            $target = $this->route('user');

            if ($target instanceof User && $target->is($actor)) {
                $fail('No puede cambiar sus propios roles.');

                return;
            }

            $assignsSuperAdmin = Role::query()
                ->whereIn('id', array_filter((array) $value, 'is_int'))
                ->where('name', 'SuperAdmin')
                ->exists();

            if ($assignsSuperAdmin && ! $actor->hasRole('SuperAdmin', 'api')) {
                $fail('Solo un SuperAdmin puede asignar el rol SuperAdmin.');
            }
        };
    }
}
