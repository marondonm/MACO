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
class TiendaController extends Controller
{
    
    public function tiendas(){
        $regiones   = DB::table('so_regiones')->get();
        $cadenas    = DB::table('so_cadena')->get();
        return view('tiendas',compact('regiones','cadenas'));
    }

    public function listar(Request $request){
		$tiendas = DB::table('so_tiendas')
                ->select('so_tiendas.id','codigo','tienda','region','cadena')
                ->join('so_regiones','so_regiones.id','=','id_region')
                ->join('so_cadena','so_cadena.id','=','id_cadena')
                ->orderBy('cadena')
                ->orderBy('tienda')
				->get();
		return $tiendas;
    }

    public function guardar(Request $request)
    {
    	try 
		{
            if($request['idx']=="")
            {
                DB::table('so_tiendas')
                    ->insert([
                        'codigo'    => $request['codigox'],
                        'tienda'    => strtoupper($request['tiendax']),
                        'id_cadena' => $request['cadena'],
                        'id_region' => $request['region']
                        ]);

                $response=['success'=>true,'mensaje'=>'Registro guardado satisfactoriamente'];
            }
            else
            {
                $old_dat = DB::table('so_tiendas')->where('id', $request['idx'])->get();

                DB::table('so_tiendas')
                    ->where('id', $request['idx'])
                    ->update([
                        'codigo'    => $request['codigox'],
                        'tienda'    => strtoupper($request['tiendax']),
                        'id_cadena' => $request['cadena'],
                        'id_region' => $request['region']
                    ]);

                DB::table('so_sellout')
                    ->where('cod_tienda', $old_dat[0]->codigo)
                    ->update([ 
                        'cod_tienda' => $request['codigox'] 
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
    		DB::table('so_tiendas')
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
        $res = DB::table('so_tiendas')
                ->where('codigo',$request['codigo'])
                ->count();
        return $res;
    }

}