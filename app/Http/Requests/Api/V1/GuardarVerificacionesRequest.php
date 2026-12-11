<?php

namespace App\Http\Requests\Api\V1;

use App\Models\VerificarDeuda;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Las verificaciones de una persona en una gestión. El PDF de respaldo de cada control va en el campo `documento_<ctrl_id>`.
 */
class GuardarVerificacionesRequest extends FormRequest
{
    public const MAXIMO_KB = 10240;

    public function authorize(): bool
    {
        return $this->user()->can('create', VerificarDeuda::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $reglas = [
            'persona_id' => ['required', 'integer', Rule::exists('personas_ascenso', 'persona_id')->whereNull('deleted_at')],
            'ver_anio' => ['required', 'integer', 'min:2000', 'max:2100'],
            'verificaciones' => ['required', 'array', 'min:1'],
            'verificaciones.*.ctrl_id' => ['required', 'integer', 'distinct'],
            'verificaciones.*.ver_estado' => ['nullable', Rule::in(VerificarDeuda::ESTADOS)],
            'verificaciones.*.ver_observacion' => ['nullable', 'string', 'max:2000'],
        ];

        foreach ((array) $this->input('verificaciones', []) as $verificacion) {
            if (is_array($verificacion) && isset($verificacion['ctrl_id']) && is_numeric($verificacion['ctrl_id'])) {
                $reglas['documento_'.(int) $verificacion['ctrl_id']] = ['nullable', 'file', 'mimes:pdf', 'max:'.self::MAXIMO_KB];
            }
        }

        return $reglas;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['persona_id' => 'persona', 'ver_anio' => 'gestión', 'verificaciones' => 'verificaciones'];
    }
}
