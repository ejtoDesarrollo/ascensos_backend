<?php

namespace App\Services;

use App\Models\Reglamento;
use App\Models\ReglamentoDocumento;
use App\Models\RequisitoReglamento;
use App\Models\TiempoServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * Documento JSON con las reglas de un reglamento: sus requisitos y sus tiempos de servicio. El documento se guarda completo (`jsonb`)
 * con la versión de su esquema, y un adaptador por versión lo proyecta a las tablas que consulta el sistema. Cuando un reglamento nuevo
 * traiga otra estructura, se escribe otro adaptador (otra versión de esquema) sin tocar las tablas.
 *
 * Esquema 1: { esquema_version, reglamento: {anio, codigo}, tiempos_servicio: [...], requisitos: [...] }. Cada requisito se identifica por su
 * `clave` (estable entre reglamentos) y apunta a su artículo por número y página, no por identificador, para que sobreviva a recargar el texto.
 */
class CargadorDeReglas
{
    public const TIPO = 'reglas';

    public const ESQUEMA_ACTUAL = 1;

    /** Estado de revisión de un requisito frente al texto oficial del reglamento. */
    public const ESTADOS = ['sin_verificar', 'verificado', 'heredado', 'modificado', 'nuevo'];

    /** @return array<string, mixed> El documento esquema 1 con las reglas hoy cargadas en las tablas. */
    public function exportar(Reglamento $reglamento): array
    {
        return [
            'esquema_version' => self::ESQUEMA_ACTUAL,
            'reglamento' => ['anio' => $reglamento->regl_anio, 'codigo' => $reglamento->regl_codigoreglto],
            'tiempos_servicio' => $reglamento->tiempos()->get()->map(fn (TiempoServicio $t) => [
                'tabla' => $t->tabla, 'escalafon' => $t->escalafon, 'categoria' => $t->categoria, 'grado' => $t->grado,
                'grado_abreviatura' => $t->grado_abreviatura, 'anios' => $t->anios, 'condicion' => $t->condicion,
            ])->all(),
            'requisitos' => $reglamento->requisitos()->with('seccion:id,numero,pagina_inicio')->get()->map(fn (RequisitoReglamento $r) => [
                'clave' => $r->clave, 'tipo' => $r->tipo, 'codigo' => $r->codigo, 'estado' => 'sin_verificar',
                'escalafon' => $r->escalafon, 'categoria' => $r->categoria, 'grado_origen' => $r->grado_origen, 'grado_destino' => $r->grado_destino, 'area' => $r->area,
                'descripcion' => $r->descripcion, 'documento' => $r->documento, 'emisor' => $r->emisor, 'validacion' => $r->validacion,
                'vigencia_dias' => $r->vigencia_dias, 'aplica_a' => $r->aplica_a, 'parametros' => $r->parametros, 'nota' => $r->nota,
                'articulo' => $r->seccion ? ['numero' => $r->seccion->numero, 'pagina' => $r->seccion->pagina_inicio] : null,
            ])->all(),
        ];
    }

    /**
     * Valida el documento sin guardar nada.
     *
     * @param  array<string, mixed>  $documento
     * @return array<int, string> Los errores encontrados (vacío si es válido).
     */
    public function validar(array $documento): array
    {
        if (($documento['esquema_version'] ?? null) !== self::ESQUEMA_ACTUAL) {
            return ['La versión de esquema '.json_encode($documento['esquema_version'] ?? null).' no está soportada (se espera '.self::ESQUEMA_ACTUAL.').'];
        }

        $validador = Validator::make($documento, [
            'reglamento.anio' => ['required', 'integer'],
            'reglamento.codigo' => ['nullable', 'string'],
            'tiempos_servicio' => ['present', 'array'],
            'tiempos_servicio.*.tabla' => ['required', 'string'],
            'tiempos_servicio.*.escalafon' => ['required', 'string'],
            'tiempos_servicio.*.categoria' => ['required', 'string'],
            'tiempos_servicio.*.grado' => ['required', 'string'],
            'tiempos_servicio.*.grado_abreviatura' => ['nullable', 'string'],
            'tiempos_servicio.*.anios' => ['nullable', 'integer', 'min:0'],
            'tiempos_servicio.*.condicion' => ['nullable', 'string'],
            'requisitos' => ['present', 'array'],
            'requisitos.*.clave' => ['required', 'string', 'distinct'],
            'requisitos.*.tipo' => ['required', 'in:'.implode(',', RequisitoReglamento::TIPOS)],
            'requisitos.*.codigo' => ['required', 'string'],
            'requisitos.*.estado' => ['required', 'in:'.implode(',', self::ESTADOS)],
            'requisitos.*.descripcion' => ['required', 'string'],
            'requisitos.*.validacion' => ['required', 'in:'.implode(',', RequisitoReglamento::VALIDACIONES)],
            'requisitos.*.vigencia_dias' => ['nullable', 'integer', 'min:0'],
            'requisitos.*.parametros' => ['nullable', 'array'],
            'requisitos.*.articulo' => ['nullable', 'array'],
            'requisitos.*.articulo.numero' => ['required_with:requisitos.*.articulo', 'string'],
            'requisitos.*.articulo.pagina' => ['required_with:requisitos.*.articulo', 'integer'],
        ]);

        return $validador->errors()->all();
    }

    /**
     * Guarda el documento completo y lo proyecta a las tablas, reemplazando las reglas que tuviera ese reglamento.
     *
     * @param  array<string, mixed>  $documento
     * @return array{reglamento: Reglamento, requisitos: int, tiempos: int, sin_articulo: int}
     */
    public function cargar(array $documento): array
    {
        $errores = $this->validar($documento);

        if ($errores) {
            throw new InvalidArgumentException("El documento de reglas no es válido:\n- ".implode("\n- ", array_unique($errores)));
        }

        $reglamento = Reglamento::where('regl_anio', $documento['reglamento']['anio'])->first();

        if (! $reglamento) {
            throw new InvalidArgumentException("No existe el reglamento del año {$documento['reglamento']['anio']}: cargue primero su texto.");
        }

        app(VersionesDeReglamento::class)->asegurarEditable($reglamento);

        return DB::transaction(function () use ($reglamento, $documento) {
            ReglamentoDocumento::updateOrCreate(
                ['reglamento_id' => $reglamento->id, 'tipo' => self::TIPO],
                ['esquema_version' => $documento['esquema_version'], 'contenido' => $documento, 'hash' => hash('sha256', json_encode($documento, JSON_UNESCAPED_UNICODE))],
            );

            return ['reglamento' => $reglamento] + $this->proyectarEsquema1($reglamento, $documento);
        });
    }

    /**
     * Adaptador del esquema 1: pasa el documento a las tablas `tiempos_servicio` y `requisitos_reglamento`.
     *
     * @param  array<string, mixed>  $documento
     * @return array{requisitos: int, tiempos: int, sin_articulo: int}
     */
    private function proyectarEsquema1(Reglamento $reglamento, array $documento): array
    {
        $reglamento->requisitos()->delete();
        $reglamento->tiempos()->delete();

        foreach ($documento['tiempos_servicio'] as $orden => $t) {
            TiempoServicio::create([
                'reglamento_id' => $reglamento->id, 'tabla' => $t['tabla'], 'escalafon' => $t['escalafon'], 'categoria' => $t['categoria'], 'grado' => $t['grado'],
                'grado_abreviatura' => $t['grado_abreviatura'] ?? null, 'anios' => $t['anios'] ?? null, 'condicion' => $t['condicion'] ?? null, 'orden' => $orden + 1,
            ]);
        }

        $articulos = $reglamento->secciones()->where('tipo', 'articulo')->get(['id', 'numero', 'pagina_inicio'])
            ->mapWithKeys(fn ($s) => [$s->numero.'|'.$s->pagina_inicio => $s->id]);

        $sinArticulo = 0;

        foreach ($documento['requisitos'] as $orden => $r) {
            $seccionId = isset($r['articulo']) ? $articulos->get($r['articulo']['numero'].'|'.$r['articulo']['pagina']) : null;
            $sinArticulo += isset($r['articulo']) && ! $seccionId ? 1 : 0;

            RequisitoReglamento::create([
                'reglamento_id' => $reglamento->id, 'seccion_id' => $seccionId, 'tipo' => $r['tipo'], 'clave' => $r['clave'], 'codigo' => $r['codigo'], 'orden' => $orden + 1,
                'escalafon' => $r['escalafon'] ?? null, 'categoria' => $r['categoria'] ?? null, 'grado_origen' => $r['grado_origen'] ?? null,
                'grado_destino' => $r['grado_destino'] ?? null, 'area' => $r['area'] ?? null, 'descripcion' => $r['descripcion'],
                'documento' => $r['documento'] ?? null, 'emisor' => $r['emisor'] ?? null, 'validacion' => $r['validacion'],
                'vigencia_dias' => $r['vigencia_dias'] ?? null, 'aplica_a' => $r['aplica_a'] ?? null, 'parametros' => $r['parametros'] ?? null, 'nota' => $r['nota'] ?? null,
            ]);
        }

        return ['requisitos' => count($documento['requisitos']), 'tiempos' => count($documento['tiempos_servicio']), 'sin_articulo' => $sinArticulo];
    }
}
