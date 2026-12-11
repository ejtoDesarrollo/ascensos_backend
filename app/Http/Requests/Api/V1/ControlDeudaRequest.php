<?php

namespace App\Http\Requests\Api\V1;

use App\Models\ControlDeuda;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ControlDeudaRequest extends FormRequest
{
    /**
     * Se autoriza antes de validar.
     */
    public function authorize(): bool
    {
        $control = $this->route('control_deuda');

        return $control instanceof ControlDeuda
            ? $this->user()->can('update', $control)
            : $this->user()->can('create', ControlDeuda::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $control = $this->route('control_deuda');

        return [
            'ctrl_cod' => ['required', 'integer', Rule::unique('control_deudas', 'ctrl_cod')->whereNull('deleted_at')->ignore($control instanceof ControlDeuda ? $control->ctrl_id : null, 'ctrl_id')],
            'ctrl_descripcion' => ['required', 'string', 'max:100'],
            'ctrl_abreviatura' => ['required', 'string', 'max:20'],
            'ctrl_concepto' => ['nullable', 'string', 'max:255'],
            'ctrl_anio' => ['required', 'integer', 'min:2000', 'max:2100'],
            'ctrl_estado' => ['nullable', Rule::in(['Activo', 'Inactivo'])],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['ctrl_cod' => 'código', 'ctrl_descripcion' => 'descripción', 'ctrl_abreviatura' => 'abreviatura', 'ctrl_concepto' => 'concepto', 'ctrl_anio' => 'gestión', 'ctrl_estado' => 'estado'];
    }
}
