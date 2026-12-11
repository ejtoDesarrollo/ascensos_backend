<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Catalogo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CatalogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas comunes a todos los catálogos, más las columnas propias que declare el modelo.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        /** @var class-string<Catalogo> $modelo */
        $modelo = config('catalogos')[$this->route('catalogo')] ?? abort(404);

        return [
            'nombre' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:650'],
            'codigo' => ['sometimes', 'nullable', 'string', 'max:250'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'activo' => ['sometimes', 'boolean'],
        ] + $modelo::reglasPropias();
    }
}
