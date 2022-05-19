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
class CoordRegController extends Controller
{
    public function listar(Request $request){
		$consul = DB::table('so_coordreg')
				->selectRaw('so_coordreg.id,apellidos,nombres,so_regiones.region')
				->leftjoin('so_regiones','so_coordreg.region','=','so_regiones.id')
				->get();
		//dd($sets);
		//return view('listset',compact('sets','marcas'));
		return $consul;
    }

    public function ver(){
    	$region = DB::table('so_regiones')
					->orderBy('region')
                    ->get();
		return view('coordregional',compact('region'));
    }

    public function guardar(Request $request)
    {
    	try 
		{
            if($request['idx']=="")
            {
                DB::table('so_consultores')
                    ->insert([
                        'codigo'    => $request['codigox'],
                        'ci'        => $request['cix'],
                        'nombres'   => strtoupper($request['nombresx']),
                        'apellidos' => strtoupper($request['apellidosx']),
                        'id_cr'     => $request['coord_r']
                        ]);

                $response=['success'=>true,'mensaje'=>'Registro guardado satisfactoriamente'];
            }
            else
            {
                DB::table('so_consultores')
                    ->where('id', $request['idx'])
                    ->update([
                        'codigo'    => $request['codigox'],
                        'ci'        => $request['cix'],
                        'nombres'   => strtoupper($request['nombresx']),
                        'apellidos' => strtoupper($request['apellidosx']),
                        'id_cr'     => $request['coord_r']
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
    		DB::table('so_consultores')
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

    public function buscar(Request $request){
        $res = DB::table('so_consultores')
                ->where('codigo',$request['codigo'])
                ->count();
        return $res;
    }

}