<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\CargaRequisitosEspecificos;
use Illuminate\Database\Seeder;

/**
 * Requisitos específicos de la categoría Oficiales Superiores del Escalafón de Armas, reglamento 2025 (art. 28, tablas 8, 9 y 10:
 * Teniente Coronel a Coronel, Mayor a Teniente Coronel y Capitán a Mayor, cada una con su área operativa y administrativa).
 * Se puede repetir: reemplaza los de este artículo. El texto se copió tal cual; las incoherencias del original van en `nota`.
 */
class RequisitosOficialesSuperiores2025Seeder extends Seeder
{
    use CargaRequisitosEspecificos;

    public function run(): void
    {
        $this->cargarEspecificos('28', 'armas', 'Oficiales Superiores', 200, [
            ['Teniente Coronel', 'Coronel', 'operativa', $this->tabla8Operativa()],
            ['Teniente Coronel', 'Coronel', 'administrativa', $this->tabla8Administrativa()],
            ['Mayor', 'Teniente Coronel', 'operativa', $this->tabla9Operativa()],
            ['Mayor', 'Teniente Coronel', 'administrativa', $this->tabla9Administrativa()],
            ['Capitán', 'Mayor', 'operativa', $this->tabla10Operativa()],
            ['Capitán', 'Mayor', 'administrativa', $this->tabla10Administrativa()],
        ]);
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla8Operativa(): array
    {
        [$disciplina, $extraDisciplina] = $this->disciplina(35, 20);

        return [
            ['DEM', 'I.a', 'Diploma Académico de «Diplomado de Estado Mayor» (DEM.);', ['documento' => 'Diploma Académico de Diplomado de Estado Mayor (DEM.)']],
            ['CARGOS', 'I.b', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido alguno de los siguientes cargos: 1. Comandante de Regimiento o Batallón, Escuela de Cóndores Bolivianos (ESCONBOL.), Compañía de Fuerzas Especiales «Cap. Anave Chambi» o Comandante de Contingente en Operaciones de Mantenimiento de la Paz; 2. Comandante de Fuerza de Tarea Conjunta (FTC) 3. Comandante o Director de la Escuela de Idiomas del Ejército (EIE), Liceo Militar, Unidad Educativa del Ejército (UEE.), Instituto Promoción Profesional del Ejército (ITPPE.) o Instituto Técnico Militar del Trópico (ITMT.); 4. Comandante de Centro de Mantenimiento de Material Bélico o de Transportes; 5. Comandante de Compañía de Inteligencia. 6. Director General de Operaciones Aéreas del Ejército, Comandante de Grupo con la especialidad de Aviación del Ejército, Jefe de Sección del Estado Mayor General del Comando de Aviación del Ejército; 7. Jefe de Sección del Estado Mayor General del Ejército, de un Estado Mayor Divisionario o del Estado Mayor General Conjunto de un Comando Estratégico Operacional; 8. Miembro de alguno de los Consejos Académicos de las Unidades Académicas consideradas por la Universidad Militar;',
                ['documento' => 'Certificado de haber cumplido alguno de los 8 cargos de la lista', 'emisor' => self::DPTO1, 'parametros' => ['cargos' => 8]]],
            ['SIN_RECHAZO_CARGOS', 'I.c', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso b) desde los numerales 1 al 8;',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 8 del inciso b)', 'emisor' => self::DPTO1]],
            ['SIN_SEPARACION_POSGRADO', 'I.d', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'I.e', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'I.f', $this->textoFojas(), $this->fojasMuyBueno()],
            ['DISCIPLINA', 'I.g', $disciplina, $extraDisciplina],
            ['SIN_REPATRIACION', 'I.h', $this->textoRepatriado(), ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['IDIOMA_INGLES', 'I.i', '(*NOTA) Certificado emitido por la Escuela de Idiomas del Ejército con un promedio mayor a 51,000 de conocimiento del idioma inglés (requisito a partir de la promoción de egreso 2015 inclusive);',
                ['documento' => 'Certificado de conocimiento del idioma inglés', 'emisor' => 'Escuela de Idiomas del Ejército'] + $this->gradual(['promedio_minimo' => 51.0, 'promocion_desde' => 2015])],
            ['FRONTERA', 'I.j', 'Certificado de «servicio en frontera» computable en días, meses y años emitido por el Departamento I - Personal del Ejército, de acuerdo con el siguiente detalle: 1. (*NOTA) Haber cumplido dos (2) años en frontera en los grados de Mayor y Teniente Coronel a partir de la promoción de egreso 2010 inclusive. 2. (*NOTA) Para el personal con la especialidad de aviación, no será requisito indispensable de ascenso al grado inmediato superior, el servicio en frontera, por lo cual deberán permanecer obligatoriamente destinados en las Reparticiones y Unidades Aéreas por un lapso mínimo de 5 (cinco) años (a partir de la promoción 2001 inclusive). 3. Los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria.',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_en_frontera' => 2, 'promocion_desde' => 2010, 'aviacion_anios_en_unidades_aereas' => 5, 'aviacion_promocion_desde' => 2001, 'computable_hasta' => '30 de junio del año de la convocatoria'])],
            ['MAESTRIA', 'I.k', '(*NOTA) Contar con grado académico de posgrado de Maestría en un área académica libre afín a la carrera militar. (requisito a partir de la promoción de egreso 2015 inclusive).',
                ['documento' => 'Grado académico de posgrado de Maestría'] + $this->gradual(['promocion_desde' => 2015])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla8Administrativa(): array
    {
        [$disciplina, $extraDisciplina] = $this->disciplina(35, 20);

        return [
            ['DEM', 'I.a', '(*NOTA) Diploma Académico de «Diplomado de Estado Mayor» (DEM.) (requisito a partir de la promoción de egreso 2020 inclusive;',
                ['documento' => 'Diploma Académico de Diplomado de Estado Mayor (DEM.)', 'nota' => 'Lleva la marca (*NOTA) (aplicación gradual por promoción). El paréntesis no se cierra en el original.'] + $this->gradual(['promocion_desde' => 2020])],
            ['TITULO_INGENIERO', 'I.b', 'Título Profesional de Ingeniero de acuerdo con su especialidad, visado por el Comité Ejecutivo de la Universidad Boliviana;',
                ['documento' => 'Título Profesional de Ingeniero visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']],
            ['CARGOS', 'I.c', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido alguno de los siguientes cargos: 1. Comandante de Batallón de Producción o Ecológico; 2. Comandante o Director de la Escuela Militar de Topografía (hasta la gestión 2025 es requisito para ascenso al grado de Coronel, a partir de la gestión 2026 es requisito para ascenso al grado de General de Brigada); 3. Comandante o Director de Unidad Educativa del Ejército (UEE.); 4. Ingeniero Divisionario; 5. Jefe de Distrito, Sección o Unidad del Instituto Geográfico Militar (IGM.), Ministerio de Defensa, Comando en Jefe de las Fuerzas Armadas, Corporación de las Fuerzas Armadas para el Desarrollo Nacional (COFADENA.), Corporación del Seguro Social Militar (COSSMIL.) o del Estado Mayor General del Ejército, de un Estado Mayor Divisionario o del Estado Mayor General Conjunto de un Comando Estratégico Operacional; 6. Director General del Estado Mayor General del Ejército, Comando en Jefe de las Fuerzas Armadas o Ministerio de Defensa; 7. Responsable Departamental o Distrital de Defensa Civil en el Ministerio de Defensa; 8. Jefe de Carrera o Jefe de Unidad en la Escuela Militar de Ingeniería (EMI.); 9. Gerente de alguna Empresa en la Corporación de las Fuerzas Armadas para el Desarrollo Nacional (COFADENA.) o en la Corporación del Seguro Social Militar (COSSMIL.); 10. Agente Regional en la Corporación del Seguro Social Militar (COSSMIL.); 11. Miembro de los Tribunales Supremo o Permanente de Justicia Militar;',
                ['documento' => 'Certificado de haber cumplido alguno de los 11 cargos de la lista', 'emisor' => self::DPTO1, 'parametros' => ['cargos' => 11],
                    'nota' => 'El cargo 2 (Escuela Militar de Topografía) cambia de grado: hasta la gestión 2025 es requisito para Coronel y desde la gestión 2026 lo es para General de Brigada.']],
            ['SIN_RECHAZO_CARGOS', 'I.d', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso b) desde los numerales 1 al 11.',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 11)', 'emisor' => self::DPTO1,
                    'nota' => 'El texto remite al «Inciso b)», pero la lista de cargos del área administrativa está en el inciso c). Se copió tal cual.']],
            ['SIN_SEPARACION_POSGRADO', 'I.e', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'I.f', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'I.g', $this->textoFojas(), $this->fojasMuyBueno()],
            ['DISCIPLINA', 'I.h', $disciplina, $extraDisciplina],
            ['SIN_REPATRIACION', 'I.i', rtrim($this->textoRepatriado(), ';').'.', ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['IDIOMA_INGLES', 'I.j', '(*NOTA) Certificado emitido por la Escuela de Idiomas del Ejército con un promedio mayor a 51,000 de conocimiento del idioma inglés (requisito a partir de la promoción de egreso 2015 inclusive);',
                ['documento' => 'Certificado de conocimiento del idioma inglés', 'emisor' => 'Escuela de Idiomas del Ejército'] + $this->gradual(['promedio_minimo' => 51.0, 'promocion_desde' => 2015])],
            ['FRONTERA', 'I.k', 'Certificado de «servicio en frontera» computable en días, meses y años emitido por el Departamento I - Personal del Ejército, de acuerdo con el siguiente detalle: 1. (*NOTA) Haber cumplido dos (2) años en frontera en los grados de Mayor y Teniente Coronel a partir de la promoción de egreso 2010 inclusive. 2. Los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria.',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_en_frontera' => 2, 'promocion_desde' => 2010, 'computable_hasta' => '30 de junio del año de la convocatoria'])],
            ['MAESTRIA', 'I.l', '(*NOTA) Contar con grado académico de posgrado de Maestría en un área académica libre a fin a su especialidad o a la carrera militar. (requisito a partir de la promoción de egreso 2015 inclusive.',
                ['documento' => 'Grado académico de posgrado de Maestría', 'nota' => 'Lleva la marca (*NOTA) (aplicación gradual por promoción). El paréntesis no se cierra en el original.'] + $this->gradual(['promocion_desde' => 2015])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla9Operativa(): array
    {
        [$disciplina, $extraDisciplina] = $this->disciplina(30, 20, false);

        return [
            ['DEM', 'II.a', 'Diploma Académico de «Diplomado de Estado Mayor» (DEM.);', ['documento' => 'Diploma Académico de Diplomado de Estado Mayor (DEM.)']],
            ['CARGOS', 'II.b', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido alguno de los siguientes cargos: 1. Segundo Comandante de Regimiento o Batallón, Escuela de Cóndores Bolivianos (ESCONBOL), Compañía de Fuerzas Especiales «CAP. ANAVE CHAMBI» o Segundo Comandante de Contingente en Operaciones de Mantenimiento de la Paz 2. Segundo Comandante, Sub Director o Jefe de Estudios de la Escuela de Idiomas del Ejército (EIE.), Liceo Militar, Unidad Educativa del Ejército (UEE.), Instituto Promoción Profesional del Ejército (ITPPE.), Instituto Técnico Militar del Trópico (ITMT.); 3. Segundo Comandante de Centro de Mantenimiento de Material Bélico o de Transportes; 4. Segundo Comandante de Compañía de Inteligencia. Segundo Comandante de Grupo de Aviación del Ejército, Jefe de Sección del Estado Mayor General del Comando de Aviación del Ejército, Jefe de Sección de la Plana Mayor del Grupo de Aviación del Ejército, Instructor de Vuelo; Segundo Comandante de Fuerza de Tarea Conjunta (FTC.) 5. Jefe de Sub Sección del Estado Mayor General del Ejército, de un Estado Mayor Divisionario o del Estado Mayor General Conjunto de un Comando Estratégico Operacional; Miembro de alguno de los Consejos Académicos de las Unidades Académicas consideradas por la Universidad Militar; Asesor Jurídico con Registro Público de Abogados (RPA.), en el Estado Mayor General del Ejército o en una División.',
                ['documento' => 'Certificado de haber cumplido alguno de los cargos de la lista', 'emisor' => self::DPTO1,
                    'nota' => 'La lista tiene 5 numerales y 3 cargos más sin numerar (Miembro de los Consejos Académicos, Asesor Jurídico y otros); el inciso siguiente remite a «numerales 1 al 7».']],
            ['SIN_RECHAZO_CARGOS', 'II.c', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso b) desde los numerales 1 al 7;',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 7 del inciso b)', 'emisor' => self::DPTO1,
                    'nota' => 'La lista del inciso b) llega solo al numeral 5 (y trae 3 cargos sin numerar).']],
            ['SIN_SEPARACION_POSGRADO', 'II.d', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'II.e', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'II.f', $this->textoFojas(), $this->fojasMuyBueno()],
            ['DISCIPLINA', 'II.g', $disciplina, $extraDisciplina],
            ['SIN_REPATRIACION', 'II.h', $this->textoRepatriado(), ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['DIPLOMADO', 'II.i', '(*NOTA) Contar con grado académico de posgrado de Diplomado en un área académica libre afín a la carrera militar. (requisito a partir de la promoción de egreso 2020 inclusive).',
                ['documento' => 'Grado académico de posgrado de Diplomado'] + $this->gradual(['promocion_desde' => 2020])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla9Administrativa(): array
    {
        [$disciplina, $extraDisciplina] = $this->disciplina(30, 20, false);

        return [
            ['DEM', 'II.a', '(*NOTA) Diploma Académico de «Diplomado de Estado Mayor» (DEM.) (requisito a partir de la promoción de egreso 2020 inclusive);',
                ['documento' => 'Diploma Académico de Diplomado de Estado Mayor (DEM.)'] + $this->gradual(['promocion_desde' => 2020])],
            ['TITULO_INGENIERO', 'II.b', 'Título Profesional de Ingeniero de acuerdo con su especialidad, visado por el Comité Ejecutivo de la Universidad Boliviana;',
                ['documento' => 'Título Profesional de Ingeniero visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']],
            ['CARGOS', 'II.c', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido alguno de los siguientes cargos: 1. Segundo Comandante de Batallón de Producción o Ecológico; 2. Segundo Comandante o Sub Director de la Escuela Militar de Topografía (hasta la gestión 2025 es un requisito específico para ascenso al grado de Coronel; a partir de la gestión 2026 es un requisito específico para ascenso al grado de General de Brigada); 3. Segundo Comandante o Sub Director de Unidad Educativa del Ejército (UEE.); 4. Ingeniero Divisionario; 5. Fiscal de Obras. 6. Sub Jefe de Distrito, Sección o Unidad del Instituto Geográfico Militar (IGM), Ministerio de Defensa, Comando en Jefe de las Fuerzas Armadas, Corporación de las Fuerzas Armadas para el Desarrollo Nacional (COFADENA.), Corporación del Seguro Social Militar (COSSMIL.) o del Estado Mayor General del Ejército, de un Estado Mayor Divisionario o del Estado Mayor General Conjunto de un Comando Estratégico Operacional; 7. Sub Director General del Estado Mayor General del Ejército, Comando en Jefe de las Fuerzas Armadas o Ministerio de Defensa; 8. Miembro de los Tribunales Supremo o Permanente de Justicia Militar; 9. Jefe de Carrera en la Escuela Militar de Ingeniería (EMI.); 10. Agente Regional en la Corporación del Seguro Social Militar (COSSMIL.).',
                ['documento' => 'Certificado de haber cumplido alguno de los 10 cargos de la lista', 'emisor' => self::DPTO1, 'parametros' => ['cargos' => 10]]],
            ['SIN_RECHAZO_CARGOS', 'II.d', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso c) desde los numerales 1 al 10;',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 10 del inciso c)', 'emisor' => self::DPTO1]],
            ['SIN_SEPARACION_POSGRADO', 'II.e', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'II.f', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'II.g', $this->textoFojas(), $this->fojasMuyBueno()],
            ['DISCIPLINA', 'II.h', $disciplina, $extraDisciplina],
            ['SIN_REPATRIACION', 'II.i', rtrim($this->textoRepatriado(), ';').'.', ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['DIPLOMADO', 'II.j', '(*NOTA) Contar con grado académico de posgrado de Diplomado en un área académica libre afín su especialidad o a la carrera militar. (requisito a partir de la promoción de egreso 2020 inclusive) (*NOTA). El Oficial egresado de la Escuela Militar de Ingeniería, en su primer y segundo año de Mayor, deberá realizar el Diplomado de Estado Mayor en la Escuela de Comando y Estado Mayor del Ejército.',
                ['documento' => 'Grado académico de posgrado de Diplomado'] + $this->gradual(['promocion_desde' => 2020, 'egresados_emi_deben_realizar_dem_en_ecem' => true])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla10Operativa(): array
    {
        [$disciplina, $extraDisciplina] = $this->disciplina(25, 25, false);

        return [
            ['CURSO_AVANZADO', 'III.a', 'Diploma Académico de Egreso del Curso Avanzado de la Escuela de Aplicación de Armas y Tecnológica del Ejército;',
                ['documento' => 'Diploma Académico de Egreso del Curso Avanzado', 'emisor' => 'Escuela de Aplicación de Armas y Tecnológica del Ejército']],
            ['CARGOS', 'III.b', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido 3 años, computables en días, meses y años, alguno de los siguientes cargos: 1. Comandante de Compañía, Escuadrón o Batería de un Regimiento o Batallón; 2. Comandante de Grupo de Tarea Conjunto; 3. Miembro de la Plana Mayor de un Regimiento, Batallón o Grupo de Tarea Conjunto. 4. Miembro de la Plana Mayor de una Compañía de Inteligencia o de la Compañía de Fuerzas Especiales «CAP. ANAVE CHAMBI». 5. Miembro componente de alguno de los Consejos Académicos de las Unidades Académicas consideradas por la Universidad Militar; 6. Miembro componente del Despacho del Gabinete Militar del Ministerio de Defensa como Jefe de Sección, Jefe de Seguridad y/o Miembro del cuerpo de Seguridad del Ministro de Defensa y/o Viceministros del VIDECODI., VIDECI. y VLCC.; 7. Aviador, Coaviador o Comandante de Nave. Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).',
                ['documento' => 'Certificado de haber cumplido 3 años en alguno de los 7 cargos de la lista', 'emisor' => self::DPTO1,
                    'parametros' => ['cargos' => 7, 'anios_en_el_cargo' => 3, 'computable_hasta' => '30 de junio del año de la convocatoria', 'asigna_puntaje' => false]]],
            ['SIN_RECHAZO_CARGOS', 'III.c', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso b) desde los numerales 1 al 6;',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 6 del inciso b)', 'emisor' => self::DPTO1,
                    'nota' => 'La lista del inciso b) tiene 7 numerales; el requisito solo menciona del 1 al 6.']],
            ['SIN_SEPARACION_POSGRADO', 'III.d', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'III.e', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'III.f', $this->textoFojas(), $this->fojasMuyBueno()],
            ['DISCIPLINA', 'III.g', $disciplina, $extraDisciplina],
            ['SIN_REPATRIACION', 'III.h', $this->textoRepatriado(), ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['FRONTERA', 'III.i', 'Certificado de «servicio en frontera» computable en días, meses y años emitido por el Departamento I Personal del Ejército, de acuerdo con el siguiente detalle: 1. (*NOTA) Haber cumplido cuatro (4) años de servicio en frontera en los grados de Oficial Subalterno para las promociones de egreso posteriores a la del 2020, inclusive. 2. (*NOTA) Haber cumplido tres (3) años en frontera en los grados de Oficial Subalterno para las promociones de egreso anteriores a la del 2020. 3. Para el Personal con la especialidad de aviación el servicio en frontera será de 2 años. 4. Los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_promociones_posteriores_2020' => 4, 'anios_promociones_anteriores_2020' => 3, 'anios_aviacion' => 2, 'computable_hasta' => '30 de junio del año de la convocatoria', 'asigna_puntaje' => false])],
            ['DIPLOMADO', 'III.j', '(*NOTA) Contar con grado académico de posgrado de Diplomado en un área académica libre afín a la carrera militar. (requisito a partir de la promoción de egreso 2020 inclusive).',
                ['documento' => 'Grado académico de posgrado de Diplomado'] + $this->gradual(['promocion_desde' => 2020])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla10Administrativa(): array
    {
        [$disciplina, $extraDisciplina] = $this->disciplina(25, 25, false);

        return [
            ['CURSO_AVANZADO', 'III.a', '(*NOTA) Diploma Académico de Egreso del Curso Avanzado de la Escuela de Aplicación de Armas y Tecnológica del Ejército (requisito a partir de la promoción de egreso 2020 inclusive);',
                ['documento' => 'Diploma Académico de Egreso del Curso Avanzado', 'emisor' => 'Escuela de Aplicación de Armas y Tecnológica del Ejército'] + $this->gradual(['promocion_desde' => 2020])],
            ['TITULO_INGENIERO', 'III.b', 'Título Profesional de Ingeniero de acuerdo a su especialidad, visado por el Comité Ejecutivo de la Universidad Boliviana;',
                ['documento' => 'Título Profesional de Ingeniero visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']],
            ['CARGOS', 'III.c', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido 3 años, computables en días, meses y años, alguno de los siguientes cargos: 1. Comandante de Compañía de un Batallón de Producción o Ecológico. 2. Miembro de la Plana Mayor de un Batallón de Producción o Ecológico. 3. Jefe de Proyecto, Jefe de Producción, o Jefe de Planificación 4. Miembro de alguno de los Consejos Académicos de las Unidades Académicas consideradas por la Universidad Militar; 5. Jefe de Unidad en la Escuela Militar de Ingeniería (EMI.), en un Distrito Geográfico, en la Corporación del Seguro Social Militar (COSSMIL.) o en Corporación de las Fuerzas Armadas para el Desarrollo Nacional (COFADENA.); 6. Supervisor de obras. 7. Secretario de Cámara del Tribunal Permanente de Justicia Militar. Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACION DE PUNTAJE).',
                ['documento' => 'Certificado de haber cumplido 3 años en alguno de los 7 cargos de la lista', 'emisor' => self::DPTO1,
                    'parametros' => ['cargos' => 7, 'anios_en_el_cargo' => 3, 'computable_hasta' => '30 de junio del año de la convocatoria', 'asigna_puntaje' => false]]],
            ['SIN_RECHAZO_CARGOS', 'III.d', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso c) desde los numerales 1 al 7;',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 7 del inciso c)', 'emisor' => self::DPTO1]],
            ['SIN_SEPARACION_POSGRADO', 'III.e', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'III.f', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'III.g', $this->textoFojas(), $this->fojasMuyBueno()],
            ['DISCIPLINA', 'III.h', $disciplina, $extraDisciplina],
            ['SIN_REPATRIACION', 'III.i', rtrim($this->textoRepatriado(), ';').';', ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['FRONTERA', 'III.j', 'Certificado de «servicio en frontera» computable en días, meses y años emitido por el Departamento I Personal del Ejército, de acuerdo con el siguiente detalle: 1. (*NOTA) Haber cumplido cuatro (4) años de servicio en frontera en los grados de Oficial Subalterno para las promociones de egreso posteriores a la del 2020, inclusive. 2. (*NOTA) Haber cumplido tres (3) años en frontera en los grados de Oficial Subalterno para las promociones de egreso anteriores a la del 2020. 3. Los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_promociones_posteriores_2020' => 4, 'anios_promociones_anteriores_2020' => 3, 'computable_hasta' => '30 de junio del año de la convocatoria', 'asigna_puntaje' => false])],
            ['DIPLOMADO', 'III.k', '(*NOTA) Contar con grado académico de posgrado de Diplomado en un área académica libre a fin su especialidad o a la carrera militar. (requisito a partir de la promoción de egreso 2020 inclusive). (*NOTA). El Oficial egresado de la EMI., en el primer año de Capitán deberá realizar el Curso Avanzado de la Escuela de Aplicación de Armas y Tecnológica del Ejército.',
                ['documento' => 'Grado académico de posgrado de Diplomado'] + $this->gradual(['promocion_desde' => 2020, 'egresados_emi_deben_realizar_curso_avanzado_en_primer_anio_de_capitan' => true])],
        ];
    }
}
