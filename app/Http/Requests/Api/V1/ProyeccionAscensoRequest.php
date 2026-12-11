<?php

namespace App\Http\Requests\Api\V1;

use App\Models\ProyeccionAscenso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProyeccionAscensoRequest extends FormRequest
{
    /**
     * Se autoriza antes de validar.
     */
    public function authorize(): bool
    {
        $proyeccion = $this->route('proyeccion');

        return $proyeccion instanceof ProyeccionAscenso
            ? $this->user()->can('update', $proyeccion)
            : $this->user()->can('create', ProyeccionAscenso::class);
    }

    /**
     * La persona se elige al crear y no cambia después; la gestión sí, mientras no choque con otra proyección de la misma persona.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $proyeccion = $this->route('proyeccion');

        if ($proyeccion instanceof ProyeccionAscenso) {
            return [
                'persona_id' => ['prohibited'],
                'gestion' => ['required', 'integer', 'min:2000', 'max:2100',
                    Rule::unique('proyeccion_ascenso', 'gestion')->where('persona_id', $proyeccion->persona_id)->whereNull('deleted_at')->ignore($proyeccion->id)],
                'estado' => ['nullable', Rule::in(ProyeccionAscenso::ESTADOS)],
            ];
        }

        return [
            'persona_id' => ['required', 'integer', Rule::exists('personas_ascenso', 'persona_id')->whereNull('deleted_at'),
                Rule::unique('proyeccion_ascenso', 'persona_id')->where('gestion', $this->input('gestion'))->whereNull('deleted_at')],
            'gestion' => ['required', 'integer', 'min:2000', 'max:2100'],
            'estado' => ['nullable', Rule::in(ProyeccionAscenso::ESTADOS)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'persona_id.unique' => 'Esta persona ya está proyectada en esa gestión.',
            'gestion.unique' => 'Esta persona ya está proyectada en esa gestión.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['persona_id' => 'persona', 'gestion' => 'gestión', 'estado' => 'estado'];
    }
}
