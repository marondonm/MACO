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
class MarcasController extends Controller
{
    use traitLog;

    public function listar(Request $request){
		$marcas = DB::table('rs_marcas')
				->get();
		//dd($sets);
		//return view('listset',compact('sets','marcas'));
		return $marcas;
    }

    public function solistar(Request $request){  //sellout
        $marcas = DB::table('so_marca as ma')
                ->select('ma.id','ma.marca','co.compania')
                ->leftJoin('so_compania as co','ma.compania_id','=','co.id')
                ->get();
        //dd($sets);
        //return view('listset',compact('sets','marcas'));
        return $marcas;
    }

    public function guardar(Request $request){
    	try
		{
            $id     = $request['id'];
            $marca  = strtoupper($request['marca']);
			if($id=="")
			{
				DB::table('rs_marcas')
                ->insert([
                    'marca'	=> $marca
                	]);
                $this->guardarLog(\Session::get('id'),'Creo la marca '.$marca,'C');
				$response=['success'=>true,'mensaje'=>'Registro guardado satisfactoriamente'];
			}
			else
			{
                $marca_old = DB::table('rs_marcas')-> where('id',$id)->get();
				DB::table('rs_marcas')
            	->where('id', $id)
                ->update([
                    'marca' => $marca
                	]);
                $this->guardarLog(\Session::get('id'),'Se actualizaron los datos '.json_encode($marca_old[0]).' con la marca '.$marca,'U');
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

    public function soguardar(Request $request){
        try
        {
            $id     = $request['idx'];

            $datos =[
                'marca'         => strtoupper($request['marcax']),
                'compania_id'   => $request['compania'],
            ];
            if($id=="")
            {
                DB::table('so_marca')
                ->insert($datos);
                $this->guardarLog(\Session::get('id'),'Creo la marca '.json_encode($datos),'C');
                $response=['success'=>true,'mensaje'=>'Registro guardado satisfactoriamente'];
            }
            else
            {
                $marca_old = DB::table('so_marca')-> where('id',$id)->get();
                DB::table('so_marca')
                ->where('id', $id)
                ->update($datos);
                $this->guardarLog(\Session::get('id'),'Se actualizaron los datos '.json_encode($marca_old[0]).' con la marca '.json_encode($datos),'U');
                $response=['success'=>true,'mensaje'=>'Registro actualizado satisfactoriamente'];
            }
        }
        catch (\Exception $ex)
        {
            $response=['success'=>false,'mensaje'=>$ex->getMessage()];
        }

        //return redirect()->route('listarset')->with($msg);
        return $response;
    }

    public function eliminar(Request $request){
    	try
    	{
            $marca_old = DB::table('rs_marcas')-> where('id', $request['id'])->get();
    		DB::table('rs_marcas')
        		->where('id', $request['id'])
            	->delete();
            $this->guardarLog(\Session::get('id'),'Se eliminaron los datos '.json_encode($marca_old[0]),'D');
            $response = ["success" => true, "mensaje" => 'Registro eliminado satisfactoriamente'];
    	}
        catch (Exception $ex)
        {
        	$response = ["success" => false, "mensaje" => $ex->getMessage()];
        }

    	return $response;
    }

    public function soeliminar(Request $request){
        try
        {
            $marca_old = DB::table('so_marca')-> where('id', $request['id'])->get();
            DB::table('so_marca')
                ->where('id', $request['id'])
                ->delete();
            $this->guardarLog(\Session::get('id'),'Se eliminaron los datos '.json_encode($marca_old[0]),'D');
            $response = ["success" => true, "mensaje" => 'Registro eliminado satisfactoriamente'];
        }
        catch (Exception $ex)
        {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
        }

        return $response;
    }

    public function somarca(Request $request)
    {
        $companias = DB::table('so_compania')->get();
        return view('marcas',compact('companias'));
    }

}
