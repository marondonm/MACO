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
use DB;
class LineaController extends Controller
{
    public function listar(Request $request){
		$lineas = DB::table('so_linea AS l')
                ->selectRaw('l.id,linea,marca')
                ->join('so_marca AS m','m.id','=','l.id_marca')
                ->orderBy('m.marca')
				->get();
		//dd($sets);
		//return view('listset',compact('sets','marcas'));
		return $lineas;
    }

    public function guardar(Request $request)
    {
        //dd($request);
    	try 
		{
            if($request['idx']=="")
            {
                DB::table('so_linea')
                    ->insert([
                        'linea'     => strtoupper($request['linea']),
                        'id_marca'  => $request['marca']
                        ]);

                $response=['success'=>true,'mensaje'=>'Registro guardado satisfactoriamente'];
            }
            else
            {
                DB::table('so_linea')
                    ->where('id', $request['idx'])
                    ->update([
                        'linea'     => strtoupper($request['linea']),
                        'id_marca'  => $request['marca']
                    ]);

                $response=['success'=>true,'mensaje'=>'Registro actualizado satisfactoriamente'];
            }            	
        } 
        catch (Exception $ex) 
        {
        	$response=['success'=>false,'mensaje'=>$ex->getMessage()];			
        }
		return $response;
    }

    public function eliminar(Request $request){
    	try
    	{
    		DB::table('so_linea')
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

    public function linea(Request $request){
        $res = DB::table('so_marca')->get();
        return view('linea',compact('res'));
    }

}