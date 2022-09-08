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
    	try 
		{            
            if($request['idx']=="")
            {
                $fech2  = Carbon::now()->subMonth(1)->format("m Y");                
                $mes2   = explode(' ',$fech2);
                $fech2  = $this->fecha($mes2,1);
                
                $datos = [
                        'tasa'    => $request['tasax'],
                        'fecha'   => $fech2
                    ];
                DB::table('so_tasa')->insert($datos);
                
                $mensaje = 'Valor de la Tasa($) guardado satisfactoriamente';
                //$this->guardarLog(\Session::get('id'),'Creo una Nueva Tasa($) con con los siguientes datos: '.json_encode($datos),'C');
            }
            else
            {
                DB::table('so_tasa')
                    ->where('id', $request['idx'])
                    ->update([
                        'tasa'    => $request['tasax']
                    ]);

                $mensaje ='Valor de la Tasa($) actualizado satisfactoriamente';
                //$this->guardarLog(\Session::get('id'),'Actualizo un Registro Sanitario con los siguientes datos: '.json_encode(['tasa'=>$request['tasax']]),'U');
            }         
            $response=['success'=>true,'mensaje'=>$mensaje];   	
        } 
        catch (Exception $ex) 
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