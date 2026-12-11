<?php

namespace Database\Factories;

use App\Models\Catalogo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory compartida por los catálogos (App\Models\Catalogo).
 *
 * @extends Factory<Catalogo>
 */
class CatalogoFactory extends Factory
{
    /**
     * Crea la factory para un catálogo concreto, por ejemplo `CatalogoFactory::para(Arma::class)`.
     *
     * @param  class-string<Catalogo>  $modelo
     */
    public static function para(string $modelo): static
    {
        $factory = static::new();
        $factory->model = $modelo;

        return $factory;
    }

    /**
     * Laravel clona la factory en count(), state(), for()…: el clon debe conservar el catálogo concreto.
     */
    protected function newInstance(array $arguments = []): static
    {
        $factory = parent::newInstance($arguments);
        $factory->model = $this->model;

        return $factory;
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => mb_strtoupper(fake()->unique()->words(3, true)),
            'codigo' => mb_strtoupper(fake()->unique()->bothify('??##')),
            'descripcion' => null,
            'activo' => true,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }
}
