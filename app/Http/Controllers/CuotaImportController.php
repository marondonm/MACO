<?php
/*
 * Creado por Yorian Lara
 * Sistema de Control Registros Sanitarios y SellOut
 * R&S 2021
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use App\Exports\PlantillaCuotasExport;
use App\Imports\CuotasImport;
use App\Http\Traits\traitLog;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Exception;
use DB;

class CuotaImportController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        $hoy = Carbon::now();
        $anios = range($hoy->year - 2, $hoy->year + 1);
        $categorias = DB::table('so_categoria_gr')
            ->where('activo', 1)
            ->orderBy('nombre')
            ->pluck('nombre')
            ->toArray();
        return view('cuotas_importar', compact('anios', 'categorias'));
    }

    public function plantilla()
    {
        $this->guardarLog(\Session::get('id'), 'Descargó plantilla de cuotas', 'R');
        return Excel::download(new PlantillaCuotasExport, 'plantilla_cuotas.xlsx');
    }

    public function previsualizar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mes'   => 'required|integer|min:1|max:12',
            'anio'  => 'required|integer|min:2000|max:2100',
            'excel' => 'required|file|mimes:xlsx,xls',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => 'Parámetros inválidos', 'errors' => $validator->errors()];
        }

        try {
            $analisis = $this->procesarArchivo(
                $request->file('excel'),
                (int)$request['mes'],
                (int)$request['anio']
            );

            if (!$analisis['ok']) {
                return ['success' => false, 'analisis' => $analisis];
            }

            // Guardar resultado en cache para que confirmar() no tenga que reprocesar
            $token = 'cuotas_import_' . \Session::get('id') . '_' . time();
            Cache::put($token, [
                'mes'  => (int)$request['mes'],
                'anio' => (int)$request['anio'],
                'cuotas' => $analisis['cuotas_para_upsert'],
            ], now()->addMinutes(30));

            $analisis['token'] = $token;
            return ['success' => true, 'analisis' => $analisis];
        } catch (Exception $e) {
            return ['success' => false, 'mensaje' => 'Error procesando el archivo: ' . $e->getMessage()];
        }
    }

    public function confirmar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => 'Token requerido'];
        }

        $data = Cache::pull($request['token']);
        if (!$data) {
            return ['success' => false, 'mensaje' => 'La sesión de importación expiró. Suba el archivo nuevamente.'];
        }

        try {
            $insertados = 0;
            $actualizados = 0;
            DB::beginTransaction();

            foreach ($data['cuotas'] as $c) {
                $existente = DB::table('so_cuota_tienda')
                    ->where('id_tienda', $c['id_tienda'])
                    ->where('id_categoria_gr', $c['id_categoria_gr'])
                    ->where('mes', $data['mes'])
                    ->where('anio', $data['anio'])
                    ->first();

                if ($existente) {
                    DB::table('so_cuota_tienda')->where('id', $existente->id)->update([
                        'cuota_und'  => $c['cuota_und'],
                        'updated_at' => now(),
                    ]);
                    $actualizados++;
                } else {
                    DB::table('so_cuota_tienda')->insert([
                        'id_tienda'       => $c['id_tienda'],
                        'id_categoria_gr' => $c['id_categoria_gr'],
                        'mes'             => $data['mes'],
                        'anio'            => $data['anio'],
                        'cuota_und'       => $c['cuota_und'],
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                    $insertados++;
                }
            }

            DB::commit();
            $this->guardarLog(
                \Session::get('id'),
                "Importó cuotas: {$insertados} nuevas, {$actualizados} actualizadas para {$data['mes']}/{$data['anio']}",
                'C'
            );

            return [
                'success'      => true,
                'mensaje'      => 'Importación completada',
                'insertados'   => $insertados,
                'actualizados' => $actualizados,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['success' => false, 'mensaje' => 'Error al guardar: ' . $e->getMessage()];
        }
    }

    /**
     * Lee y valida el Excel. Devuelve:
     * [
     *   'ok' => bool,                          // true si no hay errores bloqueantes
     *   'resumen' => [                         // siempre presente
     *      'filas_leidas', 'tiendas_ok', 'cuotas_nuevas',
     *      'cuotas_a_sobrescribir', 'categorias_detectadas'
     *   ],
     *   'errores_tiendas' => [...],            // tiendas no encontradas en BD
     *   'errores_categorias' => [...],         // headers de categoría no reconocidos
     *   'errores_gerentes' => [...],           // gerente del Excel no coincide con BD
     *   'cuotas_para_upsert' => [...]          // solo si ok=true
     * ]
     */
    private function procesarArchivo($file, int $mes, int $anio): array
    {
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        $importer = new CuotasImport;
        Excel::import($importer, $file);

        // ToCollection entrega la primera hoja como Collection de filas (cada fila es Collection de celdas)
        $sheet = $importer->rows;
        if (!$sheet || $sheet->isEmpty()) {
            return [
                'ok'      => false,
                'mensaje' => 'El archivo está vacío o la primera hoja no tiene datos',
                'resumen' => ['filas_leidas' => 0],
            ];
        }

        // Fila 0 = headers
        $headers = $sheet[0]->toArray();
        $headersNorm = array_map(fn($h) => $this->normalizarTexto($h), $headers);

        // Validar columnas fijas
        $idxCodigo  = array_search('CODIGO_TIENDA', $headersNorm);
        $idxTienda  = array_search('TIENDA', $headersNorm);
        $idxGerente = array_search('GERENTE_REGIONAL', $headersNorm);

        if ($idxCodigo === false || $idxTienda === false || $idxGerente === false) {
            return [
                'ok'      => false,
                'mensaje' => 'Faltan columnas obligatorias. Se esperan CODIGO_TIENDA, TIENDA y GERENTE_REGIONAL en la fila 1.',
                'resumen' => ['filas_leidas' => $sheet->count() - 1],
            ];
        }

        // Mapear columnas de categorías por nombre exacto contra BD
        $categoriasBD = DB::table('so_categoria_gr')
            ->select('id', 'nombre')
            ->get()
            ->keyBy(fn($c) => $this->normalizarTexto($c->nombre));

        $colsCategoria = [];      // ['col_idx' => ['id' => ..., 'nombre' => ...]]
        $erroresCategorias = [];  // headers que no matchean

        foreach ($headersNorm as $idx => $h) {
            if (in_array($idx, [$idxCodigo, $idxTienda, $idxGerente])) continue;
            if ($h === '' || $h === null) continue;

            if (isset($categoriasBD[$h])) {
                $colsCategoria[$idx] = [
                    'id'     => $categoriasBD[$h]->id,
                    'nombre' => $categoriasBD[$h]->nombre,
                ];
            } else {
                $erroresCategorias[] = $headers[$idx]; // nombre original tal cual del Excel
            }
        }

        // Cargar maps de tiendas y gerentes
        $tiendasBD = DB::table('so_tiendas AS t')
            ->select('t.id', 't.codigo', 't.tienda', 'cr.nombres AS cr_nom', 'cr.apellidos AS cr_ape')
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 't.id_coor_reg')
            ->get()
            ->keyBy('codigo');

        $erroresTiendas = [];
        $erroresGerentes = [];
        $cuotasParaUpsert = [];
        $filasLeidas = 0;
        $tiendasOk = 0;
        $cuotasNuevas = 0;
        $cuotasASobrescribir = 0;

        // Procesar filas de datos (a partir de fila 1, índice base 0)
        for ($i = 1; $i < $sheet->count(); $i++) {
            $row = $sheet[$i]->toArray();

            $codTienda = trim((string)($row[$idxCodigo] ?? ''));
            $nomTienda = trim((string)($row[$idxTienda] ?? ''));
            $gerenteX  = trim((string)($row[$idxGerente] ?? ''));

            // Fila vacía -> ignorar
            if ($codTienda === '' && $nomTienda === '') continue;

            $filasLeidas++;

            // Validar tienda existe
            if (!isset($tiendasBD[$codTienda])) {
                $erroresTiendas[] = [
                    'fila'   => $i + 1,
                    'codigo' => $codTienda,
                    'tienda' => $nomTienda,
                ];
                continue;
            }

            $tBD = $tiendasBD[$codTienda];
            $gerenteBD = trim(($tBD->cr_nom ?? '') . ' ' . ($tBD->cr_ape ?? ''));

            // Validar gerente (case-insensitive, sin tildes/espacios extra)
            if ($gerenteX !== '' && $this->normalizarTexto($gerenteX) !== $this->normalizarTexto($gerenteBD)) {
                $erroresGerentes[] = [
                    'fila'        => $i + 1,
                    'codigo'      => $codTienda,
                    'tienda'      => $nomTienda,
                    'gerente_xls' => $gerenteX,
                    'gerente_bd'  => $gerenteBD ?: '(sin asignar)',
                ];
                continue;
            }

            $tiendasOk++;

            // Leer cuota por cada categoría
            foreach ($colsCategoria as $colIdx => $cat) {
                $valor = $row[$colIdx] ?? null;
                if ($valor === null || $valor === '' || (int)$valor <= 0) continue;

                $existente = DB::table('so_cuota_tienda')
                    ->where('id_tienda', $tBD->id)
                    ->where('id_categoria_gr', $cat['id'])
                    ->where('mes', $mes)
                    ->where('anio', $anio)
                    ->exists();

                if ($existente) {
                    $cuotasASobrescribir++;
                } else {
                    $cuotasNuevas++;
                }

                $cuotasParaUpsert[] = [
                    'id_tienda'       => $tBD->id,
                    'id_categoria_gr' => $cat['id'],
                    'cuota_und'       => (int)$valor,
                ];
            }
        }

        $ok = empty($erroresTiendas) && empty($erroresCategorias) && empty($erroresGerentes);

        return [
            'ok'                => $ok,
            'resumen'           => [
                'filas_leidas'         => $filasLeidas,
                'tiendas_ok'           => $tiendasOk,
                'cuotas_nuevas'        => $cuotasNuevas,
                'cuotas_a_sobrescribir'=> $cuotasASobrescribir,
                'categorias_detectadas'=> array_values(array_map(fn($c) => $c['nombre'], $colsCategoria)),
            ],
            'errores_tiendas'    => $erroresTiendas,
            'errores_categorias' => $erroresCategorias,
            'errores_gerentes'   => $erroresGerentes,
            'cuotas_para_upsert' => $cuotasParaUpsert,
        ];
    }

    /**
     * Quita tildes, colapsa espacios, mayúsculas. Útil para comparar headers/nombres.
     */
    private function normalizarTexto($txt): string
    {
        if ($txt === null) return '';
        $txt = (string)$txt;
        $txt = strtr($txt, [
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
            'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N',
        ]);
        $txt = preg_replace('/\s+/', ' ', trim($txt));
        return mb_strtoupper($txt);
    }
}
