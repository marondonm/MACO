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

class IncentivoMarcaController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        // Solo marcas que ya tienen al menos un segmento creado:
        // crear un incentivo sin segmento disponible no tiene sentido.
        $marcas = DB::table('so_marca AS m')
            ->select('m.id', 'm.marca')
            ->whereNotNull('m.marca')
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('so_segmento AS s')
                    ->whereColumn('s.id_marca', 'm.id');
            })
            ->orderBy('m.marca')
            ->get();
        return view('incentivos', compact('marcas'));
    }

    public function listar(Request $request)
    {
        $incentivos = DB::table('so_incentivo_marca AS i')
            ->select(
                'i.id',
                'i.id_marca',
                'm.marca',
                'i.id_segmento',
                's.nombre AS segmento',
                's.fecha_desde',
                's.fecha_hasta',
                'i.valor_und',
                'i.activo'
            )
            ->join('so_marca AS m', 'm.id', '=', 'i.id_marca')
            ->join('so_segmento AS s', 's.id', '=', 'i.id_segmento')
            ->orderBy('m.marca')
            ->orderBy('s.nombre')
            ->get();
        return $incentivos;
    }

    public function segmentosPorMarca(Request $request)
    {
        $segmentos = DB::table('so_segmento')
            ->select('id', 'nombre', 'fecha_desde', 'fecha_hasta')
            ->where('id_marca', $request['id_marca'])
            ->where('activo', 1)
            ->orderBy('nombre')
            ->get();
        return $segmentos;
    }

    public function guardar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'marca'     => 'required|integer',
            'segmento'  => 'required|integer',
            'valor_und' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => $validator->errors()];
        }

        try {
            $datos = [
                'id_marca'    => $request['marca'],
                'id_segmento' => $request['segmento'],
                'valor_und'   => $request['valor_und'],
                'activo'      => $request->has('activo') ? 1 : 0,
                'updated_at'  => now(),
            ];

            // Validar que el segmento pertenece a esa marca
            $segOk = DB::table('so_segmento')
                ->where('id', $request['segmento'])
                ->where('id_marca', $request['marca'])
                ->exists();
            if (!$segOk) {
                return ['success' => false, 'mensaje' => 'El segmento seleccionado no pertenece a la marca'];
            }

            if (empty($request['idx'])) {
                $existente = DB::table('so_incentivo_marca')
                    ->where('id_marca', $request['marca'])
                    ->where('id_segmento', $request['segmento'])
                    ->exists();
                if ($existente) {
                    return ['success' => false, 'mensaje' => 'Ya existe un incentivo para esta combinación marca+segmento'];
                }
                $datos['created_at'] = now();
                DB::table('so_incentivo_marca')->insert($datos);
                $this->guardarLog(\Session::get('id'), 'Creó incentivo: ' . json_encode($datos), 'C');
                $mensaje = 'Incentivo creado satisfactoriamente';
            } else {
                DB::table('so_incentivo_marca')->where('id', $request['idx'])->update($datos);
                $this->guardarLog(\Session::get('id'), 'Actualizó incentivo id=' . $request['idx'] . ': ' . json_encode($datos), 'U');
                $mensaje = 'Incentivo actualizado satisfactoriamente';
            }

            $this->sincronizarFlagIncentivo($request['marca']);

            return ['success' => true, 'mensaje' => $mensaje];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }

    public function eliminar(Request $request)
    {
        try {
            $idMarca = DB::table('so_incentivo_marca')->where('id', $request['id'])->value('id_marca');
            DB::table('so_incentivo_marca')->where('id', $request['id'])->delete();
            if ($idMarca) {
                $this->sincronizarFlagIncentivo($idMarca);
            }
            $this->guardarLog(\Session::get('id'), 'Eliminó incentivo id=' . $request['id'], 'D');
            return ['success' => true, 'mensaje' => 'Incentivo eliminado satisfactoriamente'];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }

    /**
     * Mantiene so_marca.tiene_incentivo sincronizado: 1 si la marca tiene al menos
     * un incentivo activo configurado, 0 si no.
     */
    private function sincronizarFlagIncentivo($idMarca)
    {
        $tiene = DB::table('so_incentivo_marca')
            ->where('id_marca', $idMarca)
            ->where('activo', 1)
            ->exists();
        DB::table('so_marca')
            ->where('id', $idMarca)
            ->update(['tiene_incentivo' => $tiene ? 1 : 0]);
    }
}
