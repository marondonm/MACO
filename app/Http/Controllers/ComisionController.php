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
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\InventarioImport;
use DB;
class ComisionController extends Controller
{
	use traitLog;


	public function index($value='')
	{
		$anios = DB::table('so_sellout')
                ->selectRaw('DISTINCT YEAR(fecha) as anio')
                ->orderBy('anio','DESC')
                ->get();

		return view('comisiones',compact('anios'));
	}

	public function listar(Request $request)
	{
		$prod = DB::table('so_products')
				->selectRaw('so_comisiones.id,cod_solomon,cod_mgta,producto,ml,IF(tipo_t ="P",CONCAT(comisiontf, " %"),comisiontf) as comisiontf,IF(tipo_m ="P",CONCAT(comisiontf," %"),comisiontf) as comisionmg')
				->join('so_comisiones','id_producto','=','so_products.id')
				->orderby('id_linea')
				->orderby('producto')
				->get();
		return $prod;
	}


	public function guardar(Request $request)
	{
		$datos=[
                'comisionmg'    => $request['commg'],
                'comisiontf'	=> $request['comtf'],
                'fecha'			=> date('Y-m-d'),
                'tipo_t'		=> $request['com_tf'],
                'tipo_m'		=> $request['com_mgt'],
                ];

		try {

            DB::table('so_comisiones')
                ->where('id',$request['idx'])
                ->update($datos);
            $mensaje="Datos Actualizados";
            //$this->guardarLog(\Session::get('id'),'Actualizo un Registro Sanitario con los siguientes datos: '.json_encode($datos),'U');

			$response = ["success" => true, "mensaje" => $mensaje];
		} catch (\Exception $e) {
			$response = ["success" => false, "mensaje" => $e->getMessage()];
		}

		return $response;

	}

	public function calculo_comision(Request $request)
	{
		try {
			$validator = Validator::make($request->all(), [
            	'mes'  => 'required|numeric',
            	'anio' => 'required|numeric'
        	]);
			if ($validator->fails())
	        {
	            $response = ["success" => false, "message" => $validator->errors()];
	        }
	        else
	        {

	        	$total = DB::table('so_sellout')->whereMonth('fecha', '=',$request->mes)->whereYear('fecha','=',$request->anio)->count();
	        	if($total > 0)
	        	{
	        		DB::select('call calculo_comision(?,?)',[$request->mes,$request->anio]);
					$response = ["success" => true, "mensaje" => 'Comisiones calculadas con exito'];
	        	}
	        	else
	        	{
	        		$response = ["success" => false, "mensaje" => 'No hay datos en esta fecha indicada'];
	        	}

			}
		} catch (\Exception $e) {
			$response = ["success" => false, "mensaje" => $e->getMessage()];
		}

		return $response;
	}

	public function update_prod_com(Request $request)
	{
		try {
			DB::select('call actualiza_comision');
			$response = ["success" => true, "mensaje" => 'Productos y Comisiones agregadas con exito'];
		} catch (\Exception $e) {
			$response = ["success" => false, "mensaje" => $e->getMessage()];
		}
		return $response;
	}

}
