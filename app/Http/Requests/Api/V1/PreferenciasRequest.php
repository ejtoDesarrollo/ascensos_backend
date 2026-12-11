<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Las preferencias de interfaz del propio usuario. Solo se aceptan las claves conocidas: no es un lugar para guardar texto libre.
 */
class PreferenciasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tema' => ['required', 'array:modo,skin,navegacion_semioscura,ancho_contenido,menu_colapsado,disposicion,color_primario'],
            'tema.modo' => ['sometimes', Rule::in(['light', 'dark', 'system'])],
            'tema.skin' => ['sometimes', Rule::in(['default', 'bordered'])],
            'tema.navegacion_semioscura' => ['sometimes', 'boolean'],
            'tema.ancho_contenido' => ['sometimes', Rule::in(['boxed', 'fluid'])],
            'tema.menu_colapsado' => ['sometimes', 'boolean'],
            'tema.disposicion' => ['sometimes', Rule::in(['vertical', 'horizontal'])],

            // Color principal de cada modo: `null` es el color por defecto del sistema.
            'tema.color_primario' => ['sometimes', 'array:claro,oscuro'],
            'tema.color_primario.claro' => ['nullable', 'array:principal,oscuro'],
            'tema.color_primario.oscuro' => ['nullable', 'array:principal,oscuro'],
            'tema.color_primario.claro.principal' => ['required_with:tema.color_primario.claro', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'tema.color_primario.claro.oscuro' => ['required_with:tema.color_primario.claro', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'tema.color_primario.oscuro.principal' => ['required_with:tema.color_primario.oscuro', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'tema.color_primario.oscuro.oscuro' => ['required_with:tema.color_primario.oscuro', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'tema' => 'tema',
            'tema.modo' => 'modo',
            'tema.skin' => 'estilo',
            'tema.ancho_contenido' => 'ancho del contenido',
            'tema.disposicion' => 'disposición',
            'tema.color_primario' => 'color principal',
        ];
    }
}
