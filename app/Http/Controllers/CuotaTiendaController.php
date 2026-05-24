<?php
/*
 * Creado por Yorian Lara
 * Sistema de Control Registros Sanitarios y SellOut
 * R&S 2021
 */
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Http\Traits\traitLog;
use Carbon\Carbon;
use Exception;
use DB;

class CuotaTiendaController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        $tiendas = DB::table('so_tiendas')
            ->select('id', 'codigo', 'tienda')
            ->orderBy('tienda')
            ->get();

        $categorias = DB::table('so_categoria_gr')
            ->select('id', 'nombre')
            ->where('activo', 1)
            ->orderBy('nombre')
            ->get();

        $hoy = Carbon::now();
        $anios = range($hoy->year - 2, $hoy->year + 1);

        return view('cuotas', compact('tiendas', 'categorias', 'anios'));
    }

    public function listar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mes'  => 'required|integer|min:1|max:12',
            'anio' => 'required|integer|min:2000|max:2100',
        ]);
        if ($validator->fails()) {
            return [];
        }

        $cuotas = DB::table('so_cuota_tienda AS q')
            ->select(
                'q.id',
                'q.id_tienda',
                't.codigo AS cod_tienda',
                't.tienda',
                'q.id_categoria_gr',
                'c.nombre AS categoria',
                'q.mes',
                'q.anio',
                'q.cuota_und'
            )
            ->join('so_tiendas AS t', 't.id', '=', 'q.id_tienda')
            ->join('so_categoria_gr AS c', 'c.id', '=', 'q.id_categoria_gr')
            ->where('q.mes', $request['mes'])
            ->where('q.anio', $request['anio'])
            ->orderBy('t.tienda')
            ->orderBy('c.nombre')
            ->get();
        return $cuotas;
    }

    public function guardar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tienda'    => 'required|integer',
            'categoria' => 'required|integer',
            'mes'       => 'required|integer|min:1|max:12',
            'anio'      => 'required|integer|min:2000|max:2100',
            'cuota_und' => 'required|integer|min:0',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => $validator->errors()];
        }

        try {
            $datos = [
                'id_tienda'       => $request['tienda'],
                'id_categoria_gr' => $request['categoria'],
                'mes'             => $request['mes'],
                'anio'            => $request['anio'],
                'cuota_und'       => $request['cuota_und'],
                'updated_at'      => now(),
            ];

            if (empty($request['idx'])) {
                $existente = DB::table('so_cuota_tienda')
                    ->where('id_tienda', $datos['id_tienda'])
                    ->where('id_categoria_gr', $datos['id_categoria_gr'])
                    ->where('mes', $datos['mes'])
                    ->where('anio', $datos['anio'])
                    ->exists();
                if ($existente) {
                    return ['success' => false, 'mensaje' => 'Ya existe una cuota para esa tienda, categoría y periodo. Use Editar.'];
                }
                $datos['created_at'] = now();
                DB::table('so_cuota_tienda')->insert($datos);
                $this->guardarLog(\Session::get('id'), 'Creó cuota: ' . json_encode($datos), 'C');
                $mensaje = 'Cuota creada satisfactoriamente';
            } else {
                DB::table('so_cuota_tienda')->where('id', $request['idx'])->update($datos);
                $this->guardarLog(\Session::get('id'), 'Actualizó cuota id=' . $request['idx'] . ': ' . json_encode($datos), 'U');
                $mensaje = 'Cuota actualizada satisfactoriamente';
            }
            return ['success' => true, 'mensaje' => $mensaje];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }

    public function eliminar(Request $request)
    {
        try {
            DB::table('so_cuota_tienda')->where('id', $request['id'])->delete();
            $this->guardarLog(\Session::get('id'), 'Eliminó cuota id=' . $request['id'], 'D');
            return ['success' => true, 'mensaje' => 'Cuota eliminada satisfactoriamente'];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }
}
