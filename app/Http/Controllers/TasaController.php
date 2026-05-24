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
use Carbon\Carbon;
use App\Http\Traits\traitLog;
use App\Http\Traits\SellOuFunc;
use DB;
class TasaController extends Controller
{
    use traitLog;
    use SellOuFunc;

    public function listar(Request $request)
    {
		$tasas = DB::table('so_tasa')
                ->selectRaw("id,FORMAT(tasa, 2, 'de_DE') as tasa,DATE_FORMAT(fecha,'%Y-%m') as anio")
                ->orderBy('fecha')
				->get();
		return $tasas;
    }

    public function guardar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tasax'  => 'required|numeric|min:0',
            'fecha2' => 'required|date',
        ]);
        if ($validator->fails()) {
            return ['success' => false, 'mensaje' => 'Tasa y Fecha son obligatorios'];
        }

    	try
		{
            if($request['idx']=="")
            {
                $datos = [
                    'tasa'  => $request['tasax'],
                    'fecha' => $request['fecha2'],
                ];
                DB::table('so_tasa')->insert($datos);

                $mensaje = 'Valor de la Tasa($) guardado satisfactoriamente';
                $this->guardarLog(\Session::get('id'),'Creó tasa: '.json_encode($datos),'C');
            }
            else
            {
                DB::table('so_tasa')
                    ->where('id', $request['idx'])
                    ->update([
                        'tasa'  => $request['tasax'],
                        'fecha' => $request['fecha2'],
                    ]);

                $mensaje ='Valor de la Tasa($) actualizado satisfactoriamente';
                $this->guardarLog(\Session::get('id'),'Actualizó tasa id='.$request['idx'].': '.json_encode(['tasa'=>$request['tasax'],'fecha'=>$request['fecha2']]),'U');
            }
            $response=['success'=>true,'mensaje'=>$mensaje];
        }
        catch (\Exception $ex)
        {
        	$response=['success'=>false,'mensaje'=>$ex->getMessage()];
        }
		return $response;
    }

    public function eliminar(Request $request)
    {
    	try
    	{
    		DB::table('so_tasa')
        		->where('id', $request['id'])
            	->delete();
           $response = ["success" => true, "mensaje" => 'Registro eliminado satisfactoriamente'];
    	}
        catch (Exception $ex)
        {
        	$response = ["success" => false, "mensaje" => $ex->getMessage()];
        }

    	return $response;
    }

    public function buscar(Request $request)
    {
        $res = DB::table('so_tiendas')
                ->where('codigo',$request['codigo'])
                ->count();
        return $res;
    }

}
