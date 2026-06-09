<?php
/*
 * Mantenimiento de cadenas (so_cadena).
 * CRUD básico: listar, crear, editar, eliminar.
 * Bloquea la eliminación si hay tiendas asociadas a la cadena.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Traits\traitLog;
use DB;
use Exception;

class CadenaController extends Controller
{
    use traitLog;

    public function index()
    {
        return view('cadenas');
    }

    public function listar(Request $request)
    {
        return DB::table('so_cadena')
            ->select('id', 'cadena')
            ->selectRaw('(SELECT COUNT(*) FROM so_tiendas WHERE so_tiendas.id_cadena = so_cadena.id) AS num_tiendas')
            ->orderBy('cadena')
            ->get();
    }

    public function guardar(Request $request)
    {
        try {
            $id = $request['idx'];
            $cadena = trim(strtoupper((string)$request['cadenax']));
            if ($cadena === '') {
                return ['success' => false, 'mensaje' => 'El nombre de la cadena no puede estar vacío'];
            }

            // Validar duplicados (case-insensitive)
            $existe = DB::table('so_cadena')
                ->whereRaw('UPPER(cadena) = ?', [$cadena])
                ->when($id !== '' && $id !== null, fn($q) => $q->where('id', '!=', $id))
                ->exists();
            if ($existe) {
                return ['success' => false, 'mensaje' => "Ya existe una cadena con el nombre '{$cadena}'"];
            }

            if ($id === '' || $id === null) {
                DB::table('so_cadena')->insert(['cadena' => $cadena]);
                $this->guardarLog(\Session::get('id'), 'Creó la cadena ' . $cadena, 'C');
                $mensaje = 'Cadena creada satisfactoriamente';
            } else {
                $old = DB::table('so_cadena')->where('id', $id)->first();
                DB::table('so_cadena')->where('id', $id)->update(['cadena' => $cadena]);
                $this->guardarLog(\Session::get('id'),
                    "Actualizó cadena id={$id}: '{$old->cadena}' → '{$cadena}'", 'U');
                $mensaje = 'Cadena actualizada satisfactoriamente';
            }
            return ['success' => true, 'mensaje' => $mensaje];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }

    public function eliminar(Request $request)
    {
        try {
            $id = $request['id'];
            // Validar que no haya tiendas asociadas
            $num = DB::table('so_tiendas')->where('id_cadena', $id)->count();
            if ($num > 0) {
                return [
                    'success' => false,
                    'mensaje' => "No se puede eliminar: hay {$num} tienda(s) asociada(s) a esta cadena. Reasigne las tiendas a otra cadena primero.",
                ];
            }
            $old = DB::table('so_cadena')->where('id', $id)->first();
            DB::table('so_cadena')->where('id', $id)->delete();
            $this->guardarLog(\Session::get('id'), 'Eliminó cadena: ' . ($old->cadena ?? $id), 'D');
            return ['success' => true, 'mensaje' => 'Cadena eliminada satisfactoriamente'];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }
}
