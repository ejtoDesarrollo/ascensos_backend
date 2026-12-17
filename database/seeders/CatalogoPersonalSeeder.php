<?php

namespace Database\Seeders;

use App\Models\Escalafon;
use App\Models\Grado;
use App\Models\Subescalafon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo de escalafones, subescalafones civiles y grados con los identificadores de la API de personal.
 * Fuente: tabla `personas` del respaldo `ascensosjesus.backup` (id, código, nombre y abreviatura tal cual) y las tablas 2 a 6 del
 * art. 24 del reglamento 2025 (nombre completo de cada grado y qué grados tiene cada escalafón). Se puede repetir.
 */
class CatalogoPersonalSeeder extends Seeder
{
    /** id => [código, nombre, abreviatura, id del escalafón cuyas reglas usa] */
    private const ESCALAFONES = [
        2 => ['1', 'OFICIALES ARMAS', 'OO.AA.', null],
        3 => ['2', 'SOFS. Y SGTOS ARMAS', 'SS.AA.', null],
        5 => ['4', 'SOFS. Y SGTOS MUSICOS', 'SS.MM.', 3],
        6 => ['5', 'OFICIALES DE SERVICIOS', 'OO.MM.', null],
        7 => ['6', 'SOFS./SGTOS. SERVICIOS', 'SS.SS.', null],
        8 => ['7', 'EMPLEADOS CIVILES', 'EE.CC.', null],
    ];

    /** Subescalafones del Escalafón Civil (tabla 6): nombre => [abreviatura, ids de sus grados]. */
    private const SUBESCALAFONES_CIVILES = [
        'Sub escalafón Profesional' => ['PROF.', [34, 35, 36, 37, 38]],
        'Sub escalafón Técnico' => ['TEC.', [40, 41, 42, 43, 44]],
        'Sub escalafón Administrativo' => ['ADM.', [46, 47, 48, 49, 50]],
        'Sub escalafón de Apoyo Administrativo' => ['APAD.', [52, 53, 54, 55, 56]],
    ];

    /** id => [código, nombre del reglamento, abreviatura del personal]. 2 y 19 no están en el respaldo: sin código. */
    private const GRADOS = [
        2 => [null, 'General de Ejército', 'GENERAL EJRCITO'],
        3 => ['2', 'General de División', 'GRAL.DIV.'],
        4 => ['3', 'General de Brigada', 'GRAL.BRIG.'],
        5 => ['4', 'Coronel', 'CNL.'],
        6 => ['5', 'Teniente Coronel', 'TCNL.'],
        7 => ['6', 'Mayor', 'MY.'],
        8 => ['7', 'Capitán', 'CAP.'],
        9 => ['8', 'Teniente', 'TTE.'],
        10 => ['9', 'Subteniente', 'SBTTE.'],
        11 => ['11', 'Suboficial Maestre', 'SOF. MTRE.'],
        12 => ['12', 'Suboficial Mayor', 'SOF. MY.'],
        13 => ['13', 'Suboficial Primero', 'SOF. 1RO.'],
        14 => ['14', 'Suboficial Segundo', 'SOF. 2DO.'],
        15 => ['15', 'Suboficial Inicial', 'SOF. INCL.'],
        16 => ['16', 'Sargento Primero', 'SGTO. 1RO.'],
        17 => ['17', 'Sargento Segundo', 'SGTO. 2DO.'],
        18 => ['18', 'Sargento Inicial', 'SGTO. INCL.'],
        19 => [null, 'CABO ARMAS', 'CABO ARMAS'],
        34 => ['51', 'Profesional I', 'PROF.I'],
        35 => ['52', 'Profesional II', 'PROF.II'],
        36 => ['53', 'Profesional III', 'PROF.III'],
        37 => ['54', 'Profesional IV', 'PROF.IV'],
        38 => ['55', 'Profesional V', 'PROF.V'],
        40 => ['57', 'Técnico I', 'TEC.I'],
        41 => ['58', 'Técnico II', 'TEC.II'],
        42 => ['59', 'Técnico III', 'TEC.III'],
        43 => ['60', 'Técnico IV', 'TEC.IV'],
        44 => ['61', 'Técnico V', 'TEC.V'],
        46 => ['63', 'Administrativo I', 'ADM.I'],
        47 => ['64', 'Administrativo II', 'ADM.II'],
        48 => ['65', 'Administrativo III', 'ADM.III'],
        49 => ['66', 'Administrativo IV', 'ADM.IV'],
        50 => ['67', 'Administrativo V', 'ADM.V'],
        52 => ['69', 'Apoyo Administrativo I', 'APAD.I'],
        53 => ['70', 'Apoyo Administrativo II', 'APAD.II'],
        54 => ['71', 'Apoyo Administrativo III', 'APAD.III'],
        55 => ['72', 'Apoyo Administrativo IV', 'APAD.IV'],
        56 => ['73', 'Apoyo Administrativo V', 'APAD.V'],
    ];

    /** Grados de cada escalafón (tablas 2 a 6 del art. 24; Músicos, los mismos que Suboficiales y Sargentos de Armas). */
    private const GRADOS_POR_ESCALAFON = [
        2 => [2, 3, 4, 5, 6, 7, 8, 9, 10],
        3 => [11, 12, 13, 14, 15, 16, 17, 18],
        5 => [11, 12, 13, 14, 15, 16, 17, 18],
        6 => [6, 7, 8, 9, 10],
        7 => [14, 15, 16, 17, 18],
        8 => [34, 35, 36, 37, 38, 40, 41, 42, 43, 44, 46, 47, 48, 49, 50, 52, 53, 54, 55, 56],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::ESCALAFONES as $id => [$codigo, $nombre, $abreviatura]) {
                Escalafon::updateOrCreate(['id' => $id], ['elon_cod' => $codigo, 'elon_nombre' => $nombre, 'elon_abreviatura' => $abreviatura]);
            }

            foreach (self::ESCALAFONES as $id => [, , , $reglasDe]) {
                Escalafon::whereKey($id)->update(['reglas_escalafon_id' => $reglasDe]);
            }

            $subescalafonDe = [];

            foreach (self::SUBESCALAFONES_CIVILES as $nombre => [$abreviatura, $grados]) {
                $subescalafon = Subescalafon::updateOrCreate(['selon_nombre' => $nombre, 'escalafon_id' => 8], ['selon_abreviatura' => $abreviatura]);
                $subescalafonDe += array_fill_keys($grados, $subescalafon->id);
            }

            foreach (self::GRADOS as $id => [$codigo, $nombre, $abreviatura]) {
                Grado::updateOrCreate(['id' => $id], [
                    'grad_cod' => $codigo, 'grad_descripcion' => $nombre, 'grad_abreviatura' => $abreviatura, 'subescalafon_id' => $subescalafonDe[$id] ?? null,
                ]);
            }

            foreach (self::GRADOS_POR_ESCALAFON as $escalafon => $grados) {
                Escalafon::find($escalafon)->grados()->sync($grados);
            }

            // Los ids se fijan a mano (son los de la API de personal): las secuencias deben seguir después del mayor.
            foreach (['escalafones', 'grados'] as $tabla) {
                DB::statement("select setval(pg_get_serial_sequence('{$tabla}', 'id'), (select max(id) from {$tabla}))");
            }
        });
    }
}
