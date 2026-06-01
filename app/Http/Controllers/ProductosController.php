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
class ProductosController extends Controller
{
	use traitLog;

	public function listar(Request $request)
	{
		$prod = DB::table('so_products')
				->select('so_products.id','cod_solomon','cod_mgta','ref_prov','cod_barra','cod_barra2','cod_barra3','cod_barra4','cod_barra5','marca','linea','producto','pvs','pvm','ml','so_products.id_segmento','so_segmento.nombre as segmento')
				->join('so_linea','so_products.id_linea','=','so_linea.id')
				->join('so_marca','so_linea.id_marca','=','so_marca.id')
				->leftJoin('so_segmento','so_products.id_segmento','=','so_segmento.id')
				->orderby('marca')
				->orderby('linea')
				->orderby('producto')
				->get();
		return $prod;
	}

	public function segmentos(Request $request)
	{
		$seg = DB::table('so_segmento')
				->select('id','nombre')
				->where('id_marca', $request['id_m'])
				->where('activo', 1)
				->orderby('nombre')
				->get();
		return $seg;
	}

	public function productos(Request $request)
	{
		$marca 	= DB::table('so_marca')->orderby('marca')->get();
		return view('productos',compact('marca'));
	}

	public function linea(Request $request)
	{

		$linea 	= DB::table('so_linea')
				->select('id','linea')
				->where('id_marca',$request['id_m'])
				->orderby('linea')
				->get();			
		return $linea;
	}

	public function eliminar(Request $request)
	{
		try
    	{
    		$datos=DB::table('so_products')
        		->where('id', $request['id'])
            	->get();

    		DB::table('so_products')
        		->where('id', $request['id'])
            	->delete();

            $this->guardarLog(\Session::get('id'),'Elimino un Producto con los siguientes datos: '.json_encode($datos),'D');

           	$response = ["success" => true, "mensaje" => 'Producto eliminado satisfactoriamente'];
    	} 
        catch (Exception $ex) 
        {
        	$response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        
    	return $response;
	}

	public function guardar(Request $request)
	{
		$datos=[
                'cod_solomon'   => $request['cod_sol'],
                'cod_mgta'  	=> $request['cod_mgt'],
                'ref_prov'  	=> $request['ref_pro'],
                'cod_barra'		=> $request['cod_bar'],
                'cod_barra2'	=> $request['cod_bar2'] ?: null,
                'cod_barra3'	=> $request['cod_bar3'] ?: null,
                'cod_barra4'	=> $request['cod_bar4'] ?: null,
                'cod_barra5'	=> $request['cod_bar5'] ?: null,
                'id_linea'		=> $request['linea'],
                'id_segmento'	=> $request['segmento'] ?: null,
                'producto'		=> strtoupper($request['product']),
                'pvs'			=> $request['pvs'],
                'pvm'			=> $request['pvm'],
                'ml'			=> $request['ml'],
                ];
		
		try {
			if($request['idx']==""){
	        	DB::table('so_products')
	        		->insert($datos);
	        	$mensaje="Datos Almacenados";
	        	$this->guardarLog(\Session::get('id'),'Creo un Nuevo Producto con con los siguientes datos: '.json_encode($datos),'C');

	        }else{
	        	$id=(int)$request['idx'];
	        	DB::table('so_products')
	        		->where('id',$id)
	        		->update($datos);
	        	$mensaje="Datos Actualizados";
	        	$this->guardarLog(\Session::get('id'),'Actualizo un Registro Sanitario con los siguientes datos: '.json_encode($datos),'U');
	        }	
			$response = ["success" => true, "mensaje" => $mensaje];		
		} catch (Exception $e) {
			$response = ["success" => false, "mensaje" => $ex->getMessage()];
		}
			
		return $response;		    
	}

	public function precios(Request $request)
	{
		try {

			$res = $this->valida_ip("10.147.19.157"); //IP morris-sl 
			//$res = $this->valida_ip("10.147.19.15"); //IP morris-sl 
			
			if($res['success']===false)
			{
				$response = ["success" => false, "mensaje" => $res['mensaje']."<br> <b>por favor realice la carga de datos manual</b>"];
				return $response;
			}	

			$inventa=[];			
		
			/* Seleccionamos Precios MGTA */
			$linea1 = DB::connection('margarita')
				->table('MargaritaApp20.dbo.inventory')
				->select(DB::raw('LTRIM(RTRIM(invtid)) AS CODPROD,LTRIM(RTRIM(stktaxbasisprc)) AS PRICE,LTRIM(RTRIM(moveclass)) AS CODMARK,2 as CODCOMP'))
				->where('stktaxbasisprc','>',0);				

			$lineam = DB::connection('margarita')
				->table('inventory')				
				->select(DB::raw('LTRIM(RTRIM(invtid)) AS CODPROD,LTRIM(RTRIM(stktaxbasisprc)) AS PRICE,LTRIM(RTRIM(moveclass)) AS CODMARK,1 as CODCOMP'))
				->where('stktaxbasisprc','>',0)
				->union($linea1)				
				->get();

			$res = $this->actualiza_price($lineam);
			$response = ["success" => $res['success'], "mensaje" => $res['mensaje']];
		} catch (Exception $e) {
			$response = ["success" => false, "mensaje" => $ex->getMessage()];
		}
			
		return $response;
	}

	public function act_productos(Request $request)
	{
		try 
		{

			$res = $this->valida_ip("10.147.19.157"); //IP morris-sl 
			//$res = $this->valida_ip("10.147.19.15"); //IP morris-sl 
			
			if($res['success']===false)
			{
				$response = ["success" => false, "mensaje" => $res['mensaje']."<br> <b>por favor realice la carga de datos manual</b>"];
				return $response;
			}	

			$inventa=[];			
		
			/* Seleccionamos Precios MGTA */
			$linea1	= DB::connection('margarita')
				->table('MargaritaApp20.dbo.inventory as inv')				
				->select(DB::raw('ltrim(rtrim(inv.invtid)) as codprod,inv.upccode as codbar,rp.alternateid as refpro,cast(pl.prodlineid as int) as id_linea,inv.descr,cast(inv.stktaxbasisprc as float) as price,1 as codcomp'))
				->join('MargaritaApp20.dbo.vr_ReferenciasProvee as RP','rp.InvtID','=','inv.InvtID')
				->join('MargaritaApp20.dbo.InventoryADG AS INVD','inv.InvtID','=','invd.InvtID')
				->join('MargaritaApp20.dbo.ProductLine AS PL','invd.ProdLineID','=','pl.ProdLineID')
				->where('inv.stktaxbasisprc','>',0);			

			$lineam = DB::connection('margarita')				
				->table('inventory as inv')				
				->select(DB::raw('ltrim(rtrim(inv.invtid)) as codprod,inv.upccode as codbar,rp.alternateid as refpro,cast(pl.prodlineid as int) as id_linea,inv.descr,cast(inv.stktaxbasisprc as float) as price,2 as codcomp'))
				->join('vr_ReferenciasProvee as RP','rp.InvtID','=','inv.InvtID')
				->join('InventoryADG AS INVD','inv.InvtID','=','invd.InvtID')
				->join('ProductLine AS PL','invd.ProdLineID','=','pl.ProdLineID')
				->where('inv.stktaxbasisprc','>',0)
				->union($linea1)				
				->get();

			$res = $this->actualiza_products($lineam);
			$response = ["success" => $res['success'], "mensaje" => $res['mensaje']];
		} catch (Exception $e) {
			$response = ["success" => false, "mensaje" => $ex->getMessage()];
		}
			
		return $response;
	}

	public function act_precios(Request $request)
	{
		
		if(!$request->file('csv')){
			$response = ["success" => false, "mensaje" => "El Archivo CSV es necesario"];
		}

		try{
			$lineam = [];
			$rows = Excel::toCollection(new InventarioImport, $request->file('csv'));
			
			foreach ( $rows[0] as $inventa) {
			 $lineam[]=(object)[
			 	"CODPROD"	=> $inventa[0],
			 	"PRICE"		=> $inventa[1],
			 	"CODMARK"	=> $inventa[2],
			 	"CODCOMP"	=> $inventa[3]
			 ];
			}	        

	    	$res = $this->actualiza_price($lineam);
			$response = ["success" => $res['success'], "mensaje" => $res['mensaje']];

		} catch (Exception $e) {
			$response = ["success" => false, "mensaje" => $ex->getMessage()];
		}
		
        return $response;
	}


	function actualiza_price($lineam)
	{
		try{
			/* Seleccionamos Precios CCS */
			$lineac	= DB::connection('sqlsrv')
				->table('inventory')				
				->select(DB::raw('LTRIM(RTRIM(invtid)) AS CODPROD,LTRIM(RTRIM(stktaxbasisprc)) AS PRICE,LTRIM(RTRIM(moveclass)) AS CODMARK,3 as CODCOMP'))
				->where('stktaxbasisprc','>',0)
				->get();
			
			foreach($lineam as $lin)
			{
				$inventa[]=['codprod' => $lin->CODPROD,'price' => $lin->PRICE,'codmark' => $lin->CODMARK,'codcompany' => $lin->CODCOMP];
			}

			foreach($lineac as $lin)
			{
				$inventa[]=['codprod' => $lin->CODPROD,'price' => $lin->PRICE,'codmark' => $lin->CODMARK,'codcompany' => $lin->CODCOMP];
			}

			DB::table('so_inventory')->truncate();

			DB::table('so_inventory')->insert($inventa);

    		DB::select('CALL sp_actualiza_precio');

			$response = ["success" => true, "mensaje" => "Datos Actualizados"];
			$this->guardarLog(\Session::get('id'),'Actualizaron los precios de los productos','U');
			
		} catch (Exception $e) {
			$response = ["success" => false, "mensaje" => $ex->getMessage()];
		}
			
		return $response;
	}

	function actualiza_products($lineam)
	{
		ini_set('max_execution_time', -1); //4 minutes
		try{
			/* Seleccionamos Precios CCS */
			/*$lineac	= DB::connection('sqlsrv')
				->table('inventory as inv')				
				->select(DB::raw('ltrim(rtrim(inv.invtid)) as codprod,inv.upccode as codbar,rp.alternateid as refpro,cast(pl.prodlineid as int) as id_linea,inv.descr,cast(inv.stktaxbasisprc as float) as price,3 as codcomp'))
				->join('vr_ReferenciasProvee as RP','rp.InvtID','=','inv.InvtID')
				->join('InventoryADG AS INVD','inv.InvtID','=','invd.InvtID')
				->join('ProductLine AS PL','invd.ProdLineID','=','pl.ProdLineID')
				->where('inv.stktaxbasisprc','>',0)
				->get();
			
			foreach($lineam as $lin)
			{
				$productos[]=[
					'codprod' 		=> $lin->codprod,
					'codbar' 		=> $lin->codbar,
					'refprov' 		=> $lin->refpro,
					'id_linea' 		=> $lin->id_linea,
					'descr' 		=> $lin->descr,
					'price' 		=> $lin->price,
					'codcomp' 	=> $lin->codcomp
				];
			}

			foreach($lineac as $lin)
			{
				$productos[]=[
					'codprod' 		=> $lin->codprod,
					'codbar' 		=> $lin->codbar,
					'refprov' 		=> $lin->refpro,
					'id_linea' 		=> $lin->id_linea,
					'descr' 		=> $lin->descr,
					'price' 		=> $lin->price,
					'codcomp' 	=> $lin->codcomp
				];
			}

			
			DB::table('so_temp_prod')->truncate();
			DB::table('so_temp_prod')->insert($productos);*/

			$new_products = DB::table('so_temp_prod')
							->selectRaw('count(codprod) as conteo, codprod,codbar,refprov,id_linea,descr,price,codcomp')
							->groupBy('codprod','codbar','refprov','id_linea','descr','price','codcomp')
							->orderBy('conteo')
							->orderBy('codcomp')
							->get();

    		foreach ($new_products as $products) 
    		{    			
    			if($products->conteo == 1)
    			{
    				if($products->codcomp == 3)
    				{
    					$busqueda = [
    						'cod_solomon' 	=> $products->codprod,
    						'ref_prov' 		=> $products->refprov,
    						'cod_barra'		=> $products->codbar,
    						
    					];
    					$actualiza = [
    						'id_linea'		=> $products->id_linea,
    						'producto'		=> $products->descr,
    						'pvs'			=> $products->price,
    					];
    				}
    				else
    				{
    					$busqueda = [
    						'cod_mgta' 		=> $products->codprod,
    						'ref_prov' 		=> $products->refprov,
    						'cod_barra'		=> $products->codbar,    						
    					];
    					$actualiza = [
    						'id_linea'		=> $products->id_linea,
    						'producto'		=> $products->descr,
    						'pvm'			=> $products->price,
    					];	
    				}
    			}
    			else
    			{
    				$busqueda = [
						'cod_solomon' 	=> $products->codprod,
						'cod_mgta' 		=> $products->codprod,
						'ref_prov' 		=> $products->refprov,
						'cod_barra'		=> $products->codbar,
					];
					$actualiza = [
						'id_linea'		=> $products->id_linea,
						'producto'		=> $products->descr,
						'pvs'			=> $products->price,
					];
    			}

    			DB::table('so_products')->updateOrInsert($busqueda,$actualiza);
    		}

			$response = ["success" => true, "mensaje" => "Datos Actualizados"];
			$this->guardarLog(\Session::get('id'),'Actualizaron los precios de los productos','U');
			
		} catch (Exception $e) {
			$response = ["success" => false, "mensaje" => $ex->getMessage()];
		}
			
		return $response;
	}

	function valida_ip($ip)
	{
		$response;
		if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
		    $ch = curl_init();
		    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		    curl_setopt($ch, CURLOPT_URL, $ip);
		    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
		    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

		    // Petición HEAD
		    curl_setopt($ch, CURLOPT_HEADER, true);
		    curl_setopt($ch, CURLOPT_NOBODY, true);

		    $content = curl_exec($ch);

		    if (!curl_errno($ch)) {
		        $info = curl_getinfo($ch);
		        $response=["success" => true, "mensaje" =>"Se recibió respuesta " . $info['http_code'] . ' en ' . $info['total_time'] . " segundos"];
		    } else {
		        $response = ["success" => false, "mensaje" =>"Error en petición: " . curl_error($ch)];
		    }

		    curl_close($ch);

		} else {
		    $response = ["success" => false, "mensaje" =>"Dirección IP no válida: " . $ip];
		}

		return $response;
	}
}