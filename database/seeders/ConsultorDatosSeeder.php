<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Carga forma_pago, banco, cuenta y telefono en so_consultores
 * a partir del CSV del cuadro de comisiones.
 *
 * Coloca el archivo en: storage/migraciones/consultores.csv
 * (puede ser el .txt renombrado a .csv, o el .txt tal cual cambiando la ruta abajo).
 *
 * Hace match por CÉDULA (limpiando comas, puntos, espacios y prefijo V-).
 * Solo actualiza consultores que existan en la BD. Reporta los no encontrados.
 */
class ConsultorDatosSeeder extends Seeder
{
    public function run()
    {
        $ruta = storage_path('migraciones/consultores.csv');
        if (!file_exists($ruta)) {
            $this->command->error("No se encontró el archivo: $ruta");
            $this->command->warn("Copie el .txt del cuadro de comisiones a esa ruta (puede dejarlo como .txt y renombrarlo a consultores.csv).");
            return;
        }

        // Catálogo de formas de pago (nombre normalizado => id)
        $formasPago = DB::table('so_forma_pago')->get()
            ->keyBy(fn($f) => $this->norm($f->nombre));

        $contenido = file_get_contents($ruta);
        // Normalizar saltos de línea
        $contenido = str_replace(["\r\n", "\r"], "\n", $contenido);
        $lineas = explode("\n", $contenido);

        // Acumular por cédula, tomando el primer valor no vacío de cada campo
        $datos = [];

        foreach ($lineas as $i => $linea) {
            if ($i === 0) continue; // header
            if (trim($linea) === '') continue;

            $cols = str_getcsv($linea);
            if (count($cols) < 5) continue;

            $ciRaw    = $cols[1] ?? '';
            $forma    = trim($cols[4] ?? '');
            $ciudad   = trim($cols[6] ?? '');
            $banco    = trim($cols[11] ?? '');
            $cuenta   = trim($cols[12] ?? '');
            $telefono = trim($cols[14] ?? '');

            $ci = $this->limpiarCedula($ciRaw);
            if ($ci === '' || !ctype_digit($ci)) continue;

            if (!isset($datos[$ci])) {
                $datos[$ci] = ['forma' => '', 'ciudad' => '', 'banco' => '', 'cuenta' => '', 'telefono' => ''];
            }
            // Tomar el primer valor no vacío
            if ($datos[$ci]['forma'] === '' && $forma !== '')       $datos[$ci]['forma'] = $forma;
            if ($datos[$ci]['ciudad'] === '' && $ciudad !== '')     $datos[$ci]['ciudad'] = $ciudad;
            if ($datos[$ci]['banco'] === '' && $banco !== '')        $datos[$ci]['banco'] = $banco;
            if ($datos[$ci]['cuenta'] === '' && $cuenta !== '')      $datos[$ci]['cuenta'] = $cuenta;
            if ($datos[$ci]['telefono'] === '' && $telefono !== '')  $datos[$ci]['telefono'] = $telefono;
        }

        $actualizados = 0;
        $noEncontrados = [];

        foreach ($datos as $ci => $d) {
            $consultor = DB::table('so_consultores')->where('ci', (int)$ci)->first();
            if (!$consultor) {
                $noEncontrados[] = $ci;
                continue;
            }

            $idForma = null;
            if ($d['forma'] !== '') {
                $key = $this->norm($d['forma']);
                if (isset($formasPago[$key])) {
                    $idForma = $formasPago[$key]->id;
                } else {
                    // Forma de pago nueva: crearla en el catálogo
                    $idForma = DB::table('so_forma_pago')->insertGetId([
                        'nombre' => strtoupper(trim($d['forma'])),
                        'activo' => 1, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $formasPago = DB::table('so_forma_pago')->get()->keyBy(fn($f) => $this->norm($f->nombre));
                }
            }

            DB::table('so_consultores')->where('id', $consultor->id)->update([
                'id_forma_pago' => $idForma,
                'ciudad'   => $d['ciudad']   !== '' ? $d['ciudad']   : null,
                'banco'    => $d['banco']    !== '' ? $d['banco']    : null,
                'cuenta'   => $d['cuenta']   !== '' ? $d['cuenta']   : null,
                'telefono' => $d['telefono'] !== '' ? $d['telefono'] : null,
            ]);
            $actualizados++;
        }

        $this->command->info("Consultores actualizados: $actualizados");
        if (count($noEncontrados) > 0) {
            $this->command->warn("Cédulas no encontradas en BD (" . count($noEncontrados) . "): " . implode(', ', $noEncontrados));
        }
    }

    private function limpiarCedula($raw): string
    {
        // Quita V-, puntos, comas, espacios. Deja solo dígitos.
        $s = preg_replace('/[^0-9]/', '', (string)$raw);
        return $s;
    }

    private function norm($txt): string
    {
        $txt = (string)$txt;
        $txt = preg_replace('/\s+/', ' ', trim($txt));
        return mb_strtoupper($txt);
    }
}
