<?php

namespace Database\Factories;

use App\Models\Archivo;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Solo crea el registro; las pruebas que descargan el archivo usan Storage::fake() y Archivo::guardar().
 *
 * @extends Factory<Archivo>
 */
class ArchivoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre_original' => fake()->word().'.pdf',
            'ruta' => 'archivos/'.now()->format('Y/m').'/'.Str::uuid().'.pdf',
            'mime' => 'application/pdf',
            'tamano' => fake()->numberBetween(1000, 500000),
        ];
    }
}
