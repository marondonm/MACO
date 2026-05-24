<?php
/*
 * Creado por Yorian Lara
 * Actualizado por Miguel Rondón
 * Sistema de Control Registros Sanitarios y SellOut
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Http\Traits\traitLog;
use App\Exports\ComisionV2Export;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Exception;
use DB;

class ComisionV2Controller extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        $hoy = Carbon::now();
        $anios = range($hoy->year - 2, $hoy->year + 1);
        return view('comisiones_v2', compact('anios'));
    }

    /**
     * Pre-valida + calcula la comisión para un mes/año.
     * Si hay productos sin segmento en marcas con incentivo → ABORTA con la lista.
     * Si hay (tienda, categoría) con marca incentivo y sin cuota → WARNING, esas ventas se omiten.
     */
    public function calcular(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mes'  => 'required|integer|min:1|max:12',
            'anio' => 'required|integer|min:2000|max:2100',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => 'Parámetros inválidos'];
        }

        $mes = (int)$request['mes'];
        $anio = (int)$request['anio'];

        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        try {
            // ───────────────────────────────────────────────
            // PRE-VALIDACIÓN 1: productos sin segmento en marcas con incentivo activo
            // ───────────────────────────────────────────────
            $sinSegmento = DB::table('so_sellout AS so')
                ->select('p.id', 'p.cod_solomon', 'p.cod_mgta', 'p.producto', 'm.marca')
                ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
                ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
                ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
                ->whereYear('so.fecha', $anio)
                ->whereMonth('so.fecha', $mes)
                ->where('m.tiene_incentivo', 1)
                ->whereNull('p.id_segmento')
                ->distinct()
                ->get();

            if ($sinSegmento->count() > 0) {
                return [
                    'success' => false,
                    'tipo'    => 'productos_sin_segmento',
                    'mensaje' => 'Hay ' . $sinSegmento->count() . ' producto(s) de marcas con incentivo sin segmento asignado. Corrija en SellOut > Configurar > Segmentos antes de calcular.',
                    'productos' => $sinSegmento,
                ];
            }

            // ───────────────────────────────────────────────
            // PRE-VALIDACIÓN 2: cuotas faltantes para (tienda, categoría) con marca incentivo
            // ───────────────────────────────────────────────
            // Por cada (tienda, categoría) que tenga marcas con incentivo vendidas, verificar que exista cuota
            $combinacionesIncentivo = DB::table('so_sellout AS so')
                ->select(
                    'so.cod_tienda',
                    't.tienda AS nom_tienda',
                    't.id AS id_tienda',
                    'cgm.id_categoria_gr',
                    'cg.nombre AS categoria'
                )
                ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
                ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
                ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
                ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
                ->join('so_categoria_gr_marca AS cgm', 'cgm.id_marca', '=', 'm.id')
                ->join('so_categoria_gr AS cg', 'cg.id', '=', 'cgm.id_categoria_gr')
                ->whereYear('so.fecha', $anio)
                ->whereMonth('so.fecha', $mes)
                ->where('m.tiene_incentivo', 1)
                ->groupBy('so.cod_tienda', 't.tienda', 't.id', 'cgm.id_categoria_gr', 'cg.nombre')
                ->get();

            $cuotasFaltantes = [];
            $combinacionesValidas = [];
            foreach ($combinacionesIncentivo as $c) {
                $existeCuota = DB::table('so_cuota_tienda')
                    ->where('id_tienda', $c->id_tienda)
                    ->where('id_categoria_gr', $c->id_categoria_gr)
                    ->where('mes', $mes)
                    ->where('anio', $anio)
                    ->exists();
                if (!$existeCuota) {
                    $cuotasFaltantes[] = [
                        'cod_tienda' => $c->cod_tienda,
                        'tienda'     => $c->nom_tienda,
                        'categoria'  => $c->categoria,
                    ];
                } else {
                    $combinacionesValidas[$c->id_tienda . '|' . $c->id_categoria_gr] = true;
                }
            }

            // ───────────────────────────────────────────────
            // CÁLCULO DE UNIDADES POR (tienda, categoría) PARA EVALUAR CUOTA
            // ───────────────────────────────────────────────
            $unidadesPorTiendaCat = DB::table('so_sellout AS so')
                ->select(
                    't.id AS id_tienda',
                    'cgm.id_categoria_gr',
                    DB::raw('SUM(so.und_vendidas) AS und_total')
                )
                ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
                ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
                ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
                ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
                ->join('so_categoria_gr_marca AS cgm', 'cgm.id_marca', '=', 'm.id')
                ->whereYear('so.fecha', $anio)
                ->whereMonth('so.fecha', $mes)
                ->where('m.tiene_incentivo', 1)
                ->groupBy('t.id', 'cgm.id_categoria_gr')
                ->get()
                ->keyBy(fn($r) => $r->id_tienda . '|' . $r->id_categoria_gr);

            // Cuotas indexadas
            $cuotas = DB::table('so_cuota_tienda')
                ->where('mes', $mes)
                ->where('anio', $anio)
                ->get()
                ->keyBy(fn($r) => $r->id_tienda . '|' . $r->id_categoria_gr);

            // Tasa del mes
            $tasa = DB::table('so_tasa')
                ->whereYear('fecha', $anio)
                ->whereMonth('fecha', $mes)
                ->orderBy('fecha', 'desc')
                ->value('tasa');
            if (!$tasa) $tasa = 1; // Si no hay tasa cargada, dejar 1 para que comision_bs = comision_s

            // ───────────────────────────────────────────────
            // CÁLCULO PRINCIPAL
            // ───────────────────────────────────────────────
            $filas = DB::table('so_sellout AS so')
                ->select(
                    'so.id AS id_sellout',
                    'so.id_producto',
                    'so.cod_tienda',
                    'so.cod_consultor',
                    'so.und_vendidas',
                    'so.s_vendidos',
                    'so.bs_vendidos',
                    'so.valor_und',
                    'so.total_pagar',
                    'p.id_segmento',
                    'l.id_marca',
                    'm.tiene_incentivo',
                    't.id AS id_tienda',
                    'r.id AS region_id',
                    'co.comisionmg',
                    'co.comisiontf',
                    'co.tipo_m',
                    'co.tipo_t'
                )
                ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
                ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
                ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
                ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
                ->leftJoin('so_consultores AS cn', 'cn.codigo', '=', 'so.cod_consultor')
                ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 'cn.id_cr')
                ->leftJoin('so_regiones AS r', 'r.id', '=', 'cr.region')
                ->leftJoin('so_comisiones AS co', 'co.id_producto', '=', 'so.id_producto')
                ->whereYear('so.fecha', $anio)
                ->whereMonth('so.fecha', $mes)
                ->get();

            $procesadas = 0;
            $omitidasPorCuotaFaltante = 0;

            DB::beginTransaction();

            // Limpiar resultados previos del mismo periodo para que el cálculo sea idempotente
            DB::table('so_comision_v2')->where('mes', $mes)->where('anio', $anio)->delete();

            foreach ($filas as $f) {
                $idMarca = $f->id_marca;

                // Categoría de la marca (puede no existir)
                $idCategoria = DB::table('so_categoria_gr_marca')
                    ->where('id_marca', $idMarca)
                    ->value('id_categoria_gr');

                // Si marca tiene incentivo pero no hay cuota cargada → omitir
                if ($f->tiene_incentivo && $idCategoria) {
                    $clave = $f->id_tienda . '|' . $idCategoria;
                    if (!isset($combinacionesValidas[$clave])) {
                        $omitidasPorCuotaFaltante++;
                        continue;
                    }
                }

                // ── Comisión BASE (lógica de hoy: region 5 = MGTA, resto = TF)
                $esMargarita = ($f->region_id == 5);
                $tipo = $esMargarita ? $f->tipo_m : $f->tipo_t;
                $valorComi = $esMargarita ? $f->comisionmg : $f->comisiontf;

                $comisionBase = 0;
                if ($valorComi !== null && $tipo) {
                    if (strtolower($tipo) == 'p') {
                        $comisionBase = round(((float)$valorComi * (float)$f->s_vendidos) / 100, 4);
                    } else { // 'm' = monto/und
                        $comisionBase = round((float)$valorComi * (float)$f->und_vendidas, 4);
                    }
                }

                // ── Comisión INCENTIVO (solo si marca incentivo, categoría definida, cuota cumplida)
                $comisionIncentivo = 0;
                $cumpleCuota = false;
                $aplicaIncentivo = false;

                if ($f->tiene_incentivo && $idCategoria) {
                    $claveTC = $f->id_tienda . '|' . $idCategoria;
                    $cuotaRow = $cuotas[$claveTC] ?? null;
                    $undRow = $unidadesPorTiendaCat[$claveTC] ?? null;

                    if ($cuotaRow && $undRow) {
                        $cumpleCuota = (float)$undRow->und_total >= (float)$cuotaRow->cuota_und;
                        if ($cumpleCuota && $f->id_segmento) {
                            $valorUnd = DB::table('so_incentivo_marca')
                                ->where('id_marca', $idMarca)
                                ->where('id_segmento', $f->id_segmento)
                                ->where('activo', 1)
                                ->value('valor_und');
                            if ($valorUnd !== null) {
                                $comisionIncentivo = round((float)$valorUnd * (float)$f->und_vendidas, 4);
                                $aplicaIncentivo = true;
                            }
                        }
                    }
                }

                // ── Total: incentivo REEMPLAZA base cuando aplica
                $comisionTotal = $aplicaIncentivo ? $comisionIncentivo : $comisionBase;
                $comisionTotalBs = round($comisionTotal * (float)$tasa, 2);

                DB::table('so_comision_v2')->insert([
                    'id_sellout'           => $f->id_sellout,
                    'mes'                  => $mes,
                    'anio'                 => $anio,
                    'comision_base_s'      => $comisionBase,
                    'comision_incentivo_s' => $comisionIncentivo,
                    'comision_total_s'     => $comisionTotal,
                    'tasa_aplicada'        => $tasa,
                    'comision_total_bs'    => $comisionTotalBs,
                    'cumple_cuota'         => $cumpleCuota ? 1 : 0,
                    'id_categoria_gr'      => $idCategoria,
                    'calculado_at'         => now(),
                ]);

                $procesadas++;
            }

            DB::commit();

            $this->guardarLog(\Session::get('id'), "Calculó comisión v2 {$mes}/{$anio}: {$procesadas} filas, {$omitidasPorCuotaFaltante} omitidas por cuota faltante", 'C');

            // Stats finales
            $stats = DB::table('so_comision_v2')
                ->selectRaw('
                    COUNT(*) as total_filas,
                    ROUND(SUM(comision_base_s),2) as total_base,
                    ROUND(SUM(comision_incentivo_s),2) as total_incentivo,
                    ROUND(SUM(comision_total_s),2) as total_usd,
                    ROUND(SUM(comision_total_bs),2) as total_bs,
                    SUM(cumple_cuota) as filas_con_incentivo
                ')
                ->where('mes', $mes)
                ->where('anio', $anio)
                ->first();

            return [
                'success'            => true,
                'mensaje'            => 'Cálculo completado',
                'procesadas'         => $procesadas,
                'omitidas'           => $omitidasPorCuotaFaltante,
                'cuotas_faltantes'   => $cuotasFaltantes,
                'stats'              => $stats,
                'tasa_aplicada'      => $tasa,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['success' => false, 'mensaje' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Carga el último cálculo guardado para mes/año (si existe).
     * Devuelve stats + cuotas faltantes (recalculadas on-demand para que sean actuales).
     */
    public function cargar(Request $request)
    {
        $mes  = (int)$request['mes'];
        $anio = (int)$request['anio'];

        $count = DB::table('so_comision_v2')->where('mes', $mes)->where('anio', $anio)->count();

        if ($count === 0) {
            return ['success' => true, 'tiene_calculo' => false];
        }

        $stats = DB::table('so_comision_v2')
            ->selectRaw('
                COUNT(*) as total_filas,
                ROUND(SUM(comision_base_s),2) as total_base,
                ROUND(SUM(comision_incentivo_s),2) as total_incentivo,
                ROUND(SUM(comision_total_s),2) as total_usd,
                ROUND(SUM(comision_total_bs),2) as total_bs,
                SUM(cumple_cuota) as filas_con_incentivo
            ')
            ->where('mes', $mes)
            ->where('anio', $anio)
            ->first();

        $tasa = DB::table('so_comision_v2')
            ->where('mes', $mes)
            ->where('anio', $anio)
            ->value('tasa_aplicada');

        $calculadoAt = DB::table('so_comision_v2')
            ->where('mes', $mes)
            ->where('anio', $anio)
            ->max('calculado_at');

        // Cuotas faltantes — recalcular al vuelo, igual que en calcular()
        $combinacionesIncentivo = DB::table('so_sellout AS so')
            ->select('so.cod_tienda', 't.tienda AS nom_tienda', 't.id AS id_tienda', 'cgm.id_categoria_gr', 'cg.nombre AS categoria')
            ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
            ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
            ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->join('so_categoria_gr_marca AS cgm', 'cgm.id_marca', '=', 'm.id')
            ->join('so_categoria_gr AS cg', 'cg.id', '=', 'cgm.id_categoria_gr')
            ->whereYear('so.fecha', $anio)
            ->whereMonth('so.fecha', $mes)
            ->where('m.tiene_incentivo', 1)
            ->groupBy('so.cod_tienda', 't.tienda', 't.id', 'cgm.id_categoria_gr', 'cg.nombre')
            ->get();

        $cuotasFaltantes = [];
        foreach ($combinacionesIncentivo as $c) {
            $existeCuota = DB::table('so_cuota_tienda')
                ->where('id_tienda', $c->id_tienda)
                ->where('id_categoria_gr', $c->id_categoria_gr)
                ->where('mes', $mes)
                ->where('anio', $anio)
                ->exists();
            if (!$existeCuota) {
                $cuotasFaltantes[] = [
                    'cod_tienda' => $c->cod_tienda,
                    'tienda'     => $c->nom_tienda,
                    'categoria'  => $c->categoria,
                ];
            }
        }

        return [
            'success'          => true,
            'tiene_calculo'    => true,
            'stats'            => $stats,
            'tasa_aplicada'    => $tasa,
            'calculado_at'     => $calculadoAt,
            'cuotas_faltantes' => $cuotasFaltantes,
        ];
    }

    public function detalle(Request $request)
    {
        $mes = (int)$request['mes'];
        $anio = (int)$request['anio'];

        $detalle = DB::table('so_comision_v2 AS cv')
            ->select(
                'cn.codigo AS cod_consultor',
                DB::raw("CONCAT(cn.nombres,' ',cn.apellidos) AS consultor"),
                't.tienda',
                DB::raw('SUM(cv.comision_base_s) AS comision_base_s'),
                DB::raw('SUM(cv.comision_incentivo_s) AS comision_incentivo_s'),
                DB::raw('SUM(cv.comision_total_s) AS comision_total_s'),
                'cv.tasa_aplicada',
                DB::raw('SUM(cv.comision_total_bs) AS comision_total_bs')
            )
            ->join('so_sellout AS so', 'so.id', '=', 'cv.id_sellout')
            ->join('so_consultores AS cn', 'cn.codigo', '=', 'so.cod_consultor')
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->where('cv.mes', $mes)
            ->where('cv.anio', $anio)
            ->groupBy('cn.codigo', 'cn.nombres', 'cn.apellidos', 't.tienda', 'cv.tasa_aplicada')
            ->orderBy('t.tienda')
            ->orderBy('consultor')
            ->get();

        return $detalle;
    }

    public function exportar(Request $request)
    {
        $mes = (int)$request['mes'];
        $anio = (int)$request['anio'];
        $this->guardarLog(\Session::get('id'), "Exportó comisión v2 {$mes}/{$anio} a Excel", 'R');
        $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
        $nombre = 'comision_v2_' . $meses[$mes] . '_' . $anio . '.xlsx';
        return Excel::download(new ComisionV2Export($mes, $anio), $nombre);
    }
}
