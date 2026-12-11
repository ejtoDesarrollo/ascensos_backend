<?php

namespace Database\Seeders\Concerns;

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Illuminate\Support\Str;

/**
 * Carga repetible de los requisitos específicos de un artículo del reglamento 2025 que trae tablas por grado y área.
 * Cada tabla es `[grado de origen, grado de destino, área, filas]` y cada fila `[clave, código, texto, extra]`.
 */
trait CargaRequisitosEspecificos
{
    protected const DPTO1 = 'Departamento I - Personal del Ejército';

    protected const CIME = 'Comando de Institutos Militares o Facultad de Ciencias y Artes Militares Terrestres';

    /**
     * @param  array<int, array{0: string, 1: string, 2: ?string, 3: array<int, array{0: string, 1: string, 2: string, 3?: array<string, mixed>}>}>  $tablas
     */
    protected function cargarEspecificos(string $articulo, string $escalafon, string $categoria, int $ordenBase, array $tablas): void
    {
        $reglamento = Reglamento::where('regl_anio', 2025)->first();

        if (! $reglamento) {
            return;
        }

        $seccion = $reglamento->secciones()->where('tipo', 'articulo')->where('numero', $articulo)->where('pagina_inicio', '<', 130)->first();

        $reglamento->requisitos()->where('tipo', 'especifico')->where('clave', 'like', "ART{$articulo}%")->delete();
        $orden = $ordenBase;

        foreach ($tablas as $tabla) {
            [$origen, $destino, $area, $filas] = $tabla;
            $siglaExplicita = $tabla[4] ?? null;
            $categoriaDeLaTabla = $tabla[5] ?? $categoria;
            $sigla = $siglaExplicita ?? strtoupper(substr(preg_replace('/[^A-Za-z]/', '', Str::ascii($destino)), 0, 4));
            $areaSigla = $area === null ? '' : ($area === 'operativa' ? 'OPE_' : 'ADM_');

            foreach ($filas as [$clave, $codigo, $descripcion, $extra]) {
                RequisitoReglamento::create(($extra ?? []) + [
                    'reglamento_id' => $reglamento->id, 'seccion_id' => $seccion?->id, 'tipo' => 'especifico', 'escalafon' => $escalafon,
                    'categoria' => $categoriaDeLaTabla, 'grado_origen' => $origen, 'grado_destino' => $destino, 'area' => $area,
                    'clave' => "ART{$articulo}_{$sigla}_{$areaSigla}{$clave}", 'codigo' => $codigo, 'descripcion' => $descripcion,
                    'orden' => ++$orden, 'validacion' => 'documento',
                ]);
            }
        }
    }

    /** Marca de aplicación gradual «(*NOTA)»: se guarda en `parametros` con los valores de corte. */
    protected function gradual(array $parametros = []): array
    {
        return ['parametros' => ['gradual' => true] + $parametros, 'nota' => 'Lleva la marca (*NOTA) en el reglamento: se aplica de forma gradual según la promoción de egreso.'];
    }

    /** @return array<string, mixed> */
    protected function fojasMuyBueno(): array
    {
        return ['validacion' => 'condicion', 'parametros' => ['atributo' => 'Muy Bueno', 'en' => 'el grado correspondiente']];
    }

    protected function textoSeparado(): string
    {
        return 'Certificado, emitido por el Comando de Institutos Militares o la Facultad de Ciencias y Artes Militares Terrestres, de NO haber sido separado en condición de cursante de alguna Unidad Académica de Posgrado considerados por la Universidad Militar Nacional o Extranjera por bajo rendimiento académico o por indisciplina, excepto por enfermedad y autorizado por Resolución emitida por el Tribunal del Personal del Ejército;';
    }

    protected function textoReprobado(): string
    {
        return 'Certificado, emitido por el Comando de Institutos Militares o la Facultad de Ciencias y Artes Militares Terrestres, de NO haber reprobado materia(s) en su condición de cursante en alguna Unidad Académica de Posgrado considerados por la Universidad Militar Nacional o Extranjera, excepto por enfermedad y autorizado por Resolución emitida por el Tribunal del Personal del Ejército;';
    }

    protected function textoRepatriado(): string
    {
        return 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber sido repatriado de comisiones, misiones y cursos en el exterior por indisciplina, por no cumplir ciertos requisitos exigidos u otros, excepto por cierre de misión o evacuación médica autorizada;';
    }

    protected function textoFojas(): string
    {
        return 'Tener el atributo de «Muy Bueno», como promedio de calificación de sus fojas de concepto, en el grado correspondiente;';
    }

    /**
     * Disciplina con dos numerales: acumulado en la carrera (promociones posteriores a 2024 inclusive) y en el grado (anteriores a 2024).
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    protected function disciplina(int $acumulado, int $enGrado, bool $mayusculaNo = true): array
    {
        $palabras = [10 => 'diez', 15 => 'quince', 40 => 'cuarenta', 20 => 'veinte', 25 => 'veinticinco', 30 => 'treinta', 35 => 'treinta y cinco'];
        $a = $palabras[$acumulado]." ({$acumulado})";
        $g = $palabras[$enGrado]." ({$enGrado})";
        $no = $mayusculaNo ? 'NO' : 'No';

        $texto = "Certificado, emitido por el Departamento I - Personal del Ejército, de; 1. (*NOTA) NO haber perdido un puntaje mayor a {$a} puntos en disciplina acumulables a lo largo de toda la carrera hasta el momento de su presentación a proceso de ascenso, para las promociones de egreso posteriores a la del 2024, inclusive. 2. (*NOTA) {$no} haber perdido un puntaje mayor a {$g} puntos en disciplina en el grado hasta el momento de su presentación al proceso de ascenso, para las promociones de egreso anteriores a la del 2024.";

        return [$texto, ['documento' => 'Certificado de no haber perdido más puntos en disciplina que el máximo', 'emisor' => self::DPTO1]
            + $this->gradual(['puntos_maximos_acumulados_carrera' => $acumulado, 'puntos_maximos_en_grado' => $enGrado, 'corte_promocion' => 2024])];
    }
}
