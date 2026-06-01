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
use App\Exports\CoberturaGRResumenExport;
use App\Exports\CoberturaGRDetalleExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Exception;
use DB;

class CoberturaGRController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        $hoy = Carbon::now();
        $anios = range($hoy->year - 2, $hoy->year + 1);
        return view('cobertura_gr', compact('anios'));
    }

    /**
     * Resumen por Gerente Regional, desglosado por categoría:
     * Una fila por gerente, con cuota/ventas/% por cada categoría + total del gerente.
     */
    public function resumen(Request $request)
    {
        $mes  = (int)$request['mes'];
        $anio = (int)$request['anio'];

        $categorias = DB::table('so_categoria_gr')
            ->where('activo', 1)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        // Cuotas por (gerente, categoría)
        $cuotas = DB::table('so_cuota_tienda AS q')
            ->select('t.id_coor_reg AS id_gerente', 'q.id_categoria_gr', DB::raw('SUM(q.cuota_und) AS cuota'))
            ->join('so_tiendas AS t', 't.id', '=', 'q.id_tienda')
            ->where('q.mes', $mes)
            ->where('q.anio', $anio)
            ->groupBy('t.id_coor_reg', 'q.id_categoria_gr')
            ->get()
            ->keyBy(fn($r) => $r->id_gerente . '|' . $r->id_categoria_gr);

        // Ventas por (gerente, categoría)
        $ventas = DB::table('so_sellout AS so')
            ->select('t.id_coor_reg AS id_gerente', 'cgm.id_categoria_gr', DB::raw('SUM(so.und_vendidas) AS unds'))
            ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
            ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
            ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->join('so_categoria_gr_marca AS cgm', 'cgm.id_marca', '=', 'm.id')
            ->whereYear('so.fecha', $anio)
            ->whereMonth('so.fecha', $mes)
            ->groupBy('t.id_coor_reg', 'cgm.id_categoria_gr')
            ->get()
            ->keyBy(fn($r) => $r->id_gerente . '|' . $r->id_categoria_gr);

        // Gerentes que tengan cuota o ventas
        $gerentes = DB::table('so_coordreg AS cr')
            ->select('cr.id', DB::raw("CONCAT(cr.nombres,' ',cr.apellidos) AS gerente"))
            ->where(function ($q) use ($mes, $anio) {
                $q->whereExists(function ($sub) use ($mes, $anio) {
                    $sub->select(DB::raw(1))->from('so_cuota_tienda AS q2')
                        ->join('so_tiendas AS t2', 't2.id', '=', 'q2.id_tienda')
                        ->whereColumn('t2.id_coor_reg', 'cr.id')->where('q2.mes', $mes)->where('q2.anio', $anio);
                })->orWhereExists(function ($sub) use ($mes, $anio) {
                    $sub->select(DB::raw(1))->from('so_sellout AS so2')
                        ->join('so_tiendas AS t3', 't3.codigo', '=', 'so2.cod_tienda')
                        ->whereColumn('t3.id_coor_reg', 'cr.id')->whereYear('so2.fecha', $anio)->whereMonth('so2.fecha', $mes);
                });
            })
            ->orderBy('gerente')
            ->get();

        $filas = [];
        $totCol = [];
        foreach ($categorias as $c) { $totCol[$c->id] = ['cuota' => 0, 'ventas' => 0]; }
        $totGenCuota = 0; $totGenVentas = 0;

        foreach ($gerentes as $g) {
            $rowCategorias = [];
            $totalCuota = 0; $totalVentas = 0;
            foreach ($categorias as $c) {
                $k = $g->id . '|' . $c->id;
                $cuota = isset($cuotas[$k]) ? (int)$cuotas[$k]->cuota : 0;
                $vend  = isset($ventas[$k]) ? (int)$ventas[$k]->unds : 0;
                $cob = $cuota > 0 ? round(($vend / $cuota) * 100, 2) : null;
                $rowCategorias[$c->id] = ['cuota' => $cuota, 'ventas' => $vend, 'cobertura' => $cob];
                $totalCuota += $cuota;
                $totalVentas += $vend;
                $totCol[$c->id]['cuota'] += $cuota;
                $totCol[$c->id]['ventas'] += $vend;
            }
            $filas[] = [
                'gerente'       => trim($g->gerente),
                'categorias'    => $rowCategorias,
                'total_cuota'   => $totalCuota,
                'total_ventas'  => $totalVentas,
                'total_alcance' => $totalCuota > 0 ? round(($totalVentas / $totalCuota) * 100, 2) : 0,
            ];
            $totGenCuota += $totalCuota;
            $totGenVentas += $totalVentas;
        }

        return [
            'success'    => true,
            'categorias' => $categorias->map(fn($c) => ['id' => $c->id, 'nombre' => $c->nombre])->values(),
            'filas'      => $filas,
            'totales_categoria' => $totCol,
            'total_general' => [
                'cuota'   => $totGenCuota,
                'ventas'  => $totGenVentas,
                'alcance' => $totGenCuota > 0 ? round(($totGenVentas / $totGenCuota) * 100, 2) : 0,
            ],
        ];
    }

    /**
     * Detalle por gerente → tienda con columnas por categoría:
     * Para cada (tienda, categoría) muestra: cuota, ventas, % cobertura
     */
    public function detalle(Request $request)
    {
        $mes  = (int)$request['mes'];
        $anio = (int)$request['anio'];

        $categorias = DB::table('so_categoria_gr')
            ->where('activo', 1)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        // Todas las tiendas que tengan cuota o ventas en el periodo
        $tiendas = DB::table('so_tiendas AS t')
            ->select('t.id', 't.codigo', 't.tienda',
                     DB::raw("CONCAT(IFNULL(cr.nombres,''),' ',IFNULL(cr.apellidos,'')) AS gerente"),
                     'r.region')
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 't.id_coor_reg')
            ->leftJoin('so_regiones AS r', 'r.id', '=', 'cr.region')
            ->where(function ($q) use ($mes, $anio) {
                $q->whereExists(function ($sub) use ($mes, $anio) {
                    $sub->select(DB::raw(1))
                        ->from('so_cuota_tienda')
                        ->whereColumn('id_tienda', 't.id')
                        ->where('mes', $mes)
                        ->where('anio', $anio);
                })->orWhereExists(function ($sub) use ($mes, $anio) {
                    $sub->select(DB::raw(1))
                        ->from('so_sellout')
                        ->whereColumn('cod_tienda', 't.codigo')
                        ->whereYear('fecha', $anio)
                        ->whereMonth('fecha', $mes);
                });
            })
            ->orderBy('gerente')
            ->orderBy('t.tienda')
            ->get();

        // Mapa de cuotas por (id_tienda|id_categoria)
        $cuotas = DB::table('so_cuota_tienda')
            ->where('mes', $mes)
            ->where('anio', $anio)
            ->get()
            ->keyBy(fn($r) => $r->id_tienda . '|' . $r->id_categoria_gr);

        // Mapa de ventas por (id_tienda|id_categoria)
        $ventas = DB::table('so_sellout AS so')
            ->select('t.id AS id_tienda',
                     'cgm.id_categoria_gr',
                     DB::raw('SUM(so.und_vendidas) AS unds'))
            ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
            ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
            ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->join('so_categoria_gr_marca AS cgm', 'cgm.id_marca', '=', 'm.id')
            ->whereYear('so.fecha', $anio)
            ->whereMonth('so.fecha', $mes)
            ->groupBy('t.id', 'cgm.id_categoria_gr')
            ->get()
            ->keyBy(fn($r) => $r->id_tienda . '|' . $r->id_categoria_gr);

        // Construir filas
        $filas = [];
        foreach ($tiendas as $t) {
            $rowCategorias = [];
            $totalCuota = 0;
            $totalVentas = 0;
            $tieneAlgo = false;

            foreach ($categorias as $cat) {
                $clave = $t->id . '|' . $cat->id;
                $cuota = isset($cuotas[$clave]) ? (int)$cuotas[$clave]->cuota_und : 0;
                $vendido = isset($ventas[$clave]) ? (int)$ventas[$clave]->unds : 0;
                $cob = $cuota > 0 ? round(($vendido / $cuota) * 100, 2) : ($vendido > 0 ? null : 0);

                $rowCategorias[$cat->id] = [
                    'cuota'   => $cuota,
                    'ventas'  => $vendido,
                    'cobertura' => $cob,
                ];
                if ($cuota > 0 || $vendido > 0) $tieneAlgo = true;
                $totalCuota += $cuota;
                $totalVentas += $vendido;
            }

            if (!$tieneAlgo) continue;

            $totalAlcance = $totalCuota > 0 ? round(($totalVentas / $totalCuota) * 100, 2) : 0;
            $filas[] = [
                'gerente'    => trim($t->gerente) ?: '(Sin gerente asignado)',
                'region'     => $t->region ?? '',
                'codigo'     => $t->codigo,
                'tienda'     => $t->tienda,
                'categorias' => $rowCategorias,
                'total_cuota'   => $totalCuota,
                'total_ventas'  => $totalVentas,
                'total_alcance' => $totalAlcance,
            ];
        }

        return [
            'success'    => true,
            'categorias' => $categorias->map(fn($c) => ['id' => $c->id, 'nombre' => $c->nombre])->values(),
            'filas'      => $filas,
        ];
    }

    public function exportarResumen(Request $request)
    {
        $mes = (int)$request['mes'];
        $anio = (int)$request['anio'];
        $this->guardarLog(\Session::get('id'), "Exportó cobertura GR resumen {$mes}/{$anio}", 'R');
        $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
        $nombre = 'cobertura_gr_resumen_' . $meses[$mes] . '_' . $anio . '.xlsx';
        return Excel::download(new CoberturaGRResumenExport($mes, $anio), $nombre);
    }

    public function exportarDetalle(Request $request)
    {
        $mes = (int)$request['mes'];
        $anio = (int)$request['anio'];
        $this->guardarLog(\Session::get('id'), "Exportó cobertura GR detalle {$mes}/{$anio}", 'R');
        $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
        $nombre = 'cobertura_gr_detalle_' . $meses[$mes] . '_' . $anio . '.xlsx';
        return Excel::download(new CoberturaGRDetalleExport($mes, $anio), $nombre);
    }
}
