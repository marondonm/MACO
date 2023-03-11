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
class ConsultorController extends Controller
{
    public function listar(Request $request)
    {
		$consul = DB::table('so_consultores')
				->selectRaw('so_consultores.id,codigo,FORMAT(ci, 0, "de_DE") as ci,so_consultores.nombres,so_consultores.apellidos,CONCAT(so_coordreg.nombres," ",so_coordreg.apellidos) as nombre_cr,so_compania.compania ')
				->leftjoin('so_coordreg','id_cr','=','so_coordreg.id')
				->leftjoin('so_compania','compania_id','=','so_compania.id')
                ->orderBy('so_consultores.apellidos')
				->get();
		//dd($sets);
		//return view('listset',compact('sets','marcas'));
		return $consul;
    }

    public function ver()
    {
    	$coord = DB::table('so_coordreg')
                    ->selectRaw('id,CONCAT(so_coordreg.nombres," ",so_coordreg.apellidos) as nombre_cr')
					->orderBy('nombre_cr')
                    ->get();
        $companias =  DB::table('so_compania')->get();
		return view('consultores',compact('coord','companias'));
    }

    public function guardar(Request $request)
    {
    	try
		{
            $data = [
                'codigo'        => $request['codigox'],
                'ci'            => $request['cix'],
                'nombres'       => strtoupper($request['nombresx']),
                'apellidos'     => strtoupper($request['apellidosx']),
                'id_cr'         => $request['coord_r'],
                'compania_id'   => $request['compania'],
            ];
            if($request['idx']=="")
            {
                DB::table('so_consultores')
                    ->insert($data);

                $response=['success'=>true,'mensaje'=>'Registro guardado satisfactoriamente'];
            }
            else
            {
                $cod_vend = DB::table('so_consultores')->select('codigo')->where('id', $request['idx'])->get();
                $cod_vend = $cod_vend[0]->codigo;
                DB::table('so_consultores')
                    ->where('id', $request['idx'])
                    ->update($data);
                if($request['codigox'] != $cod_vend)
                {
                    DB::table('so_sellout')
                    ->where('cod_consultor', $cod_vend)
                    ->update([
                        'cod_consultor' => $request['codigox']
                    ]);
                }
                $response=['success'=>true,'mensaje'=>'Registro actualizado satisfactoriamente'];
            }            	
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
    		DB::table('so_consultores')
        		->where('id', $request['id'])
            	->delete();
           $response = ["success" => true, "mensaje" => 'Registro eliminado satisfactoriamente'];
    	} 
        catch (\Exception $ex) 
        {
        	$response = ["success" => false, "mensaje" => $ex->getMessage()];
        }

    	return $response;
    }

    public function buscar(Request $request)
    {
        $res = DB::table('so_consultores')
                ->where('codigo',$request['codigo'])
                ->count();
        return $res;
    }

}
