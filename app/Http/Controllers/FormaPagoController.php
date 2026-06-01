<?php
/*
 * Creado por Yorian Lara
 * Actualizado por Miguel Rondón
 * Sistema de Control Registros Sanitarios y SellOut
 */
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Http\Traits\traitLog;
use Exception;
use DB;

class FormaPagoController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        return view('formas_pago');
    }

    public function listar(Request $request)
    {
        return DB::table('so_forma_pago')->orderBy('nombre')->get();
    }

    public function guardar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|max:150',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => $validator->errors()];
        }

        try {
            $datos = [
                'nombre' => strtoupper(trim($request['nombre'])),
                'activo' => $request->has('activo') ? 1 : 0,
                'updated_at' => now(),
            ];

            if (empty($request['idx'])) {
                $existe = DB::table('so_forma_pago')->whereRaw('UPPER(TRIM(nombre)) = ?', [strtoupper(trim($request['nombre']))])->exists();
                if ($existe) {
                    return ['success' => false, 'mensaje' => 'Ya existe una forma de pago con ese nombre'];
                }
                $datos['created_at'] = now();
                DB::table('so_forma_pago')->insert($datos);
                $this->guardarLog(\Session::get('id'), 'Creó forma de pago: ' . $datos['nombre'], 'C');
                $mensaje = 'Forma de pago creada satisfactoriamente';
            } else {
                DB::table('so_forma_pago')->where('id', $request['idx'])->update($datos);
                $this->guardarLog(\Session::get('id'), 'Actualizó forma de pago id=' . $request['idx'], 'U');
                $mensaje = 'Forma de pago actualizada satisfactoriamente';
            }
            return ['success' => true, 'mensaje' => $mensaje];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }

    public function eliminar(Request $request)
    {
        try {
            $enUso = DB::table('so_consultores')->where('id_forma_pago', $request['id'])->count();
            if ($enUso > 0) {
                return ['success' => false, 'mensaje' => 'No se puede eliminar: hay ' . $enUso . ' consultor(es) usando esta forma de pago'];
            }
            DB::table('so_forma_pago')->where('id', $request['id'])->delete();
            $this->guardarLog(\Session::get('id'), 'Eliminó forma de pago id=' . $request['id'], 'D');
            return ['success' => true, 'mensaje' => 'Forma de pago eliminada satisfactoriamente'];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }
}
