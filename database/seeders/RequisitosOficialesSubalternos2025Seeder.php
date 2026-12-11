<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\CargaRequisitosEspecificos;
use Illuminate\Database\Seeder;

/**
 * Requisitos específicos de la categoría Oficiales Subalternos del Escalafón de Armas, reglamento 2025 (art. 29, tablas 11 y 12:
 * Teniente a Capitán y Subteniente a Teniente, cada una con su área operativa y administrativa; la exención de los cursos de
 * Paracaidismo y Cóndor y el ascenso por egreso al grado de Subteniente). Se puede repetir: reemplaza los de este artículo.
 * El texto se copió tal cual; las incoherencias del original van en `nota`.
 */
class RequisitosOficialesSubalternos2025Seeder extends Seeder
{
    use CargaRequisitosEspecificos;

    public function run(): void
    {
        $this->cargarEspecificos('29', 'armas', 'Oficiales Subalternos', 300, [
            ['Teniente', 'Capitán', 'operativa', $this->tabla11Operativa()],
            ['Teniente', 'Capitán', 'administrativa', $this->tabla11Administrativa()],
            ['Subteniente', 'Teniente', 'operativa', $this->tabla12Operativa()],
            ['Subteniente', 'Teniente', 'administrativa', $this->tabla12Administrativa()],
            ['Subteniente', 'Teniente', null, $this->exencionDeCursos()],
            [null, 'Subteniente', null, $this->ascensoPorEgreso()],
        ]);
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla11Operativa(): array
    {
        [$disciplina, $extraDisciplina] = $this->disciplina(20, 20, false);

        return [
            ['CURSO_BASICO', 'I.a', 'Diploma Académico de Egreso del Curso Básico de la Escuela de Aplicación de Armas y Tecnológica del Ejército;',
                ['documento' => 'Diploma Académico de Egreso del Curso Básico', 'emisor' => 'Escuela de Aplicación de Armas y Tecnológica del Ejército']],
            ['CARGOS', 'I.b', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido tres (3) años, computables en días, meses y años, alguno de los siguientes cargos: 1. Comandante de Sección o Comandante de Compañía, Escuadrón o Batería de un Regimiento o Batallón; 2. Comandante de Grupo de Tarea Conjunto; 3. Miembro de la Plana Mayor de un Regimiento, Batallón o Grupo de Tarea Conjunto. 4. Miembro de la Plana Mayor de una Compañía de Inteligencia o de la Compañía de Fuerzas Especiales «Cap. Anave Chambi». 5. Miembro componente de alguno de los Consejos Académicos de las Unidades Académicas consideradas por la Universidad Militar; 6. Miembro componente de una Compañía de Inteligencia. 7. Instructor Militar en los siguientes cursos de especialidad militar: i. Curso Cóndor o Satinador; ii. Curso de Paracaidismo; iii. Curso de Andinismo; 8. Aviador o Coaviador. Estos cargos serán considerados inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).',
                ['documento' => 'Certificado de haber cumplido 3 años en alguno de los 8 cargos de la lista', 'emisor' => self::DPTO1,
                    'parametros' => ['cargos' => 8, 'anios_en_el_cargo' => 3, 'computable_hasta' => '30 de junio del año de la convocatoria', 'asigna_puntaje' => false]]],
            ['SIN_RECHAZO_CARGOS', 'I.c', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso b) desde los numerales 1 al 8;',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 8 del inciso b)', 'emisor' => self::DPTO1]],
            ['SIN_SEPARACION_POSGRADO', 'I.d', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'I.e', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'I.f', $this->textoFojas(), $this->fojasMuyBueno()],
            ['DISCIPLINA', 'I.g', $disciplina, $extraDisciplina],
            ['SIN_REPATRIACION', 'I.h', $this->textoRepatriado(), ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['CURSO_ESPECIALIDAD', 'I.i', '(*NOTA) Presentar el Diploma de haber realizado algún curso de especialidad militar conforme a su arma de origen. El personal militar del arma de Comunicaciones y arma de Logística podrán realizar el curso conforme al destino (requisito a partir de la promoción de egreso 2020 inclusive).',
                ['documento' => 'Diploma de curso de especialidad militar conforme a su arma de origen'] + $this->gradual(['promocion_desde' => 2020, 'comunicaciones_y_logistica_conforme_al_destino' => true])],
            ['DIPLOMADO', 'I.j', '(*NOTA) Contar con grado académico de posgrado de Diplomado en un área académica libre afín a la carrera militar (requisito a partir de la promoción de egreso 2024 inclusive).',
                ['documento' => 'Grado académico de posgrado de Diplomado'] + $this->gradual(['promocion_desde' => 2024])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla11Administrativa(): array
    {
        [$disciplina, $extraDisciplina] = $this->disciplina(20, 20, false);

        return [
            ['CURSO_BASICO', 'I.a', '(*NOTA) Diploma Académico de Egreso del Curso Básico de la Escuela de Aplicación de Armas y Tecnológica del Ejército (requisito a partir de la promoción de egreso 2023 inclusive);',
                ['documento' => 'Diploma Académico de Egreso del Curso Básico', 'emisor' => 'Escuela de Aplicación de Armas y Tecnológica del Ejército'] + $this->gradual(['promocion_desde' => 2023])],
            ['TITULO_INGENIERO', 'I.b', 'Título Profesional de Ingeniero de acuerdo con su especialidad, visado por el Comité Ejecutivo de la Universidad Boliviana;',
                ['documento' => 'Título Profesional de Ingeniero visado', 'emisor' => 'Comité Ejecutivo de la Universidad Boliviana']],
            ['SIN_SEPARACION_POSGRADO', 'I.c', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'I.d', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'I.e', $this->textoFojas(), $this->fojasMuyBueno()],
            ['DISCIPLINA', 'I.f', $disciplina, $extraDisciplina],
            ['SIN_REPATRIACION', 'I.g', $this->textoRepatriado(), ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['DIPLOMADO', 'I.h', '(*NOTA) Contar con grado académico de posgrado de Diplomado en un área académica libre afín a su especialidad o a la carrera militar (requisito a partir de la promoción de egreso 2024 inclusive). (*NOTA). El Oficial Alumno de la Escuela Militar de Ingeniería, en el primer año de Teniente deberá realizar el Curso Básico de la Escuela de Aplicación de Armas y Tecnológica del Ejército.',
                ['documento' => 'Grado académico de posgrado de Diplomado'] + $this->gradual(['promocion_desde' => 2024, 'alumnos_emi_deben_realizar_curso_basico_en_primer_anio_de_teniente' => true])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla12Operativa(): array
    {
        return [
            ['CURSOS_PARACAIDISMO_CONDOR', 'II.a', 'Certificado de haber aprobado los cursos de especialidad militar de PARACAIDISMO Y CÓNDOR, que podrá ser realizado inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE);',
                ['documento' => 'Certificado de haber aprobado los cursos de Paracaidismo y Cóndor', 'parametros' => ['computable_hasta' => '30 de junio del año de la convocatoria', 'asigna_puntaje' => false],
                    'nota' => 'Se puede eximir por problemas de salud o accidente en actos del servicio (ver requisito de exención).']],
            ['CARGOS', 'II.b', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido dos (2) años, computables en días, meses y años, alguno de los siguientes cargos: 1. Comandante de Sección o Comandante de Compañía, Escuadrón o Batería de un Regimiento o Batallón; 2. Comandante de Grupo de Tarea Conjunto; 3. Instructor Militar en los siguientes cursos de especialidad militar: i. Curso Cóndor o Satinador; ii. Curso de Paracaidismo; iii. Curso de Andinismo; 4. Aviador o Coaviador.',
                ['documento' => 'Certificado de haber cumplido 2 años en alguno de los 4 cargos de la lista', 'emisor' => self::DPTO1, 'parametros' => ['cargos' => 4, 'anios_en_el_cargo' => 2]]],
            ['SIN_RECHAZO_CARGOS', 'II.c', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso b) desde los numerales 1 al 4;',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 4 del inciso b)', 'emisor' => self::DPTO1]],
            ['SIN_SEPARACION_POSGRADO', 'II.d', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'II.e', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'II.f', $this->textoFojas(), $this->fojasMuyBueno()],
            ['SIN_REPATRIACION', 'II.g', rtrim($this->textoRepatriado(), ';').';', ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['DISCIPLINA', 'II.h', '(*NOTA) Certificado emitido por el Departamento I - Personal del Ejército, de NO haber perdido un puntaje mayor a quince (15) puntos en disciplina acumulables a lo largo de toda la carrera hasta el momento de su presentación a proceso de ascenso (requisito a partir de la promoción de egreso 2024);',
                ['documento' => 'Certificado de no haber perdido más de 15 puntos en disciplina', 'emisor' => self::DPTO1] + $this->gradual(['puntos_maximos_acumulados_carrera' => 15, 'promocion_desde' => 2024])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla12Administrativa(): array
    {
        return [
            ['CURSOS_PARACAIDISMO_CONDOR', 'II.a', 'Certificado de haber aprobado los cursos de especialidad militar de PARACAIDISMO Y CÓNDOR, que podrá ser realizado inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE);',
                ['documento' => 'Certificado de haber aprobado los cursos de Paracaidismo y Cóndor', 'parametros' => ['computable_hasta' => '30 de junio del año de la convocatoria', 'asigna_puntaje' => false],
                    'nota' => 'Se puede eximir por problemas de salud o accidente en actos del servicio (ver requisito de exención).']],
            ['CARGOS', 'II.b', 'Certificado emitido por el Departamento I – Personal del Ejército de haber cumplido dos (2) años, computables en días, meses y años, alguno de los siguientes cargos: 1. Comandante de Sección o Comandante de Compañía, Escuadrón o Batería de un Regimiento o Batallón; 2. Comandante de Grupo de Tarea Conjunto; 3. Instructor Militar en los siguientes cursos de especialidad militar: i. Curso Cóndor o Satinador; ii. Curso de Paracaidismo; iii. Curso de Andinismo;',
                ['documento' => 'Certificado de haber cumplido 2 años en alguno de los 3 cargos de la lista', 'emisor' => self::DPTO1, 'parametros' => ['cargos' => 3, 'anios_en_el_cargo' => 2],
                    'nota' => 'A diferencia del área operativa, la lista no incluye «Aviador o Coaviador».']],
            ['SIN_RECHAZO_CARGOS', 'II.c', 'Certificado, emitido por el Departamento I - Personal del Ejército, de NO haber rechazado alguno de los cargos establecidos en el Inciso b) desde los numerales 1 al 3;',
                ['documento' => 'Certificado de no haber rechazado cargos (numerales 1 al 3 del inciso b)', 'emisor' => self::DPTO1]],
            ['SIN_SEPARACION_POSGRADO', 'II.d', $this->textoSeparado(), ['documento' => 'Certificado de no haber sido separado como cursante de posgrado', 'emisor' => self::CIME]],
            ['SIN_MATERIAS_REPROBADAS', 'II.e', $this->textoReprobado(), ['documento' => 'Certificado de no haber reprobado materias como cursante de posgrado', 'emisor' => self::CIME]],
            ['FOJAS_MUY_BUENO', 'II.f', 'Tener el atributo de «Muy Bueno», como promedio de calificación de sus fojas de concepto, en el grado correspondiente;', $this->fojasMuyBueno()],
            ['SIN_REPATRIACION', 'II.g', 'Certificado emitido por el Departamento I - Personal del Ejército, de NO haber sido repatriado de comisiones, misiones y cursos en el exterior por indisciplina, por no cumplir ciertos requisitos exigidos u otros, excepto por cierre de misión o evacuación médica autorizada;',
                ['documento' => 'Certificado de no haber sido repatriado', 'emisor' => self::DPTO1]],
            ['DISCIPLINA', 'II.h', '(*NOTA) Certificado emitido por el Departamento I - Personal del Ejército, de NO haber perdido un puntaje mayor a quince (15) puntos en disciplina acumulables a lo largo de toda la carrera hasta el momento de su presentación a proceso de ascenso (requisito a partir de la promoción de egreso 2024). (*NOTA). La postulación a la Escuela Militar de Ingeniería se la realizará en el tercer año del grado de Subteniente, previo cumplimiento de los requisitos establecidos en el inciso b), numerales 1, 2 y 3 del presente Artículo.',
                ['documento' => 'Certificado de no haber perdido más de 15 puntos en disciplina', 'emisor' => self::DPTO1]
                    + $this->gradual(['puntos_maximos_acumulados_carrera' => 15, 'promocion_desde' => 2024, 'postulacion_a_emi_en_tercer_anio_de_subteniente' => true])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function exencionDeCursos(): array
    {
        return [
            ['EXENCION_CURSOS', 'II.exencion', 'Se EXIMEN los cursos de Paracaidismo y Cóndor como REQUISITO DE ASCENSO al grado inmediato superior de Teniente cuando el personal presente problemas graves de salud o haya sufrido accidentes con daños permanentes ocasionados en actos del servicio en cumplimiento de los deberes, órdenes, reglamentos y leyes que regulan a las Fuerzas Armadas (demostraciones militares, comisiones del servicio, servicios de guardia, actos de instrucción, prácticas de tiro, operaciones militares y otros); para tal efecto, el personal interesado deberá presentar los siguientes documentos: 1. Solicitud por el conducto regular establecido. 2. Informe de Junta Médica e informes de las especialidades médicas emitidos por personal médico de los hospitales militares de la Corporación del Seguro Social Militar (Original), donde se especifique el diagnóstico y se certifique la imposibilidad médica del personal para realizar los cursos militares de Paracaidismo y Cóndor. 3. Informe del Comandante de Unidad, estableciendo que los problemas de salud se originaron por acciones en actos del servicio. Los documentos presentados por el personal interesado deberán ser elevados al Tribunal del Personal del Ejército, adjuntando Informe Técnico de la Sección de Ascensos e Informe Jurídico del Departamento I - Personal, para que dicho Tribunal emita Resolución conforme a sus competencias y atribuciones establecidas en la normativa pertinente',
                ['documento' => 'Solicitud, informe de Junta Médica e informe del Comandante de Unidad', 'emisor' => 'Tribunal del Personal del Ejército (emite la Resolución)',
                    'validacion' => 'condicion', 'nota' => 'Excepción al requisito de los cursos de Paracaidismo y Cóndor. Lo resuelve el Tribunal del Personal del Ejército con informe técnico de la Sección de Ascensos e informe jurídico del Departamento I - Personal.']],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function ascensoPorEgreso(): array
    {
        return [
            ['EGRESO', 'III', 'Al grado de Subteniente. Se conferirá el grado de Subteniente, al personal que concluyó su formación académica de pre grado en el Colegio Militar del Ejército, con la otorgación del Diploma Académico, extendido por la Universidad Militar. Para el personal que concluyó su formación académica en instituciones militares en el extranjero, la convalidación y homologación correspondiente será realizada ante la Universidad Militar.',
                ['documento' => 'Diploma Académico de pregrado', 'emisor' => 'Universidad Militar', 'nota' => 'Ascenso por egreso (art. 11, inciso a).']],
        ];
    }
}
