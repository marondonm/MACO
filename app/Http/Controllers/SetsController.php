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
use DB;
class SetsController extends Controller
{
    use traitLog;

    public function listarset(Request $request)
    {
		$sets = DB::table('rs_set')
				->select('codset','descripcion','id_marca','marca')
				->join('rs_marcas','id_marca','=','rs_marcas.id')
				->get();
		//dd($sets);
		//return view('listset',compact('sets','marcas'));
		return $sets;
    }

    public function verset()
    {
    	$marcas = DB::table('rs_marcas')
                    ->orderBy('marca')
					->get();
		return view('listset',compact('marcas'));
    }

    public function guardarset(Request $request)
    {
    	try 
		{
			if($request['tipo']=="A")
			{
                $datos=[
                    'Codset'        => strtoupper($request['codset']),
                    'Descripcion'   => strtoupper($request['descrip']),
                    'id_Marca'      => $request['marcax']
                    ];
				DB::table('rs_set')
                ->insert($datos);
                $this->guardarLog(\Session::get('id'),'Creo un SET con los siguientes datos: '.json_encode($datos),'C');
				$response=['success'=>true,'mensaje'=>'Registro guardado satisfactoriamente'];	
			}
			else
			{
                $datos=[                    
                    'Descripcion'   => strtoupper($request['descrip']),
                    'id_Marca'      => $request['marcax'],
                    ];
                $datos_old = DB::table('rs_set')->where('codset',$request['codset'])->get();
				DB::table('rs_set')
            	->where('codset', $request['codset'])
                ->update($datos);
                $this->guardarLog(\Session::get('id'),'Se actualizaron los SET '.json_encode($datos_old[0]).' con los siguientes datos: '.json_encode($datos),'U');
                $response=['success'=>true,'mensaje'=>'Registro actualizado satisfactoriamente'];	
			}
        } 
        catch (Exception $ex) 
        {
        	$response=['success'=>false,'mensaje'=>$ex->getMessage()];			
        }
        
		//return redirect()->route('listarset')->with($msg);
		return $response;
    }

    public function delset(Request $request)
    {
    	try
    	{
            $datos_old = DB::table('rs_set')->where('codset',$request['codset'])->get();
    		DB::table('rs_set')
        		->where('codset', $request['codset'])
            	->delete();
            $this->guardarLog(\Session::get('id'),'Se eliminaron los SET '.json_encode($datos_old[0]),'D');
            $response = ["success" => true, "mensaje" => 'Registro eliminado satisfactoriamente'];
    	} 
        catch (Exception $ex) 
        {
        	$response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        
    	return $response;
    }

}