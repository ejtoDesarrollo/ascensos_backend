<?php

namespace App\Services;

use App\Models\Reglamento;
use App\Models\ReglamentoPagina;
use App\Models\ReglamentoSeccion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Carga el texto de un reglamento desde los archivos `.md` de la documentación (cada página va bajo una marca
 * `**[Página N del PDF]**`). Guarda el texto por página tal cual y arma el árbol de secciones (título, capítulo, artículo, anexo).
 * Es repetible: volver a cargar el mismo reglamento reemplaza su texto.
 */
class CargadorDeReglamento
{
    private const NIVEL = ['parte' => 0, 'libro' => 0, 'anexo' => 0, 'titulo' => 1, 'apendice' => 1, 'capitulo' => 2, 'articulo' => 3];

    /** @var array<int, array{id: int, tipo: string, buffer: array<int, string>, fin: int}> */
    private array $pila = [];

    private int $orden = 0;

    private ?string $anexoActual = null;

    /**
     * @param  array<string, mixed>  $datos  Campos de `reglamentos` (regl_anio, regl_codigoreglto, regl_nombre, origen...).
     * @param  array<int, int>  $paginasDeIndice  Páginas que son índice o portada: se guardan pero no generan secciones.
     * @return array{reglamento: Reglamento, paginas: int, secciones: array<string, int>}
     */
    public function cargar(string $carpeta, array $datos, array $paginasDeIndice = []): array
    {
        $archivos = collect(glob(rtrim($carpeta, '/\\').'/*.md') ?: [])
            ->reject(fn (string $ruta) => str_starts_with(basename($ruta), '00-'))
            ->sort()
            ->values();

        if ($archivos->isEmpty()) {
            throw new InvalidArgumentException("No hay archivos .md de reglamento en {$carpeta}.");
        }

        $paginas = $this->paginasDe($archivos->all());
        $datos['hash_fuente'] = hash('sha256', $archivos->map(fn (string $ruta) => hash_file('sha256', $ruta))->implode(''));

        $existente = Reglamento::withTrashed()->where('regl_anio', $datos['regl_anio'])->first();

        if ($existente) {
            app(VersionesDeReglamento::class)->asegurarEditable($existente);
        }

        return DB::transaction(function () use ($datos, $paginas, $paginasDeIndice) {
            $reglamento = Reglamento::withTrashed()->updateOrCreate(['regl_anio' => $datos['regl_anio']], $datos + ['regl_estado' => true]);
            $reglamento->restore();
            $reglamento->secciones()->delete();
            $reglamento->paginas()->delete();

            foreach ($paginas as $numero => $texto) {
                ReglamentoPagina::create(['reglamento_id' => $reglamento->id, 'pagina' => $numero, 'texto' => $texto]);
            }

            $conteo = $this->armarSecciones($reglamento, $paginas, $paginasDeIndice);

            return ['reglamento' => $reglamento, 'paginas' => count($paginas), 'secciones' => $conteo];
        });
    }

    /**
     * @param  array<int, string>  $archivos
     * @return array<int, string> número de página => texto
     */
    private function paginasDe(array $archivos): array
    {
        $paginas = [];

        foreach ($archivos as $ruta) {
            $partes = preg_split('/\*\*\[Página (\d+) del PDF\]\*\*/u', (string) file_get_contents($ruta), -1, PREG_SPLIT_DELIM_CAPTURE);

            for ($i = 1; $i < count($partes); $i += 2) {
                $texto = preg_replace('/\n---\s*$/u', '', $partes[$i + 1]);
                $texto = preg_replace('/^\s*```text\s*\n|\n```\s*$/u', '', trim((string) $texto));
                $texto = str_contains((string) $texto, '(sin texto reconocido)') ? '' : trim((string) $texto);
                $paginas[(int) $partes[$i]] = $texto;
            }
        }

        ksort($paginas);

        return $paginas;
    }

    /**
     * @param  array<int, string>  $paginas
     * @param  array<int, int>  $paginasDeIndice
     * @return array<string, int> secciones creadas por tipo
     */
    private function armarSecciones(Reglamento $reglamento, array $paginas, array $paginasDeIndice): array
    {
        $this->pila = [];
        $this->orden = 0;
        $this->anexoActual = null;
        $conteo = array_fill_keys(ReglamentoSeccion::TIPOS, 0);

        foreach ($paginas as $numero => $texto) {
            if (in_array($numero, $paginasDeIndice, true)) {
                continue;
            }

            foreach ($this->lineas($texto) as $linea) {
                $encabezado = $this->encabezado($linea);

                if ($encabezado === null) {
                    $this->agregarTexto($linea, $numero);

                    continue;
                }

                [$tipo, $numeroSeccion, $titulo] = $encabezado;
                $textoInicial = $encabezado[3] ?? '';

                if ($tipo === 'anexo') {
                    if ($this->anexoActual === $numeroSeccion) {
                        continue;
                    }
                    $this->anexoActual = $numeroSeccion;
                }

                $this->cerrarHasta(self::NIVEL[$tipo]);
                $padre = end($this->pila) ?: null;

                $seccion = ReglamentoSeccion::create([
                    'reglamento_id' => $reglamento->id,
                    'parent_id' => $padre['id'] ?? null,
                    'tipo' => $tipo,
                    'numero' => $numeroSeccion,
                    'titulo' => $titulo,
                    'pagina_inicio' => $numero,
                    'pagina_fin' => $numero,
                    'orden' => ++$this->orden,
                ]);

                $this->pila[] = ['id' => $seccion->id, 'tipo' => $tipo, 'buffer' => $textoInicial !== '' ? [$textoInicial] : [], 'fin' => $numero];
                $conteo[$tipo]++;
            }
        }

        $this->cerrarHasta(0, true);

        return array_filter($conteo);
    }

    /** @return array<int, string> */
    private function lineas(string $texto): array
    {
        $texto = preg_replace('/(?<=\S)[ \t]+(?=(?:ART[ÍI]CULO \d+[A-Za-z]?\.-))/u', "\n", $texto);
        $texto = preg_replace('/(?<=\S)[ \t]+(?=T[ÍI]TULO [IVX]+\b)/u', "\n", (string) $texto);
        $texto = preg_replace('/(?<=\S)[ \t]+(?=CAP[ÍI]TULO (?:[IVX]+|[ÚU]NICO)\b)/u', "\n", (string) $texto);

        $lineas = [];

        foreach (preg_split('/\n/u', (string) $texto) as $linea) {
            $linea = trim(preg_replace('/^#+\s*/u', '', trim($linea)));
            $linea = trim(preg_replace('/^RESERVADO\s+/u', '', $linea));

            if ($linea === '' || $linea === 'RESERVADO' || preg_match('/^\d+\s*-\s*\d+$/u', $linea)) {
                continue;
            }

            $lineas[] = $linea;
        }

        return $lineas;
    }

    /** @return array{0: string, 1: string, 2: ?string, 3?: string}|null tipo, número, título y texto que sigue en la misma línea */
    private function encabezado(string $linea): ?array
    {
        if (preg_match('/^(PRIMERA|SEGUNDA|TERCERA) PARTE\s*$/u', $linea, $m)) {
            return ['parte', $m[1], null];
        }

        if (preg_match('/^LIBRO ([IVX]+)\b\s*(.*)$/u', $linea, $m)) {
            return ['libro', $m[1], $m[2] ?: null];
        }

        if (preg_match('/^T[ÍIíi]TULO ([IVX]+)\b\s*(.*)$/u', $linea, $m)) {
            return ['titulo', $m[1], $m[2] ?: null];
        }

        if (preg_match('/^CAP[ÍIíi]TULO\s+([IVX]+|[ÚU]NICO|[A-ZÁÉÍÓÚ]+(?: PRIMERO)?)\b\s*(.*)$/u', $linea, $m)) {
            return ['capitulo', $m[1], $m[2] ?: null];
        }

        if (preg_match('/^ANEXO\s+[“"]([A-Z])[”"]\s*(.*)$/u', $linea, $m)) {
            return ['anexo', $m[1], $m[2] ?: null];
        }

        if (preg_match('/^AP[ÉE]NDICE\s+[“"](\w+)[”"]\s*(.*)$/u', $linea, $m)) {
            return ['apendice', $m[1], $m[2] ?: null];
        }

        if (preg_match('/^(ART[ÍI]CULO|Art[íi]culo)\s+(\d+[A-Za-z]?)\s*[.\-–º°]*\s*(.*)$/u', $linea, $m)) {
            $resto = trim($m[3]);

            if ($resto === '' || str_starts_with($resto, '(')) {
                preg_match('/^\((.*?)\)\.?\s*(.*)$/u', $resto, $partes);
                $titulo = trim($partes[1] ?? '');

                return ['articulo', $m[2], $titulo !== '' ? $titulo : null, trim($partes[2] ?? '')];
            }
        }

        return null;
    }

    private function agregarTexto(string $linea, int $pagina): void
    {
        if (! $this->pila) {
            return;
        }

        $ultimo = array_key_last($this->pila);
        $this->pila[$ultimo]['buffer'][] = $linea;
        $this->pila[$ultimo]['fin'] = $pagina;
    }

    /** Cierra (guarda el texto y la página final de) las secciones abiertas de nivel igual o mayor al indicado. */
    private function cerrarHasta(int $nivel, bool $todas = false): void
    {
        while ($this->pila && ($todas || self::NIVEL[end($this->pila)['tipo']] >= $nivel)) {
            $nodo = array_pop($this->pila);
            ReglamentoSeccion::whereKey($nodo['id'])->update([
                'texto' => $nodo['buffer'] ? implode("\n", $nodo['buffer']) : null,
                'pagina_fin' => $nodo['fin'],
            ]);

            if ($this->pila) {
                $ultimo = array_key_last($this->pila);
                $this->pila[$ultimo]['fin'] = max($this->pila[$ultimo]['fin'], $nodo['fin']);
            }
        }
    }
}
