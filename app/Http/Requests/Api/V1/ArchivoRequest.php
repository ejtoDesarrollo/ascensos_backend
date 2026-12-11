<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Archivo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ArchivoRequest extends FormRequest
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
        // `mimetypes` comprueba el tipo detectado por el contenido; `extensions`, el nombre que verá quien descargue.
        return [
            'archivo' => [
                'required', 'file', 'max:'.Archivo::MAXIMO_KB,
                'mimetypes:'.implode(',', Archivo::TIPOS_MIME),
                'extensions:'.implode(',', Archivo::EXTENSIONES),
            ],
        ];
    }
}
