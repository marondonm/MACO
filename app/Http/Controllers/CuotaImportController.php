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
use App\Exports\PlantillaCuotasPropiasExport;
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

    /**
     * Reporte de cuotas cargadas por gerente regional para validar la importación.
     * Matriz tienda × categoría con totales por fila/columna.
     */
    public function reporte(Request $request)
    {
        $hoy = Carbon::now();
        $mes  = (int)($request->input('mes')  ?: $hoy->month);
        $anio = (int)($request->input('anio') ?: $hoy->year);
        $idGteReg = $request->input('id_gte_reg'); // null = todos

        $anios = range($hoy->year - 2, $hoy->year + 1);

        $gerentes = DB::table('so_coordreg')
            ->selectRaw("id, CONCAT(IFNULL(nombres,''),' ',IFNULL(apellidos,'')) AS nombre")
            ->orderBy('nombre')
            ->get();

        $categorias = DB::table('so_categoria_gr')
            ->where('activo', 1)
            ->orderBy('orden')->orderBy('nombre')
            ->get();

        // Tiendas con cuotas cargadas en el mes/año (filtradas opcionalmente por gte regional)
        $qTiendas = DB::table('so_tiendas AS t')
            ->select('t.id', 't.codigo', 't.tienda', 't.id_coor_reg',
                     DB::raw("CONCAT(IFNULL(cr.nombres,''),' ',IFNULL(cr.apellidos,'')) AS gerente"))
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 't.id_coor_reg')
            ->whereExists(function ($q) use ($mes, $anio) {
                $q->select(DB::raw(1))->from('so_cuota_tienda')
                  ->whereColumn('id_tienda','t.id')
                  ->where('mes',$mes)->where('anio',$anio);
            });
        if ($idGteReg) {
            $qTiendas->where('t.id_coor_reg', $idGteReg);
        }
        $tiendas = $qTiendas->orderBy('gerente')->orderBy('t.tienda')->get();

        // Cuotas cargadas en mes/año, indexadas por id_tienda|id_categoria_gr
        $cuotas = DB::table('so_cuota_tienda')
            ->where('mes', $mes)->where('anio', $anio)
            ->get()
            ->keyBy(fn($r) => $r->id_tienda . '|' . $r->id_categoria_gr);

        // Armado de la matriz
        $filas = [];
        $totCol = [];
        foreach ($categorias as $c) $totCol[$c->id] = 0;
        $totalGeneral = 0;

        foreach ($tiendas as $t) {
            $valores = [];
            $totFila = 0;
            foreach ($categorias as $c) {
                $k = $t->id . '|' . $c->id;
                $cu = isset($cuotas[$k]) ? (int)$cuotas[$k]->cuota_und : 0;
                $valores[$c->id] = $cu;
                $totFila += $cu;
                $totCol[$c->id] += $cu;
            }
            $filas[] = (object)[
                'gerente' => trim($t->gerente) ?: '(Sin gerente)',
                'codigo'  => $t->codigo,
                'tienda'  => $t->tienda,
                'valores' => $valores,
                'total'   => $totFila,
            ];
            $totalGeneral += $totFila;
        }

        $this->guardarLog(\Session::get('id'), "Consultó reporte de cuotas {$mes}/{$anio}", 'R');

        return view('cuotas_reporte', compact(
            'anios', 'mes', 'anio', 'gerentes', 'idGteReg',
            'categorias', 'filas', 'totCol', 'totalGeneral'
        ));
    }

    public function plantilla(Request $request)
    {
        $hoy = Carbon::now();
        $mes  = (int)($request->input('mes')  ?: $hoy->month);
        $anio = (int)($request->input('anio') ?: $hoy->year);
        $tipo = $request->input('tipo', 'regular'); // regular | propias
        $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

        $this->guardarLog(\Session::get('id'), "Descargó plantilla de cuotas ({$tipo}) {$mes}/{$anio}", 'R');

        if ($tipo === 'propias') {
            $nombre = 'plantilla_cuotas_propias_' . ($meses[$mes] ?? $mes) . '_' . $anio . '.xlsx';
            return Excel::download(new PlantillaCuotasPropiasExport($mes, $anio), $nombre);
        }
        $nombre = 'plantilla_cuotas_' . ($meses[$mes] ?? $mes) . '_' . $anio . '.xlsx';
        return Excel::download(new PlantillaCuotasExport($mes, $anio), $nombre);
    }

    public function previsualizar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mes'   => 'required|integer|min:1|max:12',
            'anio'  => 'required|integer|min:2000|max:2100',
            'excel' => 'required|file|mimes:xlsx,xls',
            'tipo'  => 'nullable|in:regular,propias',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => 'Parámetros inválidos', 'errors' => $validator->errors()];
        }

        $tipo = $request->input('tipo', 'regular');

        try {
            $analisis = $tipo === 'propias'
                ? $this->procesarArchivoPropias(
                    $request->file('excel'),
                    (int)$request['mes'],
                    (int)$request['anio']
                )
                : $this->procesarArchivo(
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
     * Procesa el Excel de cuotas con el formato bloqueado de la gerente.
     *
     * Estructura esperada por HOJA (una hoja por gerente regional):
     *   R2: headers de CATEGORÍA en celdas combinadas (ej. F2='FRAGANCIAS MACOSARTO', M2='FRAGANCIAS PUIG PRESTIGIO', ...)
     *   R3: sub-headers por categoría: Ventas Mes Anterior | Inventario | Cuota Mes | Ventas Mes | % Var | % Cobertura
     *   R4 en adelante: datos por tienda
     *     A=Gerente Regional | B=Ciudad | C=Código de cliente | D=Tienda | (luego bloques por categoría)
     *
     * Si una hoja no tiene este formato (sin categorías en R2), se omite con aviso.
     */
    private function procesarArchivo($file, int $mes, int $anio): array
    {
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'mensaje' => 'No se pudo abrir el archivo Excel: ' . $e->getMessage(),
                'resumen' => ['filas_leidas' => 0],
            ];
        }

        // Mapas auxiliares
        $categoriasBD = DB::table('so_categoria_gr')->select('id','nombre','orden')->where('activo',1)
            ->get()->keyBy(fn($c) => $this->normalizarTexto($c->nombre));
        // Alias de variantes que la gerente usa en sus headers
        $aliasCategorias = [
            'FRAGANCIAS PUIG PRESTIGIO' => 'FRAGANCIAS PUIG PRESTIGE',
        ];

        // Headers en R2 que NO son categorías y deben ignorarse (totalizadores)
        $headersIgnorar = ['TOTAL UNIDADES', 'TOTAL', 'TOTAL VENTAS', 'TOTAL GENERAL'];

        $tiendasBD = DB::table('so_tiendas AS t')
            ->select('t.id', 't.codigo', 't.tienda', 'cr.nombres AS cr_nom', 'cr.apellidos AS cr_ape')
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 't.id_coor_reg')
            ->get()->keyBy('codigo');

        $hojasProcesadas = [];
        $hojasOmitidas   = [];
        $erroresTiendas  = [];
        $erroresGerentes = [];
        $erroresCategorias = [];
        $cuotasParaUpsert = [];
        $categoriasDetectadasAll = [];
        $filasLeidas = 0;
        $tiendasOk = 0;
        $cuotasNuevas = 0;
        $cuotasASobrescribir = 0;

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $tituloHoja = $sheet->getTitle();
            $hr = $sheet->getHighestRow();
            $hc = $sheet->getHighestColumn();
            $hcIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($hc);

            // 1. Buscar categorías en R2
            $catCols = []; // [columnaIndex => ['id'=>..., 'nombre'=>...]]
            for ($colIdx = 1; $colIdx <= $hcIdx; $colIdx++) {
                $colStr = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
                $v = trim((string)$sheet->getCell($colStr . '2')->getValue());
                if ($v === '') continue;

                $norm = $this->normalizarTexto($v);
                // Ignorar headers que no son categorías (totalizadores)
                if (in_array($norm, $headersIgnorar, true)) continue;
                // Resolver alias
                if (isset($aliasCategorias[$norm])) $norm = $aliasCategorias[$norm];

                if (isset($categoriasBD[$norm])) {
                    $catCols[$colIdx] = [
                        'id'        => $categoriasBD[$norm]->id,
                        'nombre'    => $categoriasBD[$norm]->nombre,
                        'col_header'=> $colStr,
                    ];
                } else {
                    // Header de categoría que no matchea con BD
                    $erroresCategorias[] = [
                        'hoja'   => $tituloHoja,
                        'header' => $v,
                    ];
                }
            }

            if (empty($catCols)) {
                $hojasOmitidas[] = [
                    'hoja'   => $tituloHoja,
                    'motivo' => 'Sin categorías reconocidas en R2 (hoja con formato viejo o vacía)',
                ];
                continue;
            }

            // 2. Para cada categoría, buscar la columna de "Cuota" en R3 mirando a la derecha
            foreach ($catCols as $cIdx => &$cat) {
                $cuotaCol = null;
                // Limitar búsqueda al siguiente header de categoría
                $siguienteCat = null;
                foreach ($catCols as $otroIdx => $_) {
                    if ($otroIdx > $cIdx && ($siguienteCat === null || $otroIdx < $siguienteCat)) {
                        $siguienteCat = $otroIdx;
                    }
                }
                $limite = $siguienteCat ?? min($hcIdx + 1, $cIdx + 10);

                for ($colIdx = $cIdx; $colIdx < $limite; $colIdx++) {
                    $colStr = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
                    $sub = $this->normalizarTexto((string)$sheet->getCell($colStr . '3')->getValue());
                    if (strpos($sub, 'CUOTA') === 0) {
                        $cuotaCol = $colIdx;
                        break;
                    }
                }
                $cat['cuota_col_idx'] = $cuotaCol;
                $cat['cuota_col_str'] = $cuotaCol ? \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cuotaCol) : null;
            }
            unset($cat);

            // 3. Recolectar nombres de categorías detectadas para el resumen
            foreach ($catCols as $c) {
                if (!in_array($c['nombre'], $categoriasDetectadasAll, true)) {
                    $categoriasDetectadasAll[] = $c['nombre'];
                }
            }

            // 4. Iterar filas de tiendas a partir de R4
            $tiendasEnHoja = 0;
            for ($r = 4; $r <= $hr; $r++) {
                $gerenteX  = trim((string)$sheet->getCell('A' . $r)->getValue());
                $codTiendaRaw = trim((string)$sheet->getCell('C' . $r)->getValue());
                $nomTienda = trim((string)$sheet->getCell('D' . $r)->getValue());

                // Saltar fila TOTAL o vacía
                if (mb_strtoupper($nomTienda) === 'TOTAL' || $codTiendaRaw === '') continue;
                if ($gerenteX === '' && $codTiendaRaw === '' && $nomTienda === '') continue;

                $filasLeidas++;

                // Normalizar código: el Excel lo trae con ceros a la izquierda (000019), BD lo guarda numérico (19)
                $codTienda = ltrim($codTiendaRaw, '0');
                if ($codTienda === '') $codTienda = '0';

                if (!isset($tiendasBD[$codTienda])) {
                    $erroresTiendas[] = [
                        'hoja'   => $tituloHoja,
                        'fila'   => $r,
                        'codigo' => $codTiendaRaw,
                        'tienda' => $nomTienda,
                    ];
                    continue;
                }

                $tBD = $tiendasBD[$codTienda];
                $gerenteBD = trim(($tBD->cr_nom ?? '') . ' ' . ($tBD->cr_ape ?? ''));

                if ($gerenteX !== '' && $this->normalizarTexto($gerenteX) !== $this->normalizarTexto($gerenteBD)) {
                    $erroresGerentes[] = [
                        'hoja'        => $tituloHoja,
                        'fila'        => $r,
                        'codigo'      => $codTienda,
                        'tienda'      => $nomTienda,
                        'gerente_xls' => $gerenteX,
                        'gerente_bd'  => $gerenteBD ?: '(sin asignar)',
                    ];
                    continue;
                }

                $tiendasOk++;
                $tiendasEnHoja++;

                // Leer cuota por cada categoría
                foreach ($catCols as $cat) {
                    if (!$cat['cuota_col_idx']) continue;
                    $valor = $sheet->getCell($cat['cuota_col_str'] . $r)->getValue();
                    if ($valor === null || $valor === '' || !is_numeric($valor) || (int)$valor <= 0) continue;

                    $existente = DB::table('so_cuota_tienda')
                        ->where('id_tienda', $tBD->id)
                        ->where('id_categoria_gr', $cat['id'])
                        ->where('mes', $mes)
                        ->where('anio', $anio)
                        ->exists();

                    if ($existente) $cuotasASobrescribir++; else $cuotasNuevas++;

                    $cuotasParaUpsert[] = [
                        'id_tienda'       => $tBD->id,
                        'id_categoria_gr' => $cat['id'],
                        'cuota_und'       => (int)$valor,
                    ];
                }
            }

            $hojasProcesadas[] = [
                'hoja'       => $tituloHoja,
                'tiendas'    => $tiendasEnHoja,
                'categorias' => array_values(array_map(fn($c) => $c['nombre'], $catCols)),
            ];
        }

        // Deduplicar errores de categorías (mismo header puede aparecer en varias hojas)
        $erroresCategorias = array_values(array_unique(array_map(fn($e) => $e['header'] ?? $e, $erroresCategorias)));

        $ok = empty($erroresTiendas) && empty($erroresCategorias) && empty($erroresGerentes) && !empty($hojasProcesadas);

        return [
            'ok'                => $ok,
            'resumen'           => [
                'hojas_procesadas'      => count($hojasProcesadas),
                'hojas_omitidas'        => count($hojasOmitidas),
                'filas_leidas'          => $filasLeidas,
                'tiendas_ok'            => $tiendasOk,
                'cuotas_nuevas'         => $cuotasNuevas,
                'cuotas_a_sobrescribir' => $cuotasASobrescribir,
                'categorias_detectadas' => $categoriasDetectadasAll,
            ],
            'hojas_procesadas'   => $hojasProcesadas,
            'hojas_omitidas'     => $hojasOmitidas,
            'errores_tiendas'    => $erroresTiendas,
            'errores_categorias' => $erroresCategorias,
            'errores_gerentes'   => $erroresGerentes,
            'cuotas_para_upsert' => $cuotasParaUpsert,
        ];
    }

    /**
     * Procesa el Excel SIMPLE de cuotas para TIENDAS PROPIAS (cadena GLAM/ECLAT).
     *
     * Estructura esperada:
     *   R1: headers (CODIGO | TIENDA | Cuota OLLE ...)
     *   R2+: una fila por tienda con código en A y cuota OLLE en C
     *
     * Solo se procesan tiendas con id_cadena=6 (TIENDAS PROPIAS).
     */
    private function procesarArchivoPropias($file, int $mes, int $anio): array
    {
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (\Throwable $e) {
            return ['ok' => false, 'errores_globales' => ['Error abriendo el archivo: ' . $e->getMessage()]];
        }

        $idCategoriaOlle = DB::table('so_categoria_gr')->where('nombre', 'OLLE')->value('id');
        if (!$idCategoriaOlle) {
            return ['ok' => false, 'errores_globales' => ['No existe la categoría OLLE en la base de datos.']];
        }

        // Tiendas propias indexadas por codigo (normalizado sin ceros a la izquierda)
        $tiendasPropias = DB::table('so_tiendas')
            ->where('id_cadena', 6)
            ->get()
            ->keyBy(fn($t) => ltrim((string)$t->codigo, '0'));

        $sheet = $spreadsheet->getActiveSheet();
        $hr = $sheet->getHighestRow();

        $filasLeidas = 0;
        $tiendasOk = 0;
        $cuotasNuevas = 0;
        $cuotasASobrescribir = 0;
        $erroresTiendas = [];
        $cuotasParaUpsert = [];

        for ($r = 2; $r <= $hr; $r++) {
            $codigoRaw = trim((string)$sheet->getCell('A' . $r)->getValue());
            $nombre    = trim((string)$sheet->getCell('B' . $r)->getValue());
            $cuotaRaw  = $sheet->getCell('C' . $r)->getValue();

            if ($codigoRaw === '' && $nombre === '') continue;
            $filasLeidas++;

            $codigoNorm = ltrim($codigoRaw, '0');
            $tBD = $tiendasPropias[$codigoNorm] ?? null;

            if (!$tBD) {
                $erroresTiendas[] = [
                    'fila'   => $r,
                    'codigo' => $codigoRaw,
                    'tienda' => $nombre,
                    'motivo' => 'No es tienda propia (id_cadena ≠ 6) o no existe en BD',
                ];
                continue;
            }

            $tiendasOk++;

            // Validar cuota
            if ($cuotaRaw === null || $cuotaRaw === '') continue; // sin cuota, no hace nada
            if (!is_numeric($cuotaRaw) || (int)$cuotaRaw <= 0) {
                $erroresTiendas[] = [
                    'fila'   => $r,
                    'codigo' => $codigoRaw,
                    'tienda' => $nombre,
                    'motivo' => "Cuota inválida: '{$cuotaRaw}' (debe ser entero positivo)",
                ];
                continue;
            }

            $existente = DB::table('so_cuota_tienda')
                ->where('id_tienda', $tBD->id)
                ->where('id_categoria_gr', $idCategoriaOlle)
                ->where('mes', $mes)
                ->where('anio', $anio)
                ->exists();

            if ($existente) $cuotasASobrescribir++; else $cuotasNuevas++;

            $cuotasParaUpsert[] = [
                'id_tienda'       => $tBD->id,
                'id_categoria_gr' => $idCategoriaOlle,
                'cuota_und'       => (int)$cuotaRaw,
            ];
        }

        $ok = empty($erroresTiendas);

        return [
            'ok'              => $ok,
            'tipo'            => 'propias',
            'resumen'         => [
                'filas_leidas'          => $filasLeidas,
                'tiendas_ok'            => $tiendasOk,
                'cuotas_nuevas'         => $cuotasNuevas,
                'cuotas_a_sobrescribir' => $cuotasASobrescribir,
                'categorias_detectadas' => ['OLLE'],
            ],
            'hojas_procesadas'   => [['hoja' => $sheet->getTitle(), 'tiendas' => $tiendasOk, 'categorias' => ['OLLE']]],
            'hojas_omitidas'     => [],
            'errores_tiendas'    => $erroresTiendas,
            'errores_categorias' => [],
            'errores_gerentes'   => [],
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
