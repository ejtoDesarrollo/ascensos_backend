<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\CargaRequisitosEspecificos;
use Illuminate\Database\Seeder;

/**
 * Requisitos específicos de los escalafones de Servicios y Civil, reglamento 2025: art. 31 (Oficiales Superiores de Servicios, tablas 20 y 21),
 * art. 32 (Oficiales Subalternos de Servicios, tablas 22 y 23), art. 33 (Suboficiales y Sargentos de Servicios, tablas 24 a 27) y
 * art. 34 (Escalafón Civil por sub escalafón, tablas 28 a 31). Estas tablas no se dividen por área. Se puede repetir: reemplaza los de cada artículo.
 * El texto se copió tal cual. Las marcas «(*NOTA)» de estos artículos rigen «a partir de la gestión 2024» (no por promoción de egreso).
 */
class RequisitosServiciosCivil2025Seeder extends Seeder
{
    use CargaRequisitosEspecificos;

    private const HASTA_JUNIO = '30 de junio del año de la convocatoria';

    public function run(): void
    {
        $this->cargarEspecificos('31', 'servicios', 'Oficiales Superiores', 500, [
            ['Mayor', 'Teniente Coronel', null, $this->tabla20(), 'TCNL'],
            ['Capitán', 'Mayor', null, $this->tabla21(), 'MAYO'],
        ]);

        $diploma = 'Diploma de haber aprobado un curso de Especialización o Diplomado (nivel Posgrado), de acuerdo con su especialidad, en el grado.';

        $this->cargarEspecificos('32', 'servicios', 'Oficiales Subalternos', 600, [
            ['Teniente', 'Capitán', null, $this->tablaTituloYDiploma('I', 'Presentar copia legalizada del Título Profesional otorgado por una Universidad del Sistema de la Universidad Boliviana o por el Ministerio de Educación', $diploma), 'CAPI'],
            ['Subteniente', 'Teniente', null, $this->tablaTituloYDiploma('II', 'Presentar copia legalizada del Título Profesional acreditado por el Sistema de la Universidad Boliviana o Ministerio de Educación.', $diploma), 'TENI'],
        ]);

        $this->cargarEspecificos('33', 'servicios', 'Suboficiales y Sargentos', 700, [
            ['Suboficial Inicial', 'Suboficial Segundo', null, $this->tabla24(), 'SSEG'],
            ['Sargento Primero', 'Suboficial Inicial', null, $this->tabla25(), 'SINI'],
            ['Sargento Segundo', 'Sargento Primero', null, $this->tablaTituloYActualizacion('III'), 'GPRI'],
            ['Sargento Inicial', 'Sargento Segundo', null, $this->tablaTituloYActualizacion('IV'), 'GSEG'],
        ]);

        $this->cargarEspecificos('34', 'civil', 'Escalafón Civil', 800, [
            [null, null, null, $this->tabla28(), 'PROF', 'Sub escalafón Profesional'],
            [null, null, null, $this->tabla29(), 'TEC', 'Sub escalafón Técnico'],
            [null, null, null, $this->tabla30(), 'ADM', 'Sub escalafón Administrativo'],
            [null, null, null, $this->tabla31(), 'APAD', 'Sub escalafón de Apoyo Administrativo'],
        ]);
    }

    /** Requisito de frontera con las marcas «(*NOTA)» y el cómputo hasta el 30 de junio, desde la gestión 2024. */
    private function frontera(string $codigo, string $texto, int $anios): array
    {
        return ['FRONTERA', $codigo, $texto,
            ['documento' => 'Certificado de servicio en frontera', 'emisor' => self::DPTO1] + $this->gradual(['anios_en_frontera' => $anios, 'gestion_desde' => 2024, 'computable_hasta' => self::HASTA_JUNIO, 'asigna_puntaje' => false])];
    }

    private function tituloLegalizado(string $codigo, string $texto): array
    {
        return ['TITULO_PROFESIONAL', $codigo, $texto,
            ['documento' => 'Copia legalizada del Título Profesional', 'emisor' => 'Universidad del Sistema de la Universidad Boliviana o Ministerio de Educación']];
    }

    private function rpa(string $codigo, string $texto): array
    {
        return ['RPA_MATRICULA', $codigo, $texto, ['documento' => 'Registro Público de Abogados (RPA.) o Matrícula Profesional según corresponda']];
    }

    private function tituloTecnico(string $codigo): array
    {
        return ['TITULO_TECNICO_SUPERIOR', $codigo, 'Presentar copia legalizada del Título de Técnico Superior otorgado por una Universidad del Sistema de la Universidad Boliviana o por el Ministerio de Educación.',
            ['documento' => 'Copia legalizada del Título de Técnico Superior', 'emisor' => 'Universidad del Sistema de la Universidad Boliviana o Ministerio de Educación']];
    }

    private function actualizacion(string $codigo): array
    {
        return ['DIPLOMA_ACTUALIZACION', $codigo, 'Presentar Diploma de haber aprobado un curso de Actualización, de acuerdo con su especialidad, en el grado.',
            ['documento' => 'Diploma de curso de Actualización de acuerdo con su especialidad']];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla20(): array
    {
        return [
            $this->frontera('I.a', '(*NOTA) Haber cumplido con dos (2) años de servicio en frontera (en el grado de Mayor), para ascender al grado de Teniente Coronel de Servicios (a partir de la gestión 2024), los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 2),
            $this->tituloLegalizado('I.b', 'Presentar copia legalizada del Título Profesional otorgado por una Universidad del Sistema de la Universidad Boliviana o por el Ministerio de Educación.'),
            $this->rpa('I.c', 'Presentar el Registro Público de Abogados (RPA.) o Matricula Profesional según corresponda'),
            ['MAESTRIA', 'I.d', '(*NOTA) Presentar Diploma de haber aprobado una Maestría de acuerdo con su especialidad, en el grado (a partir de la gestión 2024)',
                ['documento' => 'Diploma de Maestría de acuerdo con su especialidad'] + $this->gradual(['gestion_desde' => 2024])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla21(): array
    {
        return [
            $this->frontera('II.a', '(*NOTA) Haber cumplido con tres (3) años de servicio en frontera (desde el grado de Subteniente hasta Capitán), para ascender al grado de Mayor de Servicios (a partir de la gestión 2024), los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 3),
            $this->tituloLegalizado('II.b', 'Presentar copia legalizada del Título Profesional otorgado por una Universidad del Sistema de la Universidad Boliviana o por el Ministerio de Educación.'),
            $this->rpa('II.c', 'Presentar el Registro Público de Abogados (RPA.) o Matricula Profesional según corresponda'),
            ['DIPLOMA_POSGRADO', 'II.d', 'Presentar Diploma de haber aprobado un curso de Especialización o Diplomado (nivel Posgrado) de acuerdo con su especialidad, en el grado.',
                ['documento' => 'Diploma de curso de Especialización o Diplomado (nivel Posgrado)']],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tablaTituloYDiploma(string $parrafo, string $titulo, string $diploma): array
    {
        return [
            $this->tituloLegalizado("{$parrafo}.a", $titulo),
            ['DIPLOMA_POSGRADO', "{$parrafo}.b", "Presentar {$diploma}", ['documento' => 'Diploma de curso de Especialización o Diplomado (nivel Posgrado)']],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla24(): array
    {
        return [
            $this->frontera('I.a', '(*NOTA) Haber cumplido con dos (2) años de servicio en frontera (en el grado de Suboficial Inicial), para ascender al grado de Suboficial Segundo de Servicios (a partir de la gestión 2024), los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 2),
            $this->tituloTecnico('I.b'),
            $this->actualizacion('I.c'),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla25(): array
    {
        return [
            $this->frontera('II.a', '(*NOTA) Haber cumplido con tres (3) años de servicio en frontera (desde el grado de Sargento Inicial hasta Sargento Primero), para ascender al grado de Suboficial Inicial de Servicios (a partir de la gestión 2024), los días, meses y años de servicio en frontera se computarán inclusive hasta el 30 de junio del año de su convocatoria (solo como cumplimiento de requisito de ascenso, SIN ASIGNACIÓN DE PUNTAJE).', 3),
            $this->tituloTecnico('II.b'),
            $this->actualizacion('II.c'),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tablaTituloYActualizacion(string $parrafo): array
    {
        return [
            $this->tituloLegalizado("{$parrafo}.a", 'Presentar copia legalizada del Título Profesional otorgado por una Universidad del Sistema de la Universidad Boliviana o por el Ministerio de Educación.'),
            $this->actualizacion("{$parrafo}.b"),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla28(): array
    {
        return [
            $this->tituloLegalizado('I.a', 'Presentar copia legalizada del Título Profesional otorgado por una Universidad del Sistema de la Universidad Boliviana o por el Ministerio de Educación.'),
            $this->rpa('I.b', 'Presentar el Registro Público de Abogados (RPA.) o Matricula Profesional según corresponda.'),
            ['MAESTRIA', 'I.c', '(*NOTA) Presentar Diploma de haber aprobado una Maestría de acuerdo con su especialidad, en el nivel (a partir de la gestión 2024).',
                ['documento' => 'Diploma de Maestría de acuerdo con su especialidad'] + $this->gradual(['gestion_desde' => 2024])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla29(): array
    {
        return [
            $this->tituloTecnico('II.a'),
            $this->rpa('II.b', 'Presentar el Registro Público de Abogados (RPA.) o Matricula Profesional según corresponda.'),
            ['DIPLOMA_CURSO', 'II.c', '(*NOTA) Presentar Diploma de haber aprobado un curso de acuerdo con su especialidad, en el nivel (a partir de la gestión 2024).',
                ['documento' => 'Diploma de curso de acuerdo con su especialidad'] + $this->gradual(['gestion_desde' => 2024])],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla30(): array
    {
        return [
            ['CERTIFICADO_CURSO', 'III.a', 'Presentar Certificado de haber aprobado un curso de Capacitación y/o Especialización de acuerdo con su especialidad en cada Nivel.',
                ['documento' => 'Certificado de curso de Capacitación y/o Especialización']],
            ['TITULO_BACHILLER', 'III.b', 'Presentar Título de Bachiller otorgado por el Sistema de la Universidad Boliviana o Ministerio de Educación y/o Certificado en el área administrativa expedida por los institutos comerciales.',
                ['documento' => 'Título de Bachiller y/o certificado en el área administrativa', 'emisor' => 'Sistema de la Universidad Boliviana, Ministerio de Educación o institutos comerciales']],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function tabla31(): array
    {
        return [
            ['CERTIFICADO_CURSO', 'IV.a', 'Presentar Certificado de haber aprobado un curso de Capacitación y/o Especialización de acuerdo con su especialidad en cada Nivel.',
                ['documento' => 'Certificado de curso de Capacitación y/o Especialización']],
            ['CERTIFICADO_TRABAJO', 'IV.b', 'Presentar Certificado de Trabajo en el área de Apoyo Administrativo, formación y mano de obra calificada, conducción de automotores y otros.',
                ['documento' => 'Certificado de Trabajo en el área de Apoyo Administrativo']],
        ];
    }
}
