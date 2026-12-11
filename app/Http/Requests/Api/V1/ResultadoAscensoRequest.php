<?php

namespace App\Http\Requests\Api\V1;

use App\Models\AscensoResultado;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResultadoAscensoRequest extends FormRequest
{
    /**
     * Se autoriza antes de validar.
     */
    public function authorize(): bool
    {
        return $this->user()->can('convocatoria.resolver');
    }

    /**
     * Ascendido pide el grado nuevo y la fecha; resagado pide el motivo; volver a «proceso» no pide nada (y borra lo anterior).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'estado_proceso' => ['required', Rule::in(AscensoResultado::ESTADOS_DE_PROCESO)],
            'grado_nuevo_id' => [Rule::requiredIf($this->input('estado_proceso') === 'ascendido'), 'prohibited_unless:estado_proceso,ascendido', 'nullable', 'integer', Rule::exists('personas_ascenso', 'grado_id')],
            'fecha_ascenso' => [Rule::requiredIf($this->input('estado_proceso') === 'ascendido'), 'prohibited_unless:estado_proceso,ascendido', 'nullable', 'date'],
            'motivo' => [Rule::requiredIf($this->input('estado_proceso') === 'resagado'), 'prohibited_unless:estado_proceso,resagado', 'nullable', Rule::in(AscensoResultado::MOTIVOS_DE_RESAGO)],
            'observacion' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['estado_proceso' => 'resultado', 'grado_nuevo_id' => 'grado nuevo', 'fecha_ascenso' => 'fecha de ascenso', 'motivo' => 'motivo', 'observacion' => 'observación'];
    }
}
