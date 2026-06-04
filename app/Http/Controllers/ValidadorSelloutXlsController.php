<?php
/*
 * Validador SellOut XLS — valida el Excel SellOut de la consultora ANTES de enviárselo:
 *  - Busca el producto por Cod.Barra (D) → Cod.Solomon (A) → Cod.MGTA (C) → Ref.Prov (B)
 *  - Si no está en BD → producto nuevo (se puede agregar en bloque)
 *  - Para productos OLLE, sincroniza segmento (Excel col R) con BD
 *  - Reporta TODA fila con problemas + el detalle de cada uno
 *
 * NO carga ventas. Solo prevalida el catálogo.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Http\Traits\traitLog;
use App\Exports\PlantillaSelloutXlsExport;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Carbon\Carbon;
use DB;
use Exception;

class ValidadorSelloutXlsController extends Controller
{
    use traitLog;

    public function index()
    {
        $hoy = Carbon::now();
        $tiendas = DB::table('so_tiendas')->select('id', 'codigo', 'tienda')->orderBy('tienda')->get();
        $consultores = DB::table('so_consultores')
            ->selectRaw("id, codigo, ci, CONCAT(nombres,' ',apellidos) AS nombre")
            ->orderBy('nombres')
            ->get();
        $anios = range($hoy->year - 1, $hoy->year + 1);
        return view('validador_sellout_xls', compact('tiendas', 'consultores', 'anios'));
    }

    /**
     * Genera y descarga una plantilla SellOut pre-llenada desde BD.
     * Garantiza que los códigos, marcas, líneas y segmentos del Excel coinciden con la BD.
     */
    public function plantilla(Request $request)
    {
        $request->validate([
            'tienda'    => 'nullable|integer',
            'consultor' => 'nullable|integer',
            'mes'       => 'required|integer|min:1|max:12',
            'anio'      => 'required|integer|min:2000|max:2100',
        ]);

        $idTienda = $request->tienda ? (int)$request->tienda : null;
        $idConsultor = $request->consultor ? (int)$request->consultor : null;

        $tienda = $idTienda ? DB::table('so_tiendas')->where('id', $idTienda)->first() : null;
        $consultor = $idConsultor ? DB::table('so_consultores')->where('id', $idConsultor)->first() : null;
        $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

        $nomConsultor = $consultor ? trim(($consultor->nombres ?? '') . ' ' . ($consultor->apellidos ?? '')) : 'EnBlanco';
        $nomTienda = $tienda ? ($tienda->tienda ?? '') : 'EnBlanco';
        $nomArchivo = sprintf('SellOut_%s_%s_%s_%d.xlsx',
            preg_replace('/[^A-Za-z0-9]/', '', $nomConsultor) ?: 'EnBlanco',
            preg_replace('/[^A-Za-z0-9]/', '', $nomTienda) ?: 'EnBlanco',
            $meses[$request->mes], $request->anio);

        $this->guardarLog(\Session::get('id'),
            "Generó plantilla SellOut pre-llenada: tienda=" . ($idTienda ?? 'blanco') . " consultor=" . ($idConsultor ?? 'blanco') . " {$request->mes}/{$request->anio}",
            'R');

        return Excel::download(new PlantillaSelloutXlsExport(
            $idTienda, $idConsultor, (int)$request->mes, (int)$request->anio
        ), $nomArchivo);
    }

    public function procesar(Request $request)
    {
        $request->validate(['excel' => 'required|file|mimes:xlsx,xls']);

        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        try {
            $reader = IOFactory::createReaderForFile($request->file('excel')->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($request->file('excel')->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();

            $headerCheck = mb_strtoupper((string)$sheet->getCell('D5')->getValue());
            if (strpos($headerCheck, 'REPORTE UNIDADES VENDIDAS') === false) {
                return ['success' => false, 'mensaje' => 'El Excel no tiene el formato SellOut esperado (se espera "REPORTE UNIDADES VENDIDAS" en D5).'];
            }

            // ── Catálogos
            $marcas = DB::table('so_marca')->get()->keyBy(fn($m) => mb_strtoupper(trim($m->marca)));
            $lineasPorMarca = [];
            foreach (DB::table('so_linea')->get() as $l) {
                $lineasPorMarca[$l->id_marca][mb_strtoupper(trim($l->linea))] = $l;
            }
            $segmentosPorMarca = [];
            foreach (DB::table('so_segmento')->where('activo', 1)->get() as $s) {
                $segmentosPorMarca[$s->id_marca][mb_strtoupper(trim($s->nombre))] = $s;
            }

            // Mapa de productos: 5 índices independientes (todos normalizados sin guiones/espacios)
            // Para que matcheen códigos como "0-1055-018" (Excel) con "01055018" (BD).
            $rows = DB::table('so_products')
                ->select('id', 'cod_barra', 'cod_barra2', 'cod_barra3', 'cod_barra4', 'cod_barra5',
                         'cod_solomon', 'cod_mgta', 'ref_prov', 'id_linea', 'id_segmento', 'producto')
                ->get();
            $idxCodBarra = $idxCodSolomon = $idxCodMgta = $idxRefProv = $idxDescripcion = [];
            $lineaToMarca = [];
            foreach (DB::table('so_linea')->select('id', 'id_marca')->get() as $l) {
                $lineaToMarca[$l->id] = $l->id_marca;
            }
            $normCod = fn($v) => preg_replace('/[\s\-]/', '', trim((string)$v));
            $normDesc = fn($v) => preg_replace('/\s+/', ' ', mb_strtoupper(trim((string)$v)));
            foreach ($rows as $r) {
                foreach (['cod_barra','cod_barra2','cod_barra3','cod_barra4','cod_barra5'] as $c) {
                    $k = $normCod($r->$c);
                    if ($k !== '') $idxCodBarra[$k] = $r;
                }
                $kSol = $normCod($r->cod_solomon);
                if ($kSol !== '') $idxCodSolomon[$kSol] = $r;
                $kMgta = $normCod($r->cod_mgta);
                if ($kMgta !== '') $idxCodMgta[$kMgta] = $r;
                $kRef = $normCod($r->ref_prov);
                if ($kRef !== '') $idxRefProv[$kRef] = $r;
                $kDesc = $normDesc($r->producto);
                if ($kDesc !== '') $idxDescripcion[$kDesc] = $r;
            }

            // ── Recorrer filas del Excel
            $hr = $sheet->getHighestRow();
            $productosNuevos = [];
            $segmentosNuevos = [];
            $actualizacionesSegmento = [];
            $filasConProblemas = [];  // lista de filas que requieren atención
            $totalFilas = 0;
            $yaEnBd = 0;

            for ($row = 17; $row <= $hr; $row++) {
                $solomon = trim((string)$sheet->getCell('A' . $row)->getValue());

                // Regla clave: si Cod. Solomon (col A) está vacío, es fila de total o intermedio
                // (todos los productos reales tienen cod_solomon). Omitir.
                if ($solomon === '') continue;
                // Detectar headers repetidos en medio del Excel ("Cod. Solomon" literal en col A)
                if (mb_strtoupper($solomon) === 'COD. SOLOMON') continue;

                $refProv = trim((string)$sheet->getCell('B' . $row)->getValue());
                $mgta    = trim((string)$sheet->getCell('C' . $row)->getValue());
                $cod     = trim((string)$sheet->getCell('D' . $row)->getValue());
                $marcaTxt = trim((string)$sheet->getCell('E' . $row)->getValue());
                $lineaTxt = trim((string)$sheet->getCell('F' . $row)->getValue());
                $nombre  = trim((string)$sheet->getCell('G' . $row)->getValue());
                $pvs     = $sheet->getCell('H' . $row)->getValue();
                $ml      = trim((string)$sheet->getCell('I' . $row)->getValue());
                $segmentoTxt = trim((string)$sheet->getCell('R' . $row)->getValue());

                $totalFilas++;

                $problemas = [];
                $accion = null;

                // Búsqueda escalonada del producto en BD (códigos normalizados)
                $codN     = $normCod($cod);
                $solomonN = $normCod($solomon);
                $mgtaN    = $normCod($mgta);
                $refProvN = $normCod($refProv);
                $nombreN  = $normDesc($nombre);

                $productoBd = null;
                $matchPor = null;
                if ($codN !== '' && isset($idxCodBarra[$codN]))         { $productoBd = $idxCodBarra[$codN];      $matchPor = 'Cod. Barra'; }
                elseif ($solomonN !== '' && strlen($solomonN) >= 3 && isset($idxCodSolomon[$solomonN])) { $productoBd = $idxCodSolomon[$solomonN]; $matchPor = 'Cod. Solomon'; }
                elseif ($mgtaN !== ''    && strlen($mgtaN) >= 3    && isset($idxCodMgta[$mgtaN]))       { $productoBd = $idxCodMgta[$mgtaN];       $matchPor = 'Cod. MGTA'; }
                elseif ($refProvN !== '' && strlen($refProvN) >= 3 && isset($idxRefProv[$refProvN]))    { $productoBd = $idxRefProv[$refProvN];    $matchPor = 'Ref. Prov'; }
                elseif ($nombreN !== ''  && isset($idxDescripcion[$nombreN])) { $productoBd = $idxDescripcion[$nombreN]; $matchPor = 'Descripción exacta'; }

                $esOlle = (stripos($marcaTxt, 'OLLE') !== false || stripos($marcaTxt, 'OLLÉ') !== false);

                // ── Producto YA en BD ──
                // Solo nos enfocamos en productos OLLE (para sincronizar segmento).
                // Productos no-OLLE que ya están en BD → ignorar (no validamos marca porque la
                // gerente abrevia y daría falsos positivos).
                if ($productoBd) {
                    $yaEnBd++;
                    if (!$esOlle) continue; // ignora no-OLLE en BD

                    // Para OLLE necesitamos resolver id_marca (sí o sí) para el segmento
                    $marcaKey = mb_strtoupper($marcaTxt);
                    $idMarca  = $marcas[$marcaKey]->id ?? null;
                    if (!$idMarca) {
                        // Como fallback, deducimos marca por la línea del producto en BD
                        if (!empty($productoBd->id_linea) && isset($lineaToMarca[$productoBd->id_linea])) {
                            $idMarca = $lineaToMarca[$productoBd->id_linea];
                        }
                    }
                    if (!$idMarca) {
                        $problemas[] = "Producto OLLE pero no se pudo resolver la marca (Excel: '{$marcaTxt}')";
                    }

                    if ($idMarca) {
                        if ($segmentoTxt === '') {
                            if (empty($productoBd->id_segmento)) {
                                $problemas[] = 'OLLE sin segmento en Excel ni en BD — la consultora debe llenar la columna R';
                            }
                        } else {
                            $segKey = mb_strtoupper($segmentoTxt);
                            $idSeg = $segmentosPorMarca[$idMarca][$segKey]->id ?? null;
                            if (!$idSeg) {
                                $claveSeg = $idMarca . '|' . $segKey;
                                if (!isset($segmentosNuevos[$claveSeg])) {
                                    $segmentosNuevos[$claveSeg] = ['nombre' => $segmentoTxt, 'id_marca' => $idMarca, 'marca' => $marcaTxt];
                                }
                                $actualizacionesSegmento[] = ['id_producto' => $productoBd->id, 'segmento_txt' => $segmentoTxt, 'id_marca' => $idMarca];
                                $accion = 'actualiza_segmento';
                                $problemas[] = "Segmento '{$segmentoTxt}' NUEVO — se creará y se asignará a este producto";
                            } elseif ((int)$productoBd->id_segmento !== (int)$idSeg) {
                                $actualizacionesSegmento[] = ['id_producto' => $productoBd->id, 'id_segmento' => $idSeg, 'segmento_txt' => $segmentoTxt];
                                $accion = 'actualiza_segmento';
                                $problemas[] = "Segmento actualizará de " . ($productoBd->id_segmento ? '(otro)' : '(vacío)') . " a '{$segmentoTxt}'";
                            }
                        }
                    }
                }
                // ── Producto NUEVO ──
                // Acá sí validamos marca/línea estrictamente (necesitamos datos correctos para insertar).
                else {
                    $marcaKey = mb_strtoupper($marcaTxt);
                    $idMarca  = $marcas[$marcaKey]->id ?? null;
                    $idLinea  = null;
                    if ($idMarca && $lineaTxt !== '') {
                        $idLinea = $lineasPorMarca[$idMarca][mb_strtoupper($lineaTxt)]->id ?? null;
                    }

                    $problemas[] = 'Producto NUEVO — no está en BD por ningún código';
                    if ($marcaTxt === '')           $problemas[] = 'Marca vacía en el Excel (corrija para poder insertar)';
                    elseif (!$idMarca)              $problemas[] = "Marca '{$marcaTxt}' no existe en BD (créela primero o use el nombre exacto)";
                    if ($idMarca && $lineaTxt === '') $problemas[] = "Línea vacía en el Excel";
                    elseif ($idMarca && !$idLinea)   $problemas[] = "Línea '{$lineaTxt}' no existe para marca '{$marcaTxt}'";
                    if ($cod === '')                $problemas[] = 'Sin Cod. Barra (requerido para validación SellOut)';

                    // Solo registrar como nuevo si tenemos marca + línea válidas + nombre
                    if ($idMarca && $idLinea && $nombre !== '') {
                        $clave = $cod ?: ($solomon ?: ($mgta ?: $refProv));
                        $productosNuevos[$clave] = [
                            'cod_barra'    => $cod,
                            'cod_solomon'  => $solomon,
                            'cod_mgta'     => $mgta,
                            'ref_prov'     => $refProv,
                            'descripcion'  => $nombre,
                            'marca'        => $marcaTxt,
                            'id_marca'     => $idMarca,
                            'linea'        => $lineaTxt,
                            'id_linea'     => $idLinea,
                            'pvs'          => is_numeric($pvs) ? (float)$pvs : null,
                            'ml'           => $ml,
                            'segmento_txt' => $segmentoTxt,
                            'es_olle'      => $esOlle,
                            'fila_excel'   => $row,
                        ];
                        $accion = 'nuevo';
                    }
                }

                if (!empty($problemas)) {
                    $filasConProblemas[] = [
                        'fila'        => $row,
                        'cod_barra'   => $cod,
                        'cod_solomon' => $solomon,
                        'cod_mgta'    => $mgta,
                        'ref_prov'    => $refProv,
                        'producto'    => $nombre,
                        'marca'       => $marcaTxt,
                        'linea'       => $lineaTxt,
                        'segmento'    => $segmentoTxt,
                        'problemas'   => $problemas,
                        'accion'      => $accion,
                        'match_por'   => $matchPor,
                    ];
                }
            }

            $cacheKey = 'validador_xls_' . \Session::get('id') . '_' . uniqid();
            Cache::put($cacheKey, [
                'productos_nuevos'         => array_values($productosNuevos),
                'segmentos_nuevos'         => array_values($segmentosNuevos),
                'actualizaciones_segmento' => $actualizacionesSegmento,
            ], now()->addMinutes(30));

            $this->guardarLog(\Session::get('id'), 'Validó SellOut XLS: ' . $request->file('excel')->getClientOriginalName(), 'R');

            return [
                'success' => true,
                'cacheKey' => $cacheKey,
                'stats' => [
                    'total_filas'              => $totalFilas,
                    'ya_en_bd'                 => $yaEnBd,
                    'productos_nuevos'         => count($productosNuevos),
                    'segmentos_nuevos'         => count($segmentosNuevos),
                    'actualizaciones_segmento' => count($actualizacionesSegmento),
                    'filas_con_problemas'      => count($filasConProblemas),
                ],
                'filas_con_problemas' => $filasConProblemas,
                'segmentos_nuevos'    => array_values($segmentosNuevos),
            ];
        } catch (Exception $e) {
            return ['success' => false, 'mensaje' => 'Error procesando Excel: ' . $e->getMessage()];
        }
    }

    public function confirmar(Request $request)
    {
        $cacheKey = $request->input('cacheKey');
        if (!$cacheKey || !Cache::has($cacheKey)) {
            return ['success' => false, 'mensaje' => 'La sesión expiró. Suba el Excel y valide nuevamente.'];
        }
        $data = Cache::get($cacheKey);

        try {
            DB::transaction(function () use ($data) {
                $mapaSegNuevos = [];
                foreach ($data['segmentos_nuevos'] as $s) {
                    $id = DB::table('so_segmento')->insertGetId([
                        'nombre'     => $s['nombre'],
                        'id_marca'   => $s['id_marca'],
                        'activo'     => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $mapaSegNuevos[$s['id_marca'] . '|' . mb_strtoupper($s['nombre'])] = $id;
                }

                foreach ($data['productos_nuevos'] as $p) {
                    $idSegmento = null;
                    if (!empty($p['segmento_txt']) && $p['es_olle']) {
                        $idSegmento = $mapaSegNuevos[$p['id_marca'] . '|' . mb_strtoupper($p['segmento_txt'])] ?? null;
                        if (!$idSegmento) {
                            $seg = DB::table('so_segmento')
                                ->where('id_marca', $p['id_marca'])
                                ->whereRaw('UPPER(nombre) = ?', [mb_strtoupper($p['segmento_txt'])])
                                ->first();
                            $idSegmento = $seg ? $seg->id : null;
                        }
                    }

                    DB::table('so_products')->insert([
                        'cod_solomon' => $p['cod_solomon'] ?: null,
                        'cod_mgta'    => $p['cod_mgta']    ?: null,
                        'ref_prov'    => $p['ref_prov']    ?: null,
                        'cod_barra'   => $p['cod_barra']   ?: null,
                        'id_linea'    => $p['id_linea'],
                        'id_segmento' => $idSegmento,
                        'producto'    => $p['descripcion'],
                        'pvs'         => $p['pvs'],
                        'ml'          => $p['ml'] ?: null,
                    ]);
                }

                foreach ($data['actualizaciones_segmento'] as $a) {
                    $idSeg = $a['id_segmento'] ?? null;
                    if (!$idSeg && !empty($a['segmento_txt']) && !empty($a['id_marca'])) {
                        $idSeg = $mapaSegNuevos[$a['id_marca'] . '|' . mb_strtoupper($a['segmento_txt'])] ?? null;
                    }
                    if ($idSeg) {
                        DB::table('so_products')->where('id', $a['id_producto'])->update(['id_segmento' => $idSeg]);
                    }
                }
            });

            $this->guardarLog(\Session::get('id'),
                "Validador XLS confirmado: " . count($data['productos_nuevos']) . " prods nuevos, "
                . count($data['segmentos_nuevos']) . " segmentos nuevos, "
                . count($data['actualizaciones_segmento']) . " segmentos actualizados",
                'C');

            Cache::forget($cacheKey);

            return [
                'success' => true,
                'mensaje' => 'Se agregaron ' . count($data['productos_nuevos']) . ' productos, '
                    . count($data['segmentos_nuevos']) . ' segmentos nuevos y se actualizaron '
                    . count($data['actualizaciones_segmento']) . ' segmentos de productos existentes.',
            ];
        } catch (Exception $e) {
            return ['success' => false, 'mensaje' => 'Error al guardar: ' . $e->getMessage()];
        }
    }
}
