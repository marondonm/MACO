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

class CategoriaGrController extends Controller
{
    use traitLog;

    public function index(Request $request)
    {
        $marcas = DB::table('so_marca')
            ->whereNotNull('marca')
            ->orderBy('marca')
            ->get();
        return view('categorias_gr', compact('marcas'));
    }

    public function listar(Request $request)
    {
        $categorias = DB::table('so_categoria_gr AS c')
            ->select(
                'c.id',
                'c.nombre',
                'c.activo',
                DB::raw('COUNT(cm.id_marca) AS cant_marcas'),
                DB::raw('GROUP_CONCAT(m.marca ORDER BY m.marca SEPARATOR ", ") AS marcas')
            )
            ->leftJoin('so_categoria_gr_marca AS cm', 'cm.id_categoria_gr', '=', 'c.id')
            ->leftJoin('so_marca AS m', 'm.id', '=', 'cm.id_marca')
            ->groupBy('c.id', 'c.nombre', 'c.activo')
            ->orderBy('c.nombre')
            ->get();
        return $categorias;
    }

    public function listarMarcas(Request $request)
    {
        $ids = DB::table('so_categoria_gr_marca')
            ->where('id_categoria_gr', $request['id'])
            ->pluck('id_marca');
        return $ids;
    }

    public function guardar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre'    => 'required|max:150',
            'marcas'    => 'nullable|array',
            'marcas.*'  => 'integer',
        ]);

        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => $validator->errors()];
        }

        try {
            $datos = [
                'nombre' => strtoupper(trim($request['nombre'])),
                'activo' => $request->has('activo') ? 1 : 0,
            ];
            $marcasNuevas = $request->input('marcas', []);

            DB::beginTransaction();

            if (empty($request['idx'])) {
                $datos['created_at'] = now();
                $datos['updated_at'] = now();
                $idCat = DB::table('so_categoria_gr')->insertGetId($datos);
                $mensaje = 'Categoría creada satisfactoriamente';
                $tipo = 'C';
            } else {
                $idCat = $request['idx'];
                $datos['updated_at'] = now();
                DB::table('so_categoria_gr')->where('id', $idCat)->update($datos);
                $mensaje = 'Categoría actualizada satisfactoriamente';
                $tipo = 'U';
            }

            // Sincronizar marcas: borrar todas y reinsertar las nuevas
            DB::table('so_categoria_gr_marca')->where('id_categoria_gr', $idCat)->delete();
            if (!empty($marcasNuevas)) {
                // Quitar estas marcas de cualquier OTRA categoría (una marca solo puede estar en una)
                DB::table('so_categoria_gr_marca')
                    ->whereIn('id_marca', $marcasNuevas)
                    ->where('id_categoria_gr', '<>', $idCat)
                    ->delete();

                $rows = [];
                foreach ($marcasNuevas as $idMarca) {
                    $rows[] = [
                        'id_categoria_gr' => $idCat,
                        'id_marca'        => $idMarca,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ];
                }
                DB::table('so_categoria_gr_marca')->insert($rows);
            }

            DB::commit();
            $this->guardarLog(\Session::get('id'), $mensaje . ' id=' . $idCat . ' marcas=' . json_encode($marcasNuevas), $tipo);
            return ['success' => true, 'mensaje' => $mensaje];
        } catch (Exception $ex) {
            DB::rollBack();
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }

    public function eliminar(Request $request)
    {
        try {
            $enUso = DB::table('so_cuota_tienda')->where('id_categoria_gr', $request['id'])->count();
            if ($enUso > 0) {
                return ['success' => false, 'mensaje' => 'No se puede eliminar: hay ' . $enUso . ' cuota(s) usando esta categoría'];
            }

            DB::table('so_categoria_gr')->where('id', $request['id'])->delete();
            $this->guardarLog(\Session::get('id'), 'Eliminó categoría GR id=' . $request['id'], 'D');
            return ['success' => true, 'mensaje' => 'Categoría eliminada satisfactoriamente'];
        } catch (Exception $ex) {
            return ['success' => false, 'mensaje' => $ex->getMessage()];
        }
    }
}
