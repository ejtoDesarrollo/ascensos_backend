<?php

namespace Database\Seeders;

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Illuminate\Database\Seeder;

/**
 * Requisitos básicos del reglamento 2025 (art. 24, incisos a a h y parágrafo II). Se puede repetir: reemplaza los básicos de ese reglamento.
 * La vigencia de 60 días del parágrafo III aplica a todos los documentos salvo los certificados médico y psicodiagnóstico (que tienen la suya).
 * El parágrafo IV dice que se presentan en folder rotulado «REQUISITOS BÁSICOS», salvo la evaluación física, el examen intelectual y el
 * certificado ético-moral, que los provee la instancia competente.
 */
class RequisitosBasicos2025Seeder extends Seeder
{
    private const VIGENCIA_GENERAL = 60;

    public function run(): void
    {
        $reglamento = Reglamento::where('regl_anio', 2025)->first();

        if (! $reglamento) {
            return;
        }

        $articulo = $reglamento->secciones()->where('tipo', 'articulo')->where('numero', '24')->where('pagina_inicio', '<', 130)->first();

        $reglamento->requisitos()->where('tipo', 'basico')->delete();
        $orden = 0;

        foreach ($this->filas() as $fila) {
            RequisitoReglamento::create($fila + [
                'reglamento_id' => $reglamento->id, 'seccion_id' => $articulo?->id, 'tipo' => 'basico', 'orden' => ++$orden,
                'validacion' => 'documento', 'vigencia_dias' => self::VIGENCIA_GENERAL,
            ]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function filas(): array
    {
        $provisto = 'Lo provee la instancia competente (no va en el folder de requisitos básicos).';

        return [
            [
                'clave' => 'TIEMPO_SERVICIO', 'codigo' => 'I.a',
                'descripcion' => 'Tiempo de servicio real y efectivo en el grado militar o lo establecido para cada escalafón, con respaldo documental de «certificado de calificación de años de servicio» emitido por el Departamento I - Personal del Ejército.',
                'documento' => 'Certificado de calificación de años de servicio', 'emisor' => 'Departamento I - Personal del Ejército',
                'validacion' => 'automatica', 'nota' => 'Los años exigidos por grado están en `tiempos_servicio` (tablas 2 a 6).',
            ],
            [
                'clave' => 'DESEMPENO_PROFESIONAL', 'codigo' => 'I.b',
                'descripcion' => 'Desempeño profesional, consistente en la constancia documental presentada por el personal convocado a ascenso, en conformidad al GRUPO 3, parámetro «Desempeño Profesional».',
                'documento' => 'Constancia documental de desempeño profesional', 'emisor' => null,
            ],
            [
                'clave' => 'CERT_MEDICO', 'codigo' => 'I.c.1',
                'descripcion' => 'Certificado médico con el atributo de «APTO», emitido por un Médico Operativo del Ejército o por médico de los Hospitales Militares de la Corporación del Seguro Social Militar (COSSMIL) o de la Caja Nacional de Salud (CNS), según corresponda. La vigencia de este certificado no deberá sobrepasar los treinta (30) días previos a la fecha de presentación al proceso de ascenso.',
                'documento' => 'Certificado médico con atributo «APTO»', 'emisor' => 'Médico Operativo del Ejército, o médico de los Hospitales Militares de COSSMIL o de la CNS',
                'vigencia_dias' => 30,
            ],
            [
                'clave' => 'CERT_PSICODIAGNOSTICO', 'codigo' => 'I.c.2',
                'descripcion' => 'Certificado de evaluación psicodiagnóstica emitido por el gabinete psicológico del Ejército. La vigencia de este certificado no deberá sobrepasar los ciento veinte (120) días previos a la fecha de presentación al proceso de ascenso.',
                'documento' => 'Certificado de evaluación psicodiagnóstica', 'emisor' => 'Gabinete psicológico del Ejército',
                'vigencia_dias' => 120,
            ],
            [
                'clave' => 'EVALUACION_FISICA', 'codigo' => 'I.c.3',
                'descripcion' => 'Certificado con atributo de «APROBADO» en la evaluación física militar emitida por el Departamento III – Operaciones, en conformidad al GRUPO 5, parámetro «Evaluación Físico Militar».',
                'documento' => 'Certificado «APROBADO» en la evaluación física militar', 'emisor' => 'Departamento III – Operaciones', 'nota' => $provisto,
            ],
            [
                'clave' => 'EXAMEN_INTELECTUAL', 'codigo' => 'I.c.4',
                'descripcion' => 'Certificado con atributo de «APROBADO» en el examen intelectual emitido por el Comando de Institutos Militares del Ejército, en conformidad al GRUPO 4, parámetro «Examen Intelectual».',
                'documento' => 'Certificado «APROBADO» en el examen intelectual', 'emisor' => 'Comando de Institutos Militares del Ejército', 'nota' => $provisto,
            ],
            [
                'clave' => 'ANTECEDENTES_DISCIPLINARIOS', 'codigo' => 'I.d',
                'descripcion' => 'Antecedentes disciplinarios, consistente en un certificado de «Reporte de faltas disciplinarias y castigos del personal» expedido por el Departamento I - Personal del Ejército.',
                'documento' => 'Reporte de faltas disciplinarias y castigos del personal', 'emisor' => 'Departamento I - Personal del Ejército',
            ],
            [
                'clave' => 'SIN_PLIEGO_NI_SENTENCIA', 'codigo' => 'I.e',
                'descripcion' => 'No tener pliego de cargo ejecutoriado, ni sentencia condenatoria ejecutoriada en materia penal, ordinaria o militar, certificado mediante los documentos de los numerales 1 a 3.',
                'documento' => null, 'emisor' => null, 'validacion' => 'condicion', 'vigencia_dias' => null,
                'nota' => 'Se comprueba con los tres certificados siguientes (e.1, e.2 y e.3).',
            ],
            [
                'clave' => 'SOLVENCIA_FISCAL', 'codigo' => 'I.e.1',
                'descripcion' => 'Certificado de Solvencia Fiscal emitido por la Contraloría General del Estado, para el ascenso a los Grados de Suboficial Mayor, Suboficial Maestre, Coronel y General.',
                'documento' => 'Certificado de Solvencia Fiscal', 'emisor' => 'Contraloría General del Estado',
                'aplica_a' => 'Ascenso a Suboficial Mayor, Suboficial Maestre, Coronel y General',
            ],
            [
                'clave' => 'REJAP_PLIEGO', 'codigo' => 'I.e.2',
                'descripcion' => 'Certificado de Registro Judicial de Antecedentes Penales (REJAP.) concordante con el Inciso g) del presente artículo.',
                'documento' => 'Certificado REJAP', 'emisor' => null, 'nota' => 'Es el mismo certificado del inciso g).',
            ],
            [
                'clave' => 'CERT_JUSTICIA_MILITAR', 'codigo' => 'I.e.3',
                'descripcion' => 'Certificados emitidos por el Tribunal Supremo de Justicia Militar y Tribunal Permanente de Justicia Militar, que acrediten no haber tenido sentencia condenatoria ejecutoriada en su contra.',
                'documento' => 'Certificados de no tener sentencia condenatoria ejecutoriada', 'emisor' => 'Tribunal Supremo de Justicia Militar y Tribunal Permanente de Justicia Militar',
            ],
            [
                'clave' => 'ETICO_MORAL', 'codigo' => 'I.f',
                'descripcion' => 'Observancia de los principios ético - morales, certificado documentalmente por la Inspectoría General del Ejército, sin considerar antecedentes disciplinarios, en apego al Artículo 8° de la Constitución Política del Estado y concordante con el Código de Ética de las Fuerzas Armadas.',
                'documento' => 'Certificado de observancia de los principios ético - morales', 'emisor' => 'Inspectoría General del Ejército', 'nota' => $provisto,
            ],
            [
                'clave' => 'REJAP', 'codigo' => 'I.g',
                'descripcion' => 'Certificado del Registro Judicial de Antecedentes Penales (REJAP.), en el que no registra sentencia condenatoria ejecutoriada, declaratoria de rebeldía o suspensión condicional del proceso.',
                'documento' => 'Certificado REJAP', 'emisor' => null,
            ],
            [
                'clave' => 'CERT_NO_VIOLENCIA', 'codigo' => 'I.h',
                'descripcion' => 'Certificado de no tener antecedentes de Violencia Contra la Mujer o Cualquier Miembro de su Familia (SIPPASE.), actual Certificado de No Violencia (CENVI.).',
                'documento' => 'Certificado de No Violencia (CENVI, antes SIPPASE)', 'emisor' => null,
            ],
            [
                'clave' => 'POSTULACION_UNICA', 'codigo' => 'II',
                'descripcion' => 'Para el ascenso al grado de General de Brigada y Suboficial Maestre, los postulantes que cumplan con los requisitos sólo podrán postularse por una sola vez.',
                'documento' => null, 'emisor' => null, 'validacion' => 'condicion', 'vigencia_dias' => null,
                'aplica_a' => 'Ascenso a General de Brigada y a Suboficial Maestre',
            ],
        ];
    }
}
