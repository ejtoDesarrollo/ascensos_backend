<?php

namespace App\Http\Requests\Api\V1;

use App\Models\MenuItem;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Evita los ciclos: una entrada no cuelga de sí misma ni de ninguna de sus descendientes.
     */
    private function sinCiclos(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar): void {
            $actual = $this->route('menu_item');

            for ($padre = $valor ? MenuItem::find($valor) : null; $padre && $actual; $padre = $padre->parent) {
                if ($padre->is($actual)) {
                    $fallar('Una entrada no puede colgar de sí misma ni de una de sus entradas internas.');

                    return;
                }
            }
        };
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'label' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:255'],
            'order' => ['sometimes', 'integer', 'min:0'],
            'active' => ['sometimes', 'boolean'],
            'parent_id' => ['nullable', 'exists:menu_items,id', $this->sinCiclos()],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ];
    }
}
