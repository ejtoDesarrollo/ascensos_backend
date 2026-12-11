<?php

namespace Database\Seeders;

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Illuminate\Database\Seeder;

/**
 * Requisitos específicos de ascenso de la categoría Oficiales Generales del reglamento 2025 (art. 26: General de Ejército, General de
 * División y General de Brigada con la tabla 7, en sus áreas operativa y administrativa). Se puede repetir: reemplaza los de este artículo.
 * El texto se copió tal cual. Las marcas «(*NOTA)» del original (aplicación gradual por promoción) se guardan en `parametros.gradual`.
 */
class RequisitosOficialesGenerales2025Seeder extends Seeder
{
    public function run(): void
    {
        $reglamento = Reglamento::where('regl_anio', 2025)->first();

        if (! $reglamento) {
            return;
        }

        $articulo = $reglamento->secciones()->where('tipo', 'articulo')->where('numero', '26')->where('pagina_inicio', '<', 130)->first();

        $reglamento->requisitos()->where('tipo', 'especifico')->where('clave', 'like', 'ART26%')->delete();
        $orden = 100;

        foreach ($this->filas() as $fila) {
            RequisitoReglamento::create($fila + [
                'reglamento_id' => $reglamento->id, 'seccion_id' => $articulo?->id, 'tipo' => 'especifico', 'escalafon' => 'armas',
                'categoria' => 'Oficiales Generales', 'orden' => ++$orden, 'validacion' => 'documento',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function fila(string $clave, string $codigo, string $destino, ?string $area, string $descripcion, array $extra = []): array
    {
        $origen = ['General de Ejército' => 'General de División', 'General de División' => 'General de Brigada', 'General de Brigada' => 'Coronel'][$destino];

        return ['clave' => 'ART26_'.$clave, 'codigo' => $codigo, 'grado_origen' => $origen, 'grado_destino' => $destino, 'area' => $area, 'descripcion' => $descripcion] + $extra;
    }

    /** @return array<int, array<string, mixed>> */
    private function filas(): array
    {
        $dpto1 = 'Departamento I - Personal del Ejército';
        $gradual = fn (array $p = []) => ['parametros' => ['gradual' => true] + $p, 'nota' => 'Lleva la marca (*NOTA) en el reglamento: se aplica de forma gradual según la promoción de egreso.'];
        $ge = 'General de Ejército';
        $gd = 'General de División';
        $gb = 'General de Brigada';

        $filas = [
            $this->fila('GE_DESIGNACION', 'I', $ge, null,
                'Para el ascenso al grado de General de Ejército. El único requisito específico, es presentar el documento de designación como Comandante en Jefe de las FF.AA., Jefe de Estado Mayor General de las FF.AA., Inspector General de las FF.AA. o Comandante General del Ejército, extendido por la Autoridad competente.',
                ['documento' => 'Documento de designación como Comandante en Jefe, Jefe de Estado Mayor General, Inspector General de las FF.AA. o Comandante General del Ejército', 'emisor' => 'Autoridad competente']),
            $this->fila('GD_CONVOCATORIA', 'II.a', $gd, null,
                'Estar comprendido en la Directiva Específica de Convocatoria para el ascenso al grado de General de División emitida por el Comando General del Ejército.',
                ['documento' => 'Directiva Específica de Convocatoria', 'emisor' => 'Comando General del Ejército', 'validacion' => 'automatica']),
            $this->fila('GD_ANIOS_SERVICIO', 'II.b', $gd, null,
                'Haber cumplido con 32 años de servicio continuo y tener el grado de General de Brigada.',
                ['validacion' => 'automatica', 'parametros' => ['anios_servicio_continuo' => 32]]),
            $this->fila('GD_CARGO_SECTOR_DEFENSA', 'II.c', $gd, null,
                'Presentar Certificado, emitido por el Departamento I – Personal, que acredite, que se encuentra desempeñando un cargo en el Sector Defensa, con el grado de General de Brigada.',
                ['documento' => 'Certificado de desempeño de un cargo en el Sector Defensa con el grado de General de Brigada', 'emisor' => 'Departamento I – Personal']),
            $this->fila('GD_CURRICULUM', 'II.d', $gd, null,
                'Presentar Currículum Vitae de acuerdo con disposiciones emitidas por el Departamento I - Personal del Ejército.',
                ['documento' => 'Currículum Vitae', 'emisor' => $dpto1]),
        ];

        // Tabla 7, área operativa
        $o = fn (string $clave, string $codigo, string $texto, array $extra = []) => $this->fila("GB_OPE_{$clave}", "III.{$codigo}", $gb, 'operativa', $texto, $extra);

        $filas = array_merge($filas, [
            $o('DEM', 'a', 'Diploma Académico de «Diplomado de Estado Mayor» (DEM.).', ['documento' => 'Diploma Académico de Diplomado de Estado Mayor (DEM.)']),
            $o('DAEN_MAESTRIA', 'b', 'Diploma Académico de «Diplomado en Altos Estudios Nacionales» (DAEN.) y Diploma Académico de Maestría en Seguridad, Defensa y Desarrollo, emitidos por la Universidad Militar (requisito a partir de la promoción de egreso 1995 inclusive).',
                ['documento' => 'Diploma de DAEN. y Maestría en Seguridad, Defensa y Desarrollo', 'emisor' => 'Universidad Militar', 'parametros' => ['promocion_desde' => 1995]]),
            $o('CARGOS', 'c', 'Certificado emitido por el Departamento I - Personal de haber cumplido alguno de los siguientes cargos: 1. Jefe de Departamento del Estado Mayor General del Ejército; 2. Comandante del Comando de Institutos Militares del Ejército, o su equivalente en la Facultad de Ciencias y Artes Militares Terrestres; 3. Comandante de División o Comandante de Comando Estratégico Operacional; 4. Jefe de Estado Mayor Divisionario o Jefe de Estado Mayor Conjunto de Comando Estratégico Operacional; 5. Inspector Divisionario; 6. Sub Jefe de Departamento del EMG. del Ejército o del Comando en Jefe de las Fuerzas Armadas; 7. Comandante o Director, Segundo Comandante, Jefe de Estudios o Sub Director de la Escuela de Comando y Estado Mayor del Ejército (ECEME), Escuela de Aplicación de Armas del Ejército (EAATE) y Colegio Militar del Ejército (COLMIL); 8. Comandante de la Escuela Militar de Inteligencia del Ejército (EMIE), Escuela Militar de Sargentos del Ejército (EMSE), Escuela Militar de Topografía del Ejército (EMTE) y Escuela Militar de Música del Ejército (EMME); 9. Subdirector Nacional de la Escuela de Altos Estudios Nacionales (EAEN.); 10. Director General del Estado Mayor General del Ejército, Comando en Jefe de las Fuerzas Armadas o Ministerio de Defensa; 11. Comandante de Artillería, Comandante del Cuerpo de Ingenieros Militares, Comandante del Comando de Comunicaciones o Comandante del Comando de Aviación del Ejército.',
                ['documento' => 'Certificado de haber cumplido alguno de los 11 cargos de la lista', 'emisor' => $dpto1, 'parametros' => ['cargos' => 11]]),
            $o('SIN_RECHAZO_CARGOS', 'd', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso c) desde los numerales 1 al 10.',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 10 del inciso c)', 'emisor' => $dpto1]),
            $o('SIN_SEPARACION_POSGRADO', 'e', 'Certificado, emitido por el Comando de Institutos Militares o la Facultad de Ciencias y Artes Militares Terrestres, de NO haber sido separado en condición de cursante de alguna Unidad Académica de Posgrado considerados por la Universidad Militar Nacional o Extranjera por bajo rendimiento académico o por indisciplina, excepto por enfermedad y autorizado por Resolución emitida por el Tribunal del Personal del Ejército.',
                ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => 'Comando de Institutos Militares o Facultad de Ciencias y Artes Militares Terrestres']),
            $o('SIN_MATERIAS_REPROBADAS', 'f', 'Certificado, emitido por el Comando de Institutos Militares o la Facultad de Ciencias y Artes Militares Terrestres, de NO haber reprobado materia(s) en su condición de cursante en alguna Unidad Académica de Posgrado considerados por la Universidad Militar Nacional o Extranjera, excepto por enfermedad y autorizado por Resolución emitida por el Tribunal del Personal del Ejército.',
                ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => 'Comando de Institutos Militares o Facultad de Ciencias y Artes Militares Terrestres']),
            $o('FOJAS_MUY_BUENO', 'g', 'Tener el atributo de «Muy Bueno», como promedio de calificación de sus fojas de concepto, desde el grado de Subteniente, hasta el grado de Coronel.',
                ['validacion' => 'condicion', 'parametros' => ['atributo' => 'Muy Bueno', 'desde_grado' => 'Subteniente', 'hasta_grado' => 'Coronel']]),
            $o('DEMERITOS_40', 'h', '(*NOTA) Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber perdido un puntaje mayor a 40 (cuarenta) puntos en disciplina acumulables a lo largo de toda la carrera hasta el momento de su presentación a proceso de ascenso (requisito a partir de la promoción de egreso 1995 inclusive).',
                ['documento' => 'Certificado de no haber perdido más de 40 puntos en disciplina', 'emisor' => $dpto1] + $gradual(['puntos_maximos_perdidos' => 40, 'promocion_desde' => 1995])),
            $o('SIN_REPATRIACION', 'i', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber sido repatriado de comisiones, misiones y cursos en el exterior por indisciplina, por no cumplir ciertos requisitos exigidos u otros, excepto por cierre de misión o evacuación médica autorizada.',
                ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => $dpto1]),
            $o('IDIOMA_INGLES', 'j', 'Certificado emitido por la Escuela de Idiomas del Ejército con un promedio mayor a 51,000 de conocimiento del idioma inglés (requisito a partir de la promoción de egreso 2010 inclusive).',
                ['documento' => 'Certificado de conocimiento del idioma inglés', 'emisor' => 'Escuela de Idiomas del Ejército', 'parametros' => ['promedio_minimo' => 51.0, 'promocion_desde' => 2010]]),
            $o('FRONTERA', 'k', 'Certificado «de servicio en frontera» computable en días, meses y años emitido por el Departamento I - Personal del Ejército de: 1) (*NOTA) Haber cumplido un (1) año en frontera en el grado de Coronel, hasta el 30 de junio del año de su convocatoria para las promociones de egreso posteriores a la del 2010. 2) (*NOTA) Haber cumplido tres (3) años en frontera en el grado de Oficial Superior, hasta el 30 de junio del año de su convocatoria para las promociones de egreso anteriores a la del 2010 inclusive. 3) (*NOTA) Para el personal con la especialidad de aviación, no será requisito indispensable de ascenso al grado inmediato superior, el servicio en frontera, por lo cual deberán permanecer obligatoriamente destinados en las Reparticiones y Unidades Aéreas por un lapso mínimo de 1 (un) año (a partir de la promoción 2001 inclusive).',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => $dpto1] + $gradual(['promociones_posteriores_a_2010_anios_en_coronel' => 1, 'promociones_hasta_2010_anios_oficial_superior' => 3, 'aviacion_anios_en_unidades_aereas' => 1])),
            $o('TITULO_LICENCIATURA', 'l', '(*NOTA) Contar con Título Profesional nivel Licenciatura en una profesión libre, afín a la carrera militar. (Requisito a partir de la promoción de egreso 2010 inclusive).',
                ['documento' => 'Título Profesional nivel Licenciatura'] + $gradual(['promocion_desde' => 2010])),
        ]);

        // Tabla 7, área administrativa
        $a = fn (string $clave, string $codigo, string $texto, array $extra = []) => $this->fila("GB_ADM_{$clave}", "III.{$codigo}", $gb, 'administrativa', $texto, $extra);

        return array_merge($filas, [
            $a('DEM', 'a', '(*NOTA) Diploma Académico de «Diplomado de Estado Mayor» (DEM.) (requisito a partir de la promoción de egreso 2020 inclusive;',
                ['documento' => 'Diploma Académico de Diplomado de Estado Mayor (DEM.)'] + $gradual(['promocion_desde' => 2020])),
            $a('TITULO_INGENIERO', 'b', 'Título Profesional de Ingeniero de acuerdo a su especialidad, visado por el Comité Ejecutivo de la Universidad Boliviana.',
                ['documento' => 'Título Profesional de Ingeniero visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']),
            $a('DAEN_MAESTRIA', 'c', 'Diploma Académico de «Diplomado en Altos Estudios Nacionales» (DAEN.) y Diploma Académico de Maestría en Seguridad, Defensa y Desarrollo, emitidos por la Universidad Militar.',
                ['documento' => 'Diploma de DAEN. y Maestría en Seguridad, Defensa y Desarrollo', 'emisor' => 'Universidad Militar']),
            $a('CARGOS', 'd', 'Certificado emitido por el Departamento I - Personal de haber cumplido alguno de los siguientes cargos: 1. Comandante, Segundo Comandante, Jefe de Estado Mayor del Instituto Geográfico Militar; 2. Comandante, Segundo Comandante o Jefe de Estado Mayor del Comando Estratégico Operacional CIBERDEFENSA, dependiente del Comando en Jefe de las Fuerzas Armadas; 3. Gerente General de la Corporación de las Fuerzas Armadas para el Desarrollo Nacional (COFADENA.); 4. Gerente General o Gerente de Área de la Corporación del Seguro Social Militar (COSSMIL.); 5. Rector, Vicerrector, Director Nacional o Director de Unidad Académica de la Escuela Militar de Ingeniería (EMI.); 6. Comandante, Segundo Comandante, Jefe de Estado Mayor del Comando de Producción y Ecología del Ejército; 7. Comandante, Segundo Comandante, Jefe de Estado Mayor del Comando de Informaciones y Ciberespacio del Ejército; 8. Subdirector Nacional de la Escuela de Altos Estudios Nacionales (EAEN.); 9. Director General del Estado Mayor General del Ejército, Comando en Jefe de las Fuerzas Armadas o Ministerio de Defensa.',
                ['documento' => 'Certificado de haber cumplido alguno de los 9 cargos de la lista', 'emisor' => $dpto1, 'parametros' => ['cargos' => 9]]),
            $a('SIN_RECHAZO_CARGOS', 'e', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso c) desde los numerales 1 al 9.',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 9 del inciso c)', 'emisor' => $dpto1,
                    'nota' => 'El texto remite al «Inciso c)», pero la lista de cargos del área administrativa está en el inciso d). Se copió tal cual.']),
            $a('SIN_SEPARACION_EMI', 'f', 'Certificado, emitido por el Comando de Institutos Militares o la Facultad de Ciencias y Artes Militares Terrestres, de, NO haber sido separado de la Escuela Militar de Ingeniería (EMI.), alguna Unidad Académica de Posgrado considerados por la Universidad Militar Nacional o Extranjera en su condición de cursante por bajo rendimiento académico o por indisciplina (excepto por enfermedad y autorizado por Resolución emitida por el Consejo Académico de la Escuela Militar de Ingeniería).',
                ['documento' => 'Certificado de no haber sido separado de la EMI. o de un posgrado', 'emisor' => 'Comando de Institutos Militares o Facultad de Ciencias y Artes Militares Terrestres']),
            $a('SIN_MATERIAS_REPROBADAS', 'g', 'Certificado, emitido por el Comando de Institutos Militares o la Facultad de Ciencias y Artes Militares Terrestres, de NO haber reprobado alguna(s) materia(s) en su condición de cursante en la Escuela Militar de Ingeniería.',
                ['documento' => 'Certificado de no haber reprobado materias en la EMI.', 'emisor' => 'Comando de Institutos Militares o Facultad de Ciencias y Artes Militares Terrestres']),
            $a('FOJAS_MUY_BUENO', 'h', 'Tener el atributo de «Muy Bueno», como promedio de calificación de sus fojas de concepto, desde el grado de Subteniente, hasta el grado de Coronel.',
                ['validacion' => 'condicion', 'parametros' => ['atributo' => 'Muy Bueno', 'desde_grado' => 'Subteniente', 'hasta_grado' => 'Coronel']]),
            $a('DEMERITOS_40', 'i', '(*NOTA) Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber perdido un puntaje mayor a 40 (cuarenta) puntos en disciplina acumulables a lo largo de toda la carrera hasta el momento de su postulación (requisito a partir de la promoción de egreso 1995 inclusive);',
                ['documento' => 'Certificado de no haber perdido más de 40 puntos en disciplina', 'emisor' => $dpto1] + $gradual(['puntos_maximos_perdidos' => 40, 'promocion_desde' => 1995])),
            $a('SIN_REPATRIACION', 'j', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber sido repatriado de comisiones, misiones y cursos en el exterior por indisciplina, por no cumplir ciertos requisitos exigidos u otros, excepto por cierre de misión o evacuación médica autorizada;',
                ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => $dpto1]),
            $a('FRONTERA_OFICIAL_SUPERIOR', 'k', 'Certificado emitido por el Departamento I - Personal del Ejército de haber cumplido 3 años de servicio en frontera en los grados de Oficial Superior.',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => $dpto1, 'parametros' => ['anios_en_frontera' => 3],
                    'nota' => 'El inciso m) pide también un certificado de tres años en frontera como Oficial Superior; los dos se cargaron tal como están.']),
            $a('IDIOMA_INGLES', 'l', '(*NOTA) Certificado emitido por la Escuela de Idiomas del Ejército con un promedio mayor a 51,000 de conocimiento del idioma inglés (requisito a partir de la promoción de egreso 2010 inclusive);',
                ['documento' => 'Certificado de conocimiento del idioma inglés', 'emisor' => 'Escuela de Idiomas del Ejército'] + $gradual(['promedio_minimo' => 51.0, 'promocion_desde' => 2010])),
            $a('FRONTERA_COMPUTABLE', 'm', 'Certificado «de servicio en frontera» computable en días, meses y años emitido por el Departamento I - Personal del Ejército, de haber cumplido tres (3) años en frontera en los grados de Oficial Superior, hasta el 30 de junio del año de su convocatoria;',
                ['documento' => 'Certificado de servicio en frontera computable', 'emisor' => $dpto1, 'parametros' => ['anios_en_frontera' => 3, 'hasta' => '30 de junio del año de la convocatoria']]),
            $a('DOCTORADO_MAESTRIA', 'n', '(*NOTA) Contar con grado académico de Doctorado o Maestría afín a su especialidad o a la carrera militar (Requisito a partir de la promoción de egreso 2010 inclusive).',
                ['documento' => 'Grado académico de Doctorado o Maestría afín'] + $gradual(['promocion_desde' => 2010])),
        ]);
    }
}
