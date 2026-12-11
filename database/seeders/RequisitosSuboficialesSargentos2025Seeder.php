<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\CargaRequisitosEspecificos;
use Illuminate\Database\Seeder;

/**
 * Requisitos específicos de la categoría Suboficiales y Sargentos del Escalafón de Armas, reglamento 2025 (art. 30, tablas 13 a 19,
 * cada una con su área de desempeño operativa y administrativa; la exención de los cursos de Paracaidismo y Cóndor y el ascenso por
 * egreso a Sargento Inicial). Se puede repetir: reemplaza los de este artículo.
 * El texto se copió tal cual salvo la puntuación final de los textos que se repiten entre tablas (`;` o `.` según la tabla);
 * las incoherencias del original van en `nota`.
 */
class RequisitosSuboficialesSargentos2025Seeder extends Seeder
{
    use CargaRequisitosEspecificos;

    private const HASTA_JUNIO = '30 de junio del año de la convocatoria';

    public function run(): void
    {
        $this->cargarEspecificos('30', 'armas', 'Suboficiales y Sargentos', 400, [
            ['Suboficial Mayor', 'Suboficial Maestre', 'operativa', $this->tabla13Operativa(), 'SMTRE'],
            ['Suboficial Mayor', 'Suboficial Maestre', 'administrativa', $this->tabla13Administrativa(), 'SMTRE'],
            ['Suboficial Primero', 'Suboficial Mayor', 'operativa', $this->tabla14Operativa(), 'SMAY'],
            ['Suboficial Primero', 'Suboficial Mayor', 'administrativa', $this->tabla14Administrativa(), 'SMAY'],
            ['Suboficial Segundo', 'Suboficial Primero', 'operativa', $this->tabla15Operativa(), 'SPRI'],
            ['Suboficial Segundo', 'Suboficial Primero', 'administrativa', $this->tabla15Administrativa(), 'SPRI'],
            ['Suboficial Inicial', 'Suboficial Segundo', 'operativa', $this->tabla16Operativa(), 'SSEG'],
            ['Suboficial Inicial', 'Suboficial Segundo', 'administrativa', $this->tabla16Administrativa(), 'SSEG'],
            ['Sargento Primero', 'Suboficial Inicial', 'operativa', $this->tabla17Operativa(), 'SINI'],
            ['Sargento Primero', 'Suboficial Inicial', 'administrativa', $this->tabla17Administrativa(), 'SINI'],
            ['Sargento Segundo', 'Sargento Primero', 'operativa', $this->tabla18Operativa(), 'GPRI'],
            ['Sargento Segundo', 'Sargento Primero', 'administrativa', $this->tabla18Administrativa(), 'GPRI'],
            ['Sargento Inicial', 'Sargento Segundo', 'operativa', $this->tabla19Operativa(), 'GSEG'],
            ['Sargento Inicial', 'Sargento Segundo', 'administrativa', $this->tabla19Administrativa(), 'GSEG'],
            ['Sargento Inicial', 'Sargento Segundo', null, $this->exencionDeCursos(), 'GSEG'],
            [null, 'Sargento Inicial', null, $this->ascensoPorEgreso(), 'GINI'],
        ]);
    }

    // ---- Filas que se repiten entre tablas ---------------------------------------------------------------------------------

    /** @return array<int, mixed> */
    private function sep(string $codigo): array
    {
        return ['SIN_SEPARACION_POSGRADO', $codigo, $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]];
    }

    /** @return array<int, mixed> */
    private function rep(string $codigo): array
    {
        return ['SIN_MATERIAS_REPROBADAS', $codigo, $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]];
    }

    /** @return array<int, mixed> */
    private function fojas(string $codigo): array
    {
        return ['FOJAS_MUY_BUENO', $codigo, $this->textoFojas(), $this->fojasMuyBueno()];
    }

    /** @return array<int, mixed> */
    private function repatriado(string $codigo): array
    {
        return ['SIN_REPATRIACION', $codigo, $this->textoRepatriado(), ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]];
    }

    /** @return array<int, mixed> */
    private function disciplinaDoble(string $codigo, int $acumulado, int $enGrado, bool $mayusculaNo = true): array
    {
        [$texto, $extra] = $this->disciplina($acumulado, $enGrado, $mayusculaNo);

        return ['DISCIPLINA', $codigo, $texto, $extra];
    }

    /** Disciplina de un solo tope acumulado en la carrera, desde cierta promoción. */
    private function disciplinaSimple(string $codigo, string $puntos, int $maximo, int $promocion, bool $inclusive = false): array
    {
        return ['DISCIPLINA', $codigo, "(*NOTA) Certificado emitido por el Departamento I - Personal del Ejército, de NO haber perdido un puntaje mayor a {$puntos} puntos en disciplina acumulables a lo largo de toda la carrera hasta el momento de su presentación a proceso de ascenso (requisito a partir de la promoción de egreso {$promocion}".($inclusive ? ' inclusive' : '').').',
            ['documento' => "Certificado de no haber perdido más de {$maximo} puntos en disciplina", 'emisor' => self::DPTO1] + $this->gradual(['puntos_maximos_acumulados_carrera' => $maximo, 'promocion_desde' => $promocion])];
    }

    /** @return array<int, mixed> */
    private function idioma(string $codigo): array
    {
        return ['IDIOMA_INGLES', $codigo, '(*NOTA) Certificado emitido por la Escuela de Idiomas del Ejército con un promedio mayor a 51,000 de conocimiento del idioma inglés (requisito a partir de la promoción de egreso 2015 inclusive).',
            ['documento' => 'Certificado de conocimiento del idioma inglés', 'emisor' => 'Escuela de Idiomas del Ejército'] + $this->gradual(['promedio_minimo' => 51.0, 'promocion_desde' => 2015])];
    }

    /** @return array<int, mixed> */
    private function cencap(string $codigo, int $promocion, string $texto): array
    {
        return ['CENCAP', $codigo, $texto,
            ['documento' => 'Certificados de 2 cursos de capacitación del CENCAP.', 'emisor' => 'Centro de Capacitación Gubernamental de la Contraloría General del Estado (CENCAP.)']
                + $this->gradual(['cursos' => 2, 'promocion_desde' => $promocion])];
    }

    /** @return array<int, mixed> */
    private function cursos(string $codigo): array
    {
        return ['CURSOS_PARACAIDISMO_CONDOR', $codigo, 'Certificado de haber aprobado los cursos de especialidad militar de PARACAIDISMO Y CÓNDOR, que podrá ser realizado inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE);',
            ['documento' => 'Certificado de haber aprobado los cursos de Paracaidismo y Cóndor', 'parametros' => ['computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false],
                'nota' => 'Se puede eximir por problemas de salud o accidente en actos del servicio (ver requisito de exención).']];
    }

    /** @return array<int, mixed> */
    private function cargos(string $codigo, string $texto, int $anios, int $cargos, array $extra = []): array
    {
        return ['CARGOS', $codigo, $texto, $extra + ['documento' => "Certificado de haber cumplido {$anios} años en alguno de los {$cargos} cargos de la lista", 'emisor' => self::DPTO1,
            'parametros' => ['cargos' => $cargos, 'anios_en_el_cargo' => $anios]]];
    }

    private function cargosSinPuntaje(): array
    {
        return ['parametros' => ['computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]];
    }

    // ---- Tabla 13: Suboficial Mayor a Suboficial Maestre -------------------------------------------------------------------

    /** @return array<int, array<int, mixed>> */
    private function tabla13Operativa(): array
    {
        $fronteraJ = 'Certificado de «Servicio en Frontera» computable en días, meses y años emitido por el Departamento I - Personal del Ejército: 1. (*NOTA) Haber cumplido un (1) año en frontera en el grado de Suboficial Mayor, hasta el 30 de junio del año de su convocatoria para las promociones de egreso posteriores a la del 2015. 2. (*NOTA) Haber cumplido dos (2) años en frontera en los grados de Suboficial Segundo hasta Suboficial Mayor, hasta el 30 de junio del año de su convocatoria para las promociones de egreso anteriores a la del 2015 inclusive 3. (*NOTA) Para el personal con la especialidad de aviación, no será requisito indispensable de ascenso al grado inmediato superior, el servicio en frontera, por lo cual deberán permanecer obligatoriamente destinados en las Reparticiones y Unidades Aéreas por un lapso mínimo de 1 (un) año (a partir de la promoción 2001 inclusive).';

        return [
            ['DEPSS', 'I.a', 'Presentar el certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.), de la EAATE., EPTA. y EMME.',
                ['documento' => 'Certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.)', 'emisor' => 'EAATE., EPTA. y EMME.']],
            $this->cargos('I.b', 'Certificado emitido por el Dpto. I – Personal de haber cumplido por el tiempo mínimo de un año uno de los siguientes cargos: 1. Suboficial de Comando de un Comando de Regimiento o Batallón; 2. Director de la Banda de Música;', 1, 2),
            ['SIN_RECHAZO_CARGOS', 'I.c', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso b), numerales 1 y 2.',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 y 2 del inciso b)', 'emisor' => self::DPTO1]],
            $this->sep('I.d'),
            $this->rep('I.e'),
            ['FOJAS_MUY_BUENO', 'I.f', 'Tener el atributo de «Muy Bueno», como promedio de calificación de sus fojas de concepto, desde el grado de Sargento Inicial, hasta el grado de Suboficial Mayor;',
                ['validacion' => 'condicion', 'parametros' => ['atributo' => 'Muy Bueno', 'desde_grado' => 'Sargento Inicial', 'hasta_grado' => 'Suboficial Mayor']]],
            $this->disciplinaSimple('I.g', 'cuarenta (40)', 40, 1995, true),
            $this->repatriado('I.h'),
            $this->idioma('I.i'),
            ['FRONTERA', 'I.j', $fronteraJ, ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_en_suboficial_mayor_promociones_posteriores_2015' => 1, 'anios_promociones_hasta_2015' => 2, 'aviacion_anios_en_unidades_aereas' => 1, 'aviacion_promocion_desde' => 2001, 'computable_hasta' => self::HASTA_JUNIO])],
            ['TITULO_TECNICO_SUPERIOR', 'I.k', '(*NOTA) Contar con Título Profesional nivel Técnico Superior o Licenciatura en una profesión libre, afín a la carrera militar. (Requisito a partir de la promoción de egreso 2015 inclusive).',
                ['documento' => 'Título Profesional nivel Técnico Superior o Licenciatura'] + $this->gradual(['promocion_desde' => 2015])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla13Administrativa(): array
    {
        return [
            ['DEPSS', 'I.a', 'Presentar el certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.), de la EAATE., EMTE.;',
                ['documento' => 'Certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.)', 'emisor' => 'EAATE., EMTE.']],
            ['TITULO_TECNICO_SUPERIOR', 'I.b', 'Título Profesional de Técnico Superior de acuerdo con su especialidad, visado por el Comité Ejecutivo de la Universidad Boliviana.',
                ['documento' => 'Título Profesional de Técnico Superior visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']],
            $this->cargos('I.c', 'Certificado emitido por el Departamento I – Personal de haber cumplido por el tiempo mínimo de un año el cargo de Suboficial de Comando de un Comando de Regimiento o Batallón;', 1, 1),
            ['SIN_RECHAZO_CARGOS', 'I.d', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado el cargo de Suboficial de Comando.',
                ['documento' => 'Certificado de no haber rechazado el cargo de Suboficial de Comando', 'emisor' => self::DPTO1]],
            $this->sep('I.e'),
            $this->rep('I.f'),
            ['FOJAS_MUY_BUENO', 'I.g', 'Tener el atributo de «Muy Bueno», como promedio de calificación de sus fojas de concepto, desde el grado de Sargento Inicial, hasta el grado de Suboficial Mayor;',
                ['validacion' => 'condicion', 'parametros' => ['atributo' => 'Muy Bueno', 'desde_grado' => 'Sargento Inicial', 'hasta_grado' => 'Suboficial Mayor']]],
            $this->disciplinaSimple('I.h', 'cuarenta (40)', 40, 1995, true),
            $this->repatriado('I.i'),
            $this->idioma('I.j'),
            ['FRONTERA', 'I.k', 'Certificado de «Servicio en Frontera» computable en días, meses y años emitido por el Departamento I - Personal del Ejército de: 1. (*NOTA) Haber cumplido un (1) año en frontera en el grado de Suboficial Mayor, hasta el 30 de junio del año de su convocatoria para las promociones de egreso posteriores a la del 2015. 2. (*NOTA) Haber cumplido dos (2) años en frontera en los grados de Suboficial Segundo hasta Suboficial Mayor, hasta el 30 de junio del año de su convocatoria para las promociones de egreso anteriores a la del 2015 inclusive',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_en_suboficial_mayor_promociones_posteriores_2015' => 1, 'anios_promociones_hasta_2015' => 2, 'computable_hasta' => self::HASTA_JUNIO])],
            ['TITULO_TECNICO_SUPERIOR_LICENCIATURA', 'I.l', '(*NOTA) Contar con Título Profesional nivel Técnico Superior o Licenciatura en una profesión libre, afín a la carrera militar. (Requisito a partir de la promoción de egreso 2015 inclusive).',
                ['documento' => 'Título Profesional nivel Técnico Superior o Licenciatura'] + $this->gradual(['promocion_desde' => 2015])],
        ];
    }

    // ---- Tabla 14: Suboficial Primero a Suboficial Mayor -------------------------------------------------------------------

    /** @return array<int, array<int, mixed>> */
    private function tabla14Operativa(): array
    {
        return [
            ['DEPSS', 'II.a', 'Presentar el certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.).',
                ['documento' => 'Certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.)']],
            $this->cargos('II.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 3 años en uno de los siguientes cargos: 1. Auxiliar en el Sector Defensa. 2. Jefe de Transportes (División, Regimiento, Batallón Unidad Académica o Repartición Militar del Ejército). 3. Jefe o Supervisor de las secciones de mantenimiento o simulación (Técnico de Aviación). 4. Asesor Técnico (Técnico de Aviación). 5. Para egresados de la Escuela Militar de Música del Ejército: Interprete de Banda de Música o Auxiliar en una División, Regimiento, Batallón o Unidad Académica. 6. Asesor Jurídico con Registro Público de la Abogacía (RPA.).', 3, 6),
            $this->sep('II.c'),
            $this->rep('II.d'),
            $this->fojas('II.e'),
            $this->disciplinaDoble('II.f', 35, 35),
            $this->repatriado('II.g'),
            $this->idioma('II.h'),
            ['FRONTERA', 'II.i', 'Certificado de «servicio en frontera» computable en días, meses y años emitido por el Departamento I - Personal del Ejército, de acuerdo con el siguiente detalle: 1. (*NOTA) Haber cumplido dos (2) años en frontera en los grados de Suboficial Segundo a Suboficial Primero a partir de la promoción de egreso 2015 inclusive. 2. (*NOTA) Para el personal con la especialidad de aviación, no será requisito indispensable de ascenso al grado inmediato superior, el servicio en frontera, por lo cual deberán permanecer obligatoriamente destinados en las Reparticiones y Unidades Aéreas por un lapso mínimo de 5 (cinco) años (a partir de la promoción 2001 inclusive). 3. Los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria.',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_en_frontera' => 2, 'promocion_desde' => 2015, 'aviacion_anios_en_unidades_aereas' => 5, 'aviacion_promocion_desde' => 2001, 'computable_hasta' => self::HASTA_JUNIO])],
            $this->cencap('II.j', 2015, '(*NOTA) Presentar certificados de 2 (dos) cursos de capacitación en el Centro de Capacitación Gubernamental de la Contraloría General del Estado (CENCAP.); (a partir de la promoción 2015).'),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla14Administrativa(): array
    {
        return [
            ['DEPSS', 'II.a', 'Presentar el certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.).',
                ['documento' => 'Certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.)']],
            ['TITULO_TECNICO_SUPERIOR', 'II.b', 'Título Profesional de Técnico Superior de acuerdo con su especialidad, visado por el Comité Ejecutivo de la Universidad Boliviana;',
                ['documento' => 'Título Profesional de Técnico Superior visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']],
            $this->cargos('II.c', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 3 años Técnico o Auxiliar de Sección en el Sector Defensa.', 3, 1),
            $this->sep('II.d'),
            $this->rep('II.e'),
            $this->fojas('II.f'),
            $this->disciplinaDoble('II.g', 35, 35),
            $this->repatriado('II.h'),
            ['IDIOMA_INGLES', 'II.i', '(*NOTA) Certificado emitido por la Escuela de Idiomas del Ejército con un promedio mayor a 51,000 de conocimiento del idioma inglés (requisito a partir de la promoción de egreso 2015 inclusive);',
                ['documento' => 'Certificado de conocimiento del idioma inglés', 'emisor' => 'Escuela de Idiomas del Ejército'] + $this->gradual(['promedio_minimo' => 51.0, 'promocion_desde' => 2015])],
            ['FRONTERA', 'II.j', 'Certificado de «servicio en frontera» computable en días, meses y años emitido por el Departamento I Personal del Ejército, de acuerdo con el siguiente detalle: 1. (*NOTA) Haber cumplido dos (2) años en frontera en los grados de Suboficial Segundo a Suboficial Primero a partir de la promoción de egreso 2015 inclusive. 2. Los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_en_frontera' => 2, 'promocion_desde' => 2015, 'computable_hasta' => self::HASTA_JUNIO])],
            $this->cencap('II.k', 2015, '(*NOTA) Presentar certificados de 2 (dos) cursos de capacitación en el Centro de Capacitación Gubernamental de la Contraloría General del Estado (CENCAP.); (a partir de la promoción 2015).'),
        ];
    }

    // ---- Tabla 15: Suboficial Segundo a Suboficial Primero -----------------------------------------------------------------

    /** @return array<int, array<int, mixed>> */
    private function tabla15Operativa(): array
    {
        return [
            ['DEPSS', 'III.a', 'Presentar el certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.).',
                ['documento' => 'Certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.)']],
            $this->cargos('III.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 3 años en uno de los siguientes cargos: 1. Primero de Compañía, Escuadrón o Batería de un Regimiento, Batallón. 2. Auxiliar en el Sector Defensa. 3. Intérprete de Banda de Música en un Regimiento, Batallón o Unidad Académica, o auxiliar de Sección en la Escuela Militar de Música del Ejército (EMME.). 4. Jefe de las secciones de mantenimiento o simulador (Técnico de aviación). 5. Supervisor (Técnico de aviación). 6. Asesor Jurídico con Registro Público de la Abogacía (RPA.).', 3, 6),
            $this->sep('III.c'),
            $this->rep('III.d'),
            $this->fojas('III.e'),
            $this->disciplinaDoble('III.f', 30, 20),
            $this->repatriado('III.g'),
            $this->cencap('III.h', 2020, '(*NOTA) Presentar certificados de 2 (dos) cursos de capacitación en el Centro de Capacitación Gubernamental de la Contraloría General del Estado (CENCAP.) (requisito a partir de la promoción 2020 inclusive).'),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla15Administrativa(): array
    {
        return [
            ['DEPSS', 'III.a', 'Presentar el certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.).',
                ['documento' => 'Certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.)']],
            ['TITULO_TECNICO_SUPERIOR', 'III.b', 'Título Profesional de Técnico Superior de acuerdo con su especialidad, visado por el Comité Ejecutivo de la Universidad Boliviana',
                ['documento' => 'Título Profesional de Técnico Superior visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']],
            $this->cargos('III.c', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 3 años en uno de los siguientes cargos: 1. Auxiliar en el Sector Defensa. 2. Técnico o Auxiliar del área de su especialidad.', 3, 2),
            $this->sep('III.d'),
            $this->rep('III.e'),
            $this->fojas('III.f'),
            $this->disciplinaDoble('III.g', 30, 20),
            $this->repatriado('III.h'),
            $this->cencap('III.i', 2020, '(*NOTA) Presentar certificados de 2 (dos) cursos de capacitación en el Centro de Capacitación Gubernamental de la Contraloría General del Estado (CENCAP.) (requisito a partir de la promoción 2020 inclusive).'),
        ];
    }

    // ---- Tabla 16: Suboficial Inicial a Suboficial Segundo -----------------------------------------------------------------

    /** @return array<int, array<int, mixed>> */
    private function tabla16Operativa(): array
    {
        return [
            ['DEPSS', 'IV.a', 'Presentar certificado del Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.);',
                ['documento' => 'Certificado de Diplomado de la Escuela de Perfeccionamiento de Suboficiales y Sargentos (DEPSS.)']],
            $this->cargos('IV.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 3 años en uno de los siguientes cargos: 1. Primero de Compañía, Escuadrón o Batería de un Regimiento o Batallón, 2. Auxiliar en Regimiento o Batallón, Auxiliar en una Unidad Académica o Repartición Militar de su Especialidad. 3. Intérprete Banda de Música de un Regimiento, Batallón o Unidad Académica. 4. Auxiliar de Sección de la Dirección General de Operaciones Aéreas del Ejército (DGOAE.), Jefe o Auxiliar de las secciones de mantenimiento o simulador de vuelo en las Unidades Aéreas (Técnico de Aviación). Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 3, 4, ['parametros' => ['cargos' => 4, 'anios_en_el_cargo' => 3, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]]),
            $this->sep('IV.c'),
            $this->rep('IV.d'),
            $this->fojas('IV.e'),
            $this->disciplinaDoble('IV.f', 25, 25, false),
            $this->repatriado('IV.g'),
            ['FRONTERA', 'IV.h', 'Certificado de «servicio en frontera» computable en días, meses y años emitido por el Departamento I - Personal del Ejército, de acuerdo con el siguiente detalle: 1. (*NOTA) Haber cumplido cuatro (4) años de servicio en frontera en los grados de Sargento Inicial hasta el grado de Suboficial Inicial para las promociones de egreso posteriores a la del 2020, inclusive; 2. (*NOTA) Haber cumplido tres (3) años en frontera en los grados de Sargento Inicial hasta el grado de Suboficial Inicial para las promociones de egreso anteriores a la del 2020; 3. Para el Personal con la especialidad de aviación el servicio en frontera será de 2 años; 4. Los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_promociones_posteriores_2020' => 4, 'anios_promociones_anteriores_2020' => 3, 'anios_aviacion' => 2, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false])],
            ['DIPLOMADO', 'IV.i', '(*NOTA) Contar con grado académico de posgrado de Diplomado en un área académica libre afín a la carrera militar. (requisito a partir de la promoción de egreso 2020 inclusive).',
                ['documento' => 'Grado académico de posgrado de Diplomado'] + $this->gradual(['promocion_desde' => 2020])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla16Administrativa(): array
    {
        return [
            ['TITULO_EMSE', 'IV.a', 'Para los egresados de la EMSE. presentar Titulo en Provisión Nacional o Título Profesional como Técnico Superior, otorgado por el Sistema de la Universidad Boliviana;',
                ['documento' => 'Título en Provisión Nacional o Título Profesional como Técnico Superior', 'emisor' => 'Sistema de la Universidad Boliviana', 'aplica_a' => 'Egresados de la EMSE.']],
            $this->cargos('IV.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 3 años como Técnico o Auxiliar en su especialidad; Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 3, 1, ['parametros' => ['cargos' => 1, 'anios_en_el_cargo' => 3, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]]),
            $this->sep('IV.c'),
            $this->rep('IV.d'),
            $this->fojas('IV.e'),
            $this->disciplinaDoble('IV.f', 25, 25, false),
            $this->repatriado('IV.i'),
            ['FRONTERA', 'IV.j', 'Certificado de «servicio en frontera» computable en días, meses y años emitido por el Departamento I Personal del Ejército, de acuerdo con el siguiente detalle: k) (*NOTA) Haber cumplido cuatro (4) años de servicio en frontera en los grados de Sargento Inicial hasta el grado de Suboficial Inicial para las promociones de egreso posteriores a la del 2020, inclusive; l) (*NOTA) Haber cumplido tres (3) años en frontera en los grados de Sargento Inicial hasta el grado de Suboficial Inicial para las promociones de egreso anteriores a la del 2020; m) Los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).',
                ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1,
                    'nota' => 'Los detalles de frontera llevan las letras k), l) y m), como si fueran incisos propios; se guardaron dentro de este requisito.']
                    + $this->gradual(['anios_promociones_posteriores_2020' => 4, 'anios_promociones_anteriores_2020' => 3, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false])],
            ['DIPLOMADO', 'IV.n', '(*NOTA) Contar con grado académico de posgrado de Diplomado en un área académica libre afín a la carrera militar. (requisito a partir de la promoción de egreso 2020 inclusive). (*NOTA) El Suboficial egresado de la EMI., en el quinto año de Suboficial Inicial, deberá realizar el Curso Avanzado de la Escuela de Aplicación de Armas y Tecnológica del Ejército.',
                ['documento' => 'Grado académico de posgrado de Diplomado'] + $this->gradual(['promocion_desde' => 2020, 'egresados_emi_deben_realizar_curso_avanzado_en_quinto_anio_de_suboficial_inicial' => true])],
        ];
    }

    // ---- Tabla 17: Sargento Primero a Suboficial Inicial -------------------------------------------------------------------

    /** @return array<int, array<int, mixed>> */
    private function tabla17Operativa(): array
    {
        return [
            ['CURSO_BASICO', 'V.a', 'Diploma Académico de Egreso del Curso Básico de la Escuela de Aplicación de Armas y Tecnológica del Ejército (EAATE.), Escuela de Perfeccionamiento Técnico Aeronáutico (EPTA.), o Escuela Militar de Música del Ejército;',
                ['documento' => 'Diploma Académico de Egreso del Curso Básico', 'emisor' => 'EAATE., EPTA. o Escuela Militar de Música del Ejército']],
            $this->cargos('V.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 2 años en uno de los siguientes cargos: 1. Primero de Compañía, Batería o Escuadrón o 1ro. de Sección. 2. Auxiliar en un Batallón, Regimiento o Unidad Académica. 3. Haber ejercido su Especialidad (Sanidad, Material Bélico, Comunicaciones, Motores e Intendencia), en una División, Batallón, Regimiento o Unidad Académica. 4. Auxiliar o encargado de las secciones de mantenimiento o simulador (Técnico de Aviación). 5. Intérprete Banda de Música de un Regimiento, Batallón o Unidad Académica. 6. Instructor Militar en los siguientes cursos de especialidad militar: i. Curso Cóndor o Satinador; ii. Curso de Paracaidismo; iii. Curso de Andinismo; Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE);', 2, 6, $this->cargosSinPuntaje() + ['parametros' => ['cargos' => 6, 'anios_en_el_cargo' => 2, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]]),
            $this->sep('V.c'),
            $this->rep('V.d'),
            ['FOJAS_MUY_BUENO', 'V.e', 'Tener el atributo de «Muy Bueno», como promedio de calificación de sus fojas de concepto, en el grado correspondiente.', $this->fojasMuyBueno()],
            $this->disciplinaDoble('V.f', 20, 25, false),
            ['SIN_REPATRIACION', 'V.g', rtrim($this->textoRepatriado(), ';').'.', ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla17Administrativa(): array
    {
        return [
            ['CURSO_BASICO', 'V.a', '(*NOTA) Diploma Académico de Egreso del Curso Básico de la Escuela de Aplicación de Armas y Tecnológica del Ejército (requisito a partir de la promoción de egreso 2023 inclusive);',
                ['documento' => 'Diploma Académico de Egreso del Curso Básico', 'emisor' => 'Escuela de Aplicación de Armas y Tecnológica del Ejército'] + $this->gradual(['promocion_desde' => 2023])],
            ['TITULO_TECNICO_SUPERIOR', 'V.b', 'Título Profesional como Técnico Superior, visado por el Comité Ejecutivo de la Universidad Boliviana;',
                ['documento' => 'Título Profesional como Técnico Superior visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']],
            $this->cargos('V.c', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 2 años en el ejercicio de algún cargo de su especialidad; Este cargo será considerado inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE);', 2, 1, ['parametros' => ['cargos' => 1, 'anios_en_el_cargo' => 2, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]]),
            $this->sep('V.d'),
            $this->rep('V.e'),
            ['FOJAS_MUY_BUENO', 'V.f', 'Tener el atributo de «Muy Bueno», como promedio de calificación de sus fojas de concepto, en el grado correspondiente.', $this->fojasMuyBueno()],
            $this->disciplinaDoble('V.g', 20, 25, false),
            ['SIN_REPATRIACION', 'V.h', rtrim($this->textoRepatriado(), ';').'; (*NOTA). El Sargento Alumno de la Escuela Militar de Ingeniería, en el Cuarto año de Sargento Primero, deberá realizar el Curso Básico de la Escuela de Aplicación de Armas y Tecnológica del Ejército.',
                ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1, 'parametros' => ['alumnos_emi_deben_realizar_curso_basico_en_cuarto_anio_de_sargento_primero' => true],
                    'nota' => 'La (*NOTA) sobre el Sargento Alumno de la EMI. está pegada a este requisito en el texto original.']],
        ];
    }

    // ---- Tabla 18: Sargento Segundo a Sargento Primero ---------------------------------------------------------------------

    /** @return array<int, array<int, mixed>> */
    private function tabla18Operativa(): array
    {
        return [
            $this->cursos('VI.a'),
            $this->cargos('VI.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 2 años en uno de los siguientes cargos: 1. Primero de Sección, Compañía, Escuadrón o Batería de un Regimiento o Batallón. 2. Haber ejercido su Especialidad (Sanidad, Material Bélico, Comunicaciones, Motores, Intendencia, Técnico en Aviación). 3. Intérprete Banda de Música de un Regimiento, Batallón o Unidad Académica. 4. Instructor Militar en los siguientes cursos de especialidad militar: i. Curso Cóndor o Satinador; ii. Curso de Paracaidismo; iii. Curso de Andinismo; Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 2, 4, ['parametros' => ['cargos' => 4, 'anios_en_el_cargo' => 2, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]]),
            ['CURSO_ESPECIALIDAD', 'VI.c', '(*NOTA) Presentar el Diploma de haber realizado el curso de Policía Militar o cualquier otro curso de especialidad militar conforme a su arma de origen (personal de las armas de Comunicaciones y Logística podrán realizar el curso conforme al destino), a partir de la promoción 2023.',
                ['documento' => 'Diploma de curso de Policía Militar u otro curso de especialidad militar conforme a su arma de origen'] + $this->gradual(['promocion_desde' => 2023, 'comunicaciones_y_logistica_conforme_al_destino' => true])],
            $this->disciplinaSimple('VI.d', 'quince (15)', 15, 2024),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla18Administrativa(): array
    {
        return [
            $this->cursos('VI.a'),
            $this->cargos('VI.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 2 años en uno de los siguientes cargos: 1. Primero de Sección, Compañía, Escuadrón o Batería de un Regimiento o Batallón. 2. Haber ejercido su Especialidad. Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 2, 2, ['parametros' => ['cargos' => 2, 'anios_en_el_cargo' => 2, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]]),
            ['CURSO_ESPECIALIDAD', 'VI.c', '(*NOTA) Presentar el Diploma de haber realizado el curso de Policía Militar o cualquier otro curso de especialidad militar; (a partir de la promoción 2023).',
                ['documento' => 'Diploma de curso de Policía Militar u otro curso de especialidad militar'] + $this->gradual(['promocion_desde' => 2023])],
            $this->disciplinaSimple('VI.d', 'quince (15)', 15, 2024),
        ];
    }

    // ---- Tabla 19: Sargento Inicial a Sargento Segundo ---------------------------------------------------------------------

    /** @return array<int, array<int, mixed>> */
    private function tabla19Operativa(): array
    {
        return [
            ['CURSOS_PARACAIDISMO_CONDOR', 'VII.a', 'Certificado de haber aprobado los cursos de especialidad militar de PARACAIDISMO y CÓNDOR, que podrá ser realizado inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE);',
                ['documento' => 'Certificado de haber aprobado los cursos de Paracaidismo y Cóndor', 'parametros' => ['computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false],
                    'nota' => 'Se puede eximir por problemas de salud o accidente en actos del servicio (ver requisito de exención).']],
            $this->cargos('VII.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 1 año en uno de los siguientes cargos: 1. Primero de Sección, Compañía, Escuadrón o Batería de un Batallón o Regimiento; 2. Haber ejercido su Especialidad (Sanidad, Material Bélico, Comunicaciones, Técnico de Aviación, Motores, Intendencia). 3. Intérprete Banda de Música de un Regimiento, Batallón o Unidad Académica, para los egresados de la EMME. Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 1, 3, ['parametros' => ['cargos' => 3, 'anios_en_el_cargo' => 1, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]]),
            $this->disciplinaSimple('VII.c', 'diez (10)', 10, 2024),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla19Administrativa(): array
    {
        return [
            ['CURSOS_PARACAIDISMO_CONDOR', 'VII.a', 'Certificado de haber aprobado los cursos de especialidad militar de PARACAIDISMO y CÓNDOR, que podrá ser realizado inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE);',
                ['documento' => 'Certificado de haber aprobado los cursos de Paracaidismo y Cóndor', 'parametros' => ['computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false],
                    'nota' => 'Se puede eximir por problemas de salud o accidente en actos del servicio (ver requisito de exención).']],
            $this->cargos('VII.b', 'Certificado emitido por el Departamento I - Personal de haber cumplido como mínimo 1 año en uno de los siguientes cargos: 1. Primero de Sección, Compañía, Escuadrón o Batería de un Batallón o Regimiento; 2. Haber ejercido su Especialidad. Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 1, 2, ['parametros' => ['cargos' => 2, 'anios_en_el_cargo' => 1, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false]]),
            $this->disciplinaSimple('VII.c', 'quince (15)', 15, 2024),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function exencionDeCursos(): array
    {
        return [
            ['EXENCION_CURSOS', 'VII.exencion', 'Se EXIMEN los cursos de Paracaidismo y Cóndor como REQUISITO DE ASCENSO al grado inmediato superior de Sargento Segundo cuando el personal presente problemas graves de salud o haya sufrido accidentes con daños permanentes ocasionados en actos del servicio en cumplimiento de los deberes, órdenes, reglamentos y leyes que regulan a las Fuerzas Armadas (demostraciones militares, comisiones del servicio, servicios de guardia, actos de instrucción, prácticas de tiro, operaciones militares y otros); para tal efecto, el personal interesado deberá presentar los siguientes documentos: 1. Solicitud por el conducto regular establecido. 2. Informe de Junta Médica e informes de las especialidades médicas emitidos por personal médico de los hospitales militares de la Corporación del Seguro Social Militar (Original), donde se especifique el diagnóstico y se certifique la imposibilidad médica del personal para realizar los cursos militares de Paracaidismo y Cóndor. 3. Informe del Comandante de Unidad, estableciendo que los problemas de salud se originaron por acciones en actos del servicio. Los documentos presentada por el personal interesado deberán ser elevados al Tribunal del Personal del Ejército, adjuntando Informe Técnico de la Sección de Ascensos e Informe Jurídico del Departamento I - Personal, para que dicho Tribunal emita Resolución conforme a sus competencias y atribuciones establecidas en la normativa pertinente',
                ['documento' => 'Solicitud, informe de Junta Médica e informe del Comandante de Unidad', 'emisor' => 'Tribunal del Personal del Ejército (emite la Resolución)',
                    'validacion' => 'condicion', 'nota' => 'Excepción al requisito de los cursos de Paracaidismo y Cóndor. Lo resuelve el Tribunal del Personal del Ejército con informe técnico de la Sección de Ascensos e informe jurídico del Departamento I - Personal.']],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function ascensoPorEgreso(): array
    {
        return [
            ['EGRESO', 'VIII', 'Al grado de Sargento Inicial. Se conferirá el grado de Sargento Inicial, al personal que concluyó su formación académica de pregrado en alguna de las Escuelas Militares de Sargentos del Ejército, con la otorgación del Diploma Académico, extendido por la Universidad Militar. Para el personal que concluyó su formación académica en instituciones militares en el extranjero, la convalidación y homologación correspondiente será realizada ante la Universidad Militar.',
                ['documento' => 'Diploma Académico de pregrado', 'emisor' => 'Universidad Militar', 'nota' => 'Ascenso por egreso (art. 11, inciso a).']],
        ];
    }
}
