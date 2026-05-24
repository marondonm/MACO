<?php
/*
 * Creado por Yorian Lara
 * Actualizado por Miguel Rondón
 * Sistema de Control Registros Sanitarios y SellOut
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Traits\traitLog;
use App\Exports\ComisionCompaniaExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use DB;

class ComisionCompaniaController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        $hoy = Carbon::now();
        $anios = range($hoy->year - 2, $hoy->year + 1);
        return view('comision_compania', compact('anios'));
    }

    /**
     * Devuelve los totales por (mercado TF|IM, compañía, marca).
     * Lee de so_comision_v2 (debe haberse calculado con "Comisiones v2 Nuevo" antes).
     */
    public function obtener(Request $request)
    {
        $mes  = (int)$request['mes'];
        $anio = (int)$request['anio'];

        $rows = $this->consulta($mes, $anio);
        $tieneCalculo = DB::table('so_comision_v2')->where('mes', $mes)->where('anio', $anio)->exists();

        // Agrupar en estructura jerárquica
        $estructura = ['TF' => [], 'IM' => []];

        foreach ($rows as $r) {
            $mer = $r->mercado; // 'TF' o 'IM'
            $comp = $r->nombre_compania ?? '(Sin compañía asignada)';

            if (!isset($estructura[$mer][$comp])) {
                $estructura[$mer][$comp] = [
                    'compania' => $comp,
                    'marcas'   => [],
                    'totales'  => ['unidades' => 0, 'dolares' => 0, 'comision' => 0],
                ];
            }

            $estructura[$mer][$comp]['marcas'][] = [
                'marca'    => $r->marca ?? '(Sin marca)',
                'unidades' => (int)$r->unidades,
                'dolares'  => (float)$r->dolares,
                'comision' => (float)$r->comision,
            ];
            $estructura[$mer][$comp]['totales']['unidades'] += (int)$r->unidades;
            $estructura[$mer][$comp]['totales']['dolares']  += (float)$r->dolares;
            $estructura[$mer][$comp]['totales']['comision'] += (float)$r->comision;
        }

        // Totales por mercado
        $totalMercado = ['TF' => ['unidades'=>0,'dolares'=>0,'comision'=>0],
                         'IM' => ['unidades'=>0,'dolares'=>0,'comision'=>0]];
        foreach (['TF', 'IM'] as $mer) {
            foreach ($estructura[$mer] as $comp) {
                $totalMercado[$mer]['unidades'] += $comp['totales']['unidades'];
                $totalMercado[$mer]['dolares']  += $comp['totales']['dolares'];
                $totalMercado[$mer]['comision'] += $comp['totales']['comision'];
            }
        }

        // Reformatear a array indexado para JS
        foreach (['TF', 'IM'] as $mer) {
            $estructura[$mer] = array_values($estructura[$mer]);
        }

        return [
            'success'        => true,
            'tiene_calculo'  => $tieneCalculo,
            'companias'      => $estructura,
            'total_mercado'  => $totalMercado,
        ];
    }

    public function exportar(Request $request)
    {
        $mes  = (int)$request['mes'];
        $anio = (int)$request['anio'];
        $this->guardarLog(\Session::get('id'), "Exportó comisión por compañía {$mes}/{$anio}", 'R');
        $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
        $nombre = 'comision_compania_' . $meses[$mes] . '_' . $anio . '.xlsx';
        return Excel::download(new ComisionCompaniaExport($mes, $anio), $nombre);
    }

    /**
     * Query base reutilizable por controller y export.
     * Compañía pagadora: si region=5 (Margarita) → so_marca.companiaim_id, sino so_marca.compania_id.
     */
    public function consulta($mes, $anio)
    {
        return DB::table('so_comision_v2 AS cv')
            ->selectRaw("
                CASE WHEN r.id = 5 THEN 'IM' ELSE 'TF' END AS mercado,
                CASE WHEN r.id = 5 THEN m.companiaim_id ELSE m.compania_id END AS id_compania,
                comp.compania AS nombre_compania,
                m.id AS id_marca,
                m.marca,
                SUM(so.und_vendidas) AS unidades,
                ROUND(SUM(so.s_vendidos),2) AS dolares,
                ROUND(SUM(cv.comision_total_s),2) AS comision
            ")
            ->join('so_sellout AS so', 'so.id', '=', 'cv.id_sellout')
            ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
            ->join('so_linea AS l',    'l.id', '=', 'p.id_linea')
            ->join('so_marca AS m',    'm.id', '=', 'l.id_marca')
            ->leftJoin('so_consultores AS cn', 'cn.codigo', '=', 'so.cod_consultor')
            ->leftJoin('so_coordreg AS cr',    'cr.id',     '=', 'cn.id_cr')
            ->leftJoin('so_regiones AS r',     'r.id',      '=', 'cr.region')
            ->leftJoin('so_compania AS comp',  'comp.id',   '=', DB::raw('CASE WHEN r.id = 5 THEN m.companiaim_id ELSE m.compania_id END'))
            ->where('cv.mes',  $mes)
            ->where('cv.anio', $anio)
            ->groupBy(
                DB::raw("CASE WHEN r.id = 5 THEN 'IM' ELSE 'TF' END"),
                DB::raw("CASE WHEN r.id = 5 THEN m.companiaim_id ELSE m.compania_id END"),
                'comp.compania',
                'm.id',
                'm.marca'
            )
            ->orderByRaw("CASE WHEN r.id = 5 THEN 'IM' ELSE 'TF' END")
            ->orderBy('comp.compania')
            ->orderBy('m.marca')
            ->get();
    }
}
