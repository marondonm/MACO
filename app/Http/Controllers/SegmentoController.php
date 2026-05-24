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
use Exception;
use DB;

class SegmentoController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        $marcas = DB::table('so_marca')
            ->whereNotNull('marca')
            ->orderBy('marca')
            ->get();
        return view('segmentos', compact('marcas'));
    }

    public function listar(Request $request)
    {
        $segmentos = DB::table('so_segmento AS s')
            ->select('s.id', 's.nombre', 's.id_marca', 'm.marca', 's.fecha_desde', 's.fecha_hasta', 's.activo')
            ->join('so_marca AS m', 'm.id', '=', 's.id_marca')
            ->orderBy('m.marca')
            ->orderBy('s.nombre')
            ->get();
        return $segmentos;
    }

    public function guardar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|max:150',
            'marca'  => 'required|integer',
        ]);

        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => $validator->errors()];
        }

        try {
            $datos = [
                'nombre'      => strtoupper(trim($request['nombre'])),
                'id_marca'    => $request['marca'],
                'fecha_desde' => $request['fecha_desde'] ?: null,
                'fecha_hasta' => $request['fecha_hasta'] ?: null,
                'activo'      => $request->has('activo') ? 1 : 0,
            ];

            if (empty($request['idx'])) {
                $datos['created_at'] = now();
                $datos['updated_at'] = now();
                DB::table('so_segmento')->insert($datos);
                $this->guardarLog(\Session::get('id'), 'Creó segmento: ' . json_encode($datos), 'C');
                $mensaje = 'Segmento creado satisfactoriamente';
            } else {
                $datos['updated_at'] = now();
                DB::table('so_segmento')->where('id', $request['idx'])->update($datos);
                $this->guardarLog(\Session::get('id'), 'Actualizó segmento id=' . $request['idx'] . ': ' . json_encode($datos), 'U');
                $mensaje = 'Segmento actualizado satisfactoriamente';
            }
            return ['success' => true, 'mensaje' => $mensaje];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }

    public function eliminar(Request $request)
    {
        try {
            $enUso = DB::table('so_products')->where('id_segmento', $request['id'])->count();
            if ($enUso > 0) {
                return ['success' => false, 'mensaje' => 'No se puede eliminar: hay ' . $enUso . ' producto(s) usando este segmento'];
            }

            DB::table('so_segmento')->where('id', $request['id'])->delete();
            $this->guardarLog(\Session::get('id'), 'Eliminó segmento id=' . $request['id'], 'D');
            return ['success' => true, 'mensaje' => 'Segmento eliminado satisfactoriamente'];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }
}
