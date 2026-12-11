<?php

namespace Database\Seeders;

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Illuminate\Database\Seeder;

/**
 * Requisitos de ascenso del reglamento 2025 (art. 25, incisos a a n). Se puede repetir: reemplaza los de tipo `ascenso` de ese reglamento.
 * El texto se copió tal cual; las incoherencias del original se anotan en `nota` y no se corrigen.
 * Parágrafo II: vigencia de 60 días. Parágrafo III: se presentan en folder rotulado «REQUISITOS DE ASCENSO».
 */
class RequisitosAscenso2025Seeder extends Seeder
{
    private const VIGENCIA = 60;

    public function run(): void
    {
        $reglamento = Reglamento::where('regl_anio', 2025)->first();

        if (! $reglamento) {
            return;
        }

        $articulo = $reglamento->secciones()->where('tipo', 'articulo')->where('numero', '25')->where('pagina_inicio', '<', 130)->first();

        $reglamento->requisitos()->where('tipo', 'ascenso')->delete();
        $orden = 0;

        foreach ($this->filas() as $fila) {
            RequisitoReglamento::create($fila + [
                'reglamento_id' => $reglamento->id, 'seccion_id' => $articulo?->id, 'tipo' => 'ascenso', 'orden' => ++$orden,
                'validacion' => 'documento', 'vigencia_dias' => self::VIGENCIA,
            ]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function filas(): array
    {
        $dpto1 = 'Departamento I - Personal del Ejército';

        return [
            [
                'clave' => 'CONVOCATORIA', 'codigo' => 'I.a',
                'descripcion' => 'Ser convocado para el ascenso al grado o nivel inmediato superior por el Comando General del Ejército a través de la Directiva Específica de Convocatoria de Ascenso para el Personal del Ejército.',
                'documento' => 'Directiva Específica de Convocatoria de Ascenso', 'emisor' => 'Comando General del Ejército',
                'validacion' => 'automatica', 'vigencia_dias' => null, 'nota' => 'Se refleja en la proyección y la convocatoria del sistema.',
            ],
            [
                'clave' => 'PERMANENCIA_EN_GRADO', 'codigo' => 'I.b',
                'descripcion' => 'Presentar certificado de haber cumplido con los años de permanencia estipulados para cada grado o nivel, según corresponda conforme el Inciso a) del artículo 26 (Requisitos Básicos), del presente reglamento.',
                'documento' => 'Certificado de años de permanencia en el grado o nivel', 'emisor' => null, 'validacion' => 'automatica',
                'nota' => 'El texto original remite al «artículo 26»; los requisitos básicos están en el artículo 24 (inciso a). Se copió tal cual.',
            ],
            [
                'clave' => 'SIN_EXCESO_DEMERITOS', 'codigo' => 'I.c',
                'descripcion' => 'Presentar certificado de NO haber excedido el puntaje máximo en deméritos en el grado o nivel, conforme al Inciso d) del artículo 24 (Requisitos Básicos), del presente reglamento, consistente en el «Reporte de faltas disciplinarias y castigos del personal».',
                'documento' => 'Reporte de faltas disciplinarias y castigos del personal (sin exceso de deméritos)', 'emisor' => $dpto1,
            ],
            [
                'clave' => 'SIN_RETIRO_BAJA_EXONERACION', 'codigo' => 'I.d',
                'descripcion' => 'Presentar certificado de NO encontrarse en situación de retiro obligatorio, baja o exoneración del cargo al momento de su presentación al proceso de ascenso al grado o nivel inmediato superior, emitido por el Departamento I - Personal.',
                'documento' => 'Certificado de no estar en retiro obligatorio, baja o exoneración', 'emisor' => 'Departamento I - Personal',
                'nota' => 'El inciso n) repite este requisito casi con las mismas palabras; se cargan los dos tal como están.',
            ],
            [
                'clave' => 'SIN_VULNERAR_DDHH', 'codigo' => 'I.e',
                'descripcion' => 'Presentar certificado de NO haber vulnerado derechos humanos emitido por el Ministerio de Defensa.',
                'documento' => 'Certificado de no haber vulnerado derechos humanos', 'emisor' => 'Ministerio de Defensa',
            ],
            [
                'clave' => 'DECLARACION_BIENES_RENTAS', 'codigo' => 'I.f',
                'descripcion' => 'Presentar certificado de declaración jurada de bienes y rentas emitido por la Contraloría General del Estado.',
                'documento' => 'Certificado de declaración jurada de bienes y rentas', 'emisor' => 'Contraloría General del Estado',
            ],
            [
                'clave' => 'SIN_CARGOS_DE_CUENTA', 'codigo' => 'I.g',
                'descripcion' => 'Presentar certificado de NO tener cargos de cuenta en instancias administrativas y financieras en el: 1. Ministerio de Defensa; 2. Comando General del Ejército, de acuerdo con el siguiente detalle: Departamento IV – Logística, Departamento V - AC/OC., Comando de Producción del Ejército, Dirección General de Bienes Patrimonio e Infraestructura del Ejército, Dirección General Administrativa y Financiera del Ejército y Unidades Educativas del Ejército; certificado por la Inspectoría General del Ejército; 3. Corporación de las Fuerzas Armadas para el Desarrollo Nacional (COFADENA); 4. Corporación del Seguro Social Militar (COSSMIL).',
                'documento' => 'Certificados de no tener cargos de cuenta (Ministerio de Defensa, Comando General del Ejército, COFADENA, COSSMIL)',
                'emisor' => 'Ministerio de Defensa; Inspectoría General del Ejército (por el Comando General del Ejército); COFADENA; COSSMIL',
            ],
            [
                'clave' => 'TITULO_ACADEMICO', 'codigo' => 'I.h',
                'descripcion' => 'Presentar Título Profesional o de Técnico Superior, según corresponda; a partir de la promoción de egreso 2010: 1. Para la Categoría Oficiales del Escalafón de Armas, presentar el Diploma Académico de Licenciado en Ciencias y Artes Militares Terrestres otorgado por la Universidad Militar (UNIMIL.) hasta la promoción 2009; 2. Para la Categoría Suboficiales y Sargentos del Escalafón de Armas, presentar el Diploma Académico de Técnico Superior en Ciencias y Artes Militares Terrestres, Topografía y Artes Musicales según corresponda otorgado por la Universidad Militar (UNIMIL.) hasta la promoción 2009.',
                'documento' => 'Título Profesional o de Técnico Superior (Diploma Académico)', 'emisor' => 'Universidad Militar (UNIMIL.)',
                'aplica_a' => 'Oficiales, Suboficiales y Sargentos del Escalafón de Armas',
                'nota' => 'El texto dice «a partir de la promoción de egreso 2010» y también «hasta la promoción 2009»; se copió tal cual y debe aclararlo el área.',
            ],
            [
                'clave' => 'PROMEDIO_FOJAS_CONCEPTO', 'codigo' => 'I.i',
                'descripcion' => 'Contar con un promedio igual o superior a setenta y un (71) puntos en las Fojas de Concepto que el personal convocado a ascenso presentará al momento de someterse al proceso de ascenso; certificado por el Departamento I - Personal del Ejército.',
                'documento' => 'Certificado de promedio de Fojas de Concepto (mínimo 71 puntos)', 'emisor' => $dpto1,
            ],
            [
                'clave' => 'DECLARACION_AUTENTICIDAD', 'codigo' => 'I.j',
                'descripcion' => 'Presentar la Declaración Jurada de Autenticidad de documentos de acuerdo con formato a ser publicado oportunamente por el Departamento I – Personal del Ejército.',
                'documento' => 'Declaración Jurada de Autenticidad de documentos', 'emisor' => null,
                'nota' => 'El formato lo publica el Departamento I - Personal del Ejército.',
            ],
            [
                'clave' => 'TIEMPO_MAXIMO_DISPONIBILIDAD', 'codigo' => 'I.k',
                'descripcion' => 'Presentar certificado emitido por el Departamento I - Personal de NO haber sobrepasado el tiempo máximo de permanencia en las letras «D» y «E» de disponibilidad. En el caso de la letra «C» se procederá de acuerdo con establecido en el Artículo 85, inciso c, numeral 3, literal c de la Ley N° 1405.',
                'documento' => 'Certificado de no haber sobrepasado el tiempo máximo en disponibilidad D y E', 'emisor' => $dpto1,
            ],
            [
                'clave' => 'SIN_DISPONIBILIDAD_E', 'codigo' => 'I.l',
                'descripcion' => 'Presentar certificado de NO encontrarse destinado en la letra «E» de Disponibilidad durante el proceso de ascenso, de acuerdo con el artículo 85, inciso c), numeral 3), literal e), de la Ley N° 1405, emitido por el Departamento I - Personal del Ejército. Para el personal que estuvo destinado a la Letra «E» de Disponibilidad, deberá acreditar, con documentación respaldatoria legalizada, la culminación de su proceso.',
                'documento' => 'Certificado de no estar destinado en la letra «E» de disponibilidad', 'emisor' => $dpto1,
            ],
            [
                'clave' => 'SIN_PROCESO_NI_SANCION_DISCIPLINARIA', 'codigo' => 'I.m',
                'descripcion' => 'Presentar certificado de NO encontrarse en proceso disciplinario emitido por el Departamento I - Personal del Ejército, ni cumpliendo sanción disciplinaria de pérdida de antigüedad en el grado para efectos de ascenso con relación a su promoción de egreso, ni con destino temporal por razones de orden disciplinario en la Letra «B» de Disponibilidad, al momento de su presentación al proceso de ascenso. Concluido el tiempo de sanción disciplinaria y cumplidos los requisitos de ascenso del presente reglamento, podrá ser promovido al grado inmediato superior, con antigüedad a la fecha correspondiente.',
                'documento' => 'Certificado de no estar en proceso ni sanción disciplinaria', 'emisor' => $dpto1,
            ],
            [
                'clave' => 'SIN_RETIRO_BAJA_EXONERACION_2', 'codigo' => 'I.n',
                'descripcion' => 'Presentar certificado de NO encontrarse en situación de retiro obligatorio, baja o exoneración según corresponda, al momento de su presentación al proceso de ascenso al grado o nivel inmediato superior, emitido por el Departamento I Personal del Ejército.',
                'documento' => 'Certificado de no estar en retiro obligatorio, baja o exoneración', 'emisor' => $dpto1,
                'nota' => 'Repite el inciso d); se cargó tal como está.',
            ],
        ];
    }
}
