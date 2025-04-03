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
use Illuminate\Support\Facades\File;
use App\Exports\RegSanExports;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\RegSanImport;
use App\Http\Traits\SellOuFunc;
use App\Http\Traits\traitLog;
use DB;
class RegSanController extends Controller
{
	use traitLog;
	use SellOuFunc;

	public function listarreg(Request $request){
		return $this->list_registros($request['op']);
	}

	public function list_registros($op)
	{
		$where="";
		switch ($op) {
			case 1:
				//$where='DATEDIFF(DAY, GETDATE(),FECHAE ) BETWEEN  31 AND 50'; //SQLSERV
				$where='DATEDIFF(fechae,CURDATE()) BETWEEN  31 AND 50';
				break;
			case 2:
				//$where='DATEDIFF(DAY, GETDATE(),FECHAE ) BETWEEN 0 AND 30';
				$where='DATEDIFF(fechae,CURDATE()) BETWEEN 0 AND 30';
				break;
			case 3:
				//$where='DATEDIFF(DAY, GETDATE(),FECHAE ) < 0';
				$where='DATEDIFF(fechae,CURDATE()) < 0';
				break;
			case 4:
				//$where='DATEDIFF(DAY, GETDATE(),FECHAE ) > 50';
				$where='DATEDIFF(fechae,CURDATE()) > 50';
				break;
		}
		if($op<>1 && $op<>2 && $op<>3 && $op<>4 ){
			$registro = DB::table('rs_registros')
					->select('rs_registros.id','codigo', 'rs_marcas.marca', 'reg',  'fecha', 'exp','formula','cpe', 'rs_status.status', 'producto1', 'producto2', 'fechae', 'iln','fabricante1','fabricante2','fabricante3','observacion','contenido','upc','fechavcpe','codset','cod_solomon')
					->join('rs_marcas','rs_marcas.id','=','id_marca')
					->join('rs_status','rs_status.id','=','id_status')
					->orderBy('marca','asc')
					->orderBy('codigo','asc')
					->get();
		}else{
			$registro = DB::table('rs_registros')
					->select('rs_registros.id','codigo', 'rs_marcas.marca', 'reg',  'fecha', 'exp','formula','cpe', 'rs_status.status', 'producto1', 'producto2', 'fechae', 'iln','fabricante1','fabricante2','fabricante3','observacion','contenido','upc','fechavcpe','codset','cod_solomon')
					->join('rs_marcas','rs_marcas.id','=','id_marca')
					->join('rs_status','rs_status.id','=','id_status')
					->whereRaw($where)
					->orderBy('marca','asc')
					->orderBy('codigo','asc')
					->get();
		}
		return $registro;
	}

	public function listar(){			
		$datos_vencidos = $this->vencidos();
		return view('listreg',compact('datos_vencidos'));
	}
	
	public function listarajax(){	
		try {
			$datos_vencidos = $this->vencidos();
			$response=['success'=>true,'datos'=>$datos_vencidos];
		} catch (Exception $e) {
			$response=['success'=>false,'mensaje'=>$e->getMessage()];
		}		
		return $response;
	}

	public function datosreg(Request $request){

		if (!isset($request['id']))
		{
			$registro[0]= (object)[
								"CODIGO"=>'','ID_MARCA'=>'',
								'REG'=>'', 'FECHA'=>'', 
								'EXP'=>'', 'CPE'=>'', 
								'ID_STATUS'=>'','FECHAE'=>'',
								'ILN'=>'','FABRICANTE1'=>'',
								'FABRICANTE2'=>'','FABRICANTE3'=>'', 
								'PRODUCTO1'=>'', 'PRODUCTO2'=>'', 
								'CONTENIDO'=>'', 'COD_SOLOMON'=>'',
								'FECHAVCPE'=>'','OBSERVACION'=>'',
								'ID'=>''
							];
			$docs[0]	= (object)["docx" => '',"pdfx" => ''];
		}
		else
		{
			$registro 	= DB::table('rs_registros')
							->select('ID','CODIGO','ID_MARCA', 'REG', 'FECHA', 'EXP', 'CPE', 'ID_STATUS','FECHAE','ILN','FABRICANTE1','FABRICANTE2','FABRICANTE3', 'PRODUCTO1', 'PRODUCTO2', 'CONTENIDO','OBSERVACION','CODSET','COD_SOLOMON','FECHAVCPE')
							->where('rs_registros.ID',$request['id'])
							->get();
			$doc 		= public_path('inventarios/etiquetas/'.trim($registro[0]->CODIGO).'.docx');
			$pdf 		= public_path('inventarios/'.trim($registro[0]->REG).'.pdf');
			$docx		= (File::exists($doc))?substr(str_replace(public_path(),'',$doc),1):'';
			$pdfx		= (File::exists($pdf))?substr(str_replace(public_path(),'',$pdf),1):'';
			$docs[0]	= (object)["docx" => $docx,"pdfx" => $pdfx];
			//dd($documentos);
		}

		//dd($registro);
		$marcas = DB::table('rs_marcas')
					->get();
		$status = DB::table('rs_status')
					->get();
		$sets = DB::table('rs_set')
					->get();
		return view('addreg',compact('registro','marcas','status','docs','sets'));
	}

	public function exportexcel(Request $request){
		$opcion="";
		if(isset($request['op'])){
			$op=(is_array($request['op']))?json_encode($request['op']):$request['op'];
			$opcion=' con la opcion '.$op;
		}
		$this->guardarLog(\Session::get('id'),'Se ralizo una exportacion de datos a Excel de Registro Sanitario'.$opcion,'R');
		$registros=$this->list_registros($request['op']);
		 /*Si no coloco estas lineas Falla*/
		 ob_end_clean();
		 ob_start();
		 /*Si no coloco estas lineas Falla*/
      	return Excel::download(new RegSanExports($registros), 'registro_sanitario.xlsx');
    }

    public function guardar(Request $request)
    {
    	//dd($request);
    	try 
		{
			$datos=[
                'codigo'        => $request['codigo'],
                'id_marca'		=> $request['marca'],
                'reg'      		=> $request['registro'],
                'fecha'     	=> $request['freg'],
                'exp'       	=> $request['expe'],
                'id_status'     => $request['status'],
                'producto1'     => $request['desc_f'],
                'producto2'     => $request['desc_r'],
                'producto2'     => $request['desc_r'],
                'fechae'  		=> $request['fven'],
                'iln'  			=> $request['iln'],
                'cpe'  			=> $request['cpe'],
                'fabricante1'	=> $request['fab1'],
                'fabricante2'	=> $request['fab2'],
                'fabricante3'	=> $request['fab3'],
                'observacion'	=> $request['observ'],
                'contenido'		=> $request['content'],
                'fechavcpe'		=> $request['fexp'],
                'codset'		=> json_encode($request['codset']),
                'cod_solomon'	=> $request['cod_s']               		
            	];

			if($request['id']=="")
			{

				DB::table('rs_registros')
                ->insert($datos);

                $doc="";
                $pdf="";

                $this->guardarLog(\Session::get('id'),'Creo un Nuevo Reg. Sani. con el codigo: '.json_encode($datos),'C');

                if($request->hasFile('file-doc'))
                {
                	try {
                		$file           = $request->file("file-doc");		            
		            	$nombredocx		= $request['codigo'].".docx";
		            	$file->move(public_path("inventarios/etiquetas/"),$nombredocx);	
		            	$doc="Guardado Correctamente";
                	} catch (Exception $e) {
                		$doc=$e->getMessage();
                	}                	
                }

                if($request->hasFile('file-pdf'))
                {
                	try {
                		$file           = $request->file("file-pdf");		            
		            	$nombrepdf  	= $request['registro'].".pdf";
		            	$file->move(public_path("inventarios/"),$nombrepdf);
		            	$pdf="Guardado Correctamente";
                	} catch (Exception $e) {
                		$pdf=$e->getMessage();
                	}                	
                }

				$response = [
							"success" 	=> true, 
							"mensaje" 	=> 'Registro guardado satisfactoriamente',
							"doc"		=> $doc,
							"pdf"		=> $pdf
							];
			}
			else
			{

				DB::table('rs_registros')
            	->where('id', $request['id'])
                ->update($datos);
				$this->guardarLog(\Session::get('id'),'Actualizo un Registro Sanitario con los siguientes datos: '.json_encode($datos),'U');

				$doc="";
                $pdf="";

                if($request->hasFile('file-doc'))
                {
                	try {
                		$file		= $request->file("file-doc");		            
		            	$nombredocx	= $request['codigo'].".docx";
		            	$file->move(public_path("inventarios/etiquetas/"),$nombredocx);	
		            	$doc 		= "Guardado Correctamente";
                	} catch (Exception $e) {
                		$doc 		= $e->getMessage();
                	}                	
                }

                if($request->hasFile('file-pdf'))
                {
                	try {
                		//Creamos el directorio si no existe
                		$directorio = public_path("inventarios/".$request['codigo']);
						if (!File::exists($directorio)) {
						   $resultado = File::makeDirectory($directorio , 0777, true);
						}
						$old_path	= public_path("inventarios/".$request['regist'].".pdf");
						$new_path	= public_path("inventarios/".$request['codigo']."/".str_replace('-','',$request['feven'])."_".$request['regist'].".pdf");
						//Movemos el archivo
						$move 		= File::move($old_path, $new_path);
						//Subimos el archivo
                		$file       = $request->file("file-pdf");		            
		            	$nombrepdf  = $request['registro'].".pdf";
		            	$file->move(public_path("inventarios/"),$nombrepdf);
		            	$pdf 		= "Guardado Correctamente";
                	} catch (Exception $e) {
                		$pdf 		= $e->getMessage();
                	}                	
                }
				$response = ["success" => true, "mensaje" => 'Registro actualizado satisfactoriamente',"pdf"=>$pdf,"doc"=>$doc];
			}
        } 
        catch (Exception $ex) 
        {
			$response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
		return $response;
    }

    public function borrar(Request $request){
    	try
    	{
    		$datos=DB::table('rs_registros')
        		->where('id', $request['id'])
            	->get();

    		DB::table('rs_registros')
        		->where('id', $request['id'])
            	->delete();

            $this->guardarLog(\Session::get('id'),'Elimino un Registro Sanitario con los siguientes datos: '.json_encode($datos),'D');

           	$response = ["success" => true, "mensaje" => 'Registro eliminado satisfactoriamente'];
    	} 
        catch (Exception $ex) 
        {
        	$response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        
    	return $response;
    }

    public function listfiles(Request $request){
    	$validator = Validator::make($request->all(), [
			'dir' 		=> 'required'
		]);
		
		if ($validator->fails())
		{
			$response = ["success" => false, "mensaje" => $validator->errors()];
		}
		else
		{
	    	$response = ["success" => false, "datos" => NULL];
	    	$dire="inventarios/".$request['dir']."/";    	
	    	if(is_dir($dire)){
	    		$directorio = opendir($dire); //ruta actual
		    	while ($archivo = readdir($directorio)) //obtenemos un archivo y luego otro sucesivamente
				{
				    if (!is_dir($archivo))//verificamos si es o no un directorio
				    {
				    	$nom 	= explode('.',$archivo);
				    	$fil 	= explode('_',$nom[0]);
				    	$fecha 	= substr($fil[0],-2,2)."-".substr($fil[0],-4,2)."-".substr($fil[0],0,4);
				    	$boton 	= "<a target='_blank' title='PDF' class='btn btn-simple btn-success btn-icon table-action pdf' href='".$dire.$archivo."'><i class='fas fa-file-pdf'></i></a>";
				        $datos[]= (object)["fecha"=>$fecha,"archivo"=>$boton,"registro"=>$fil[1]];
				    }
				    
				}
				$response = ["success" => true, "datos" => $datos];	
	    	}		
    	}		
    	return $response;
    }

    public function carga_mass(Request $request){
    	//return $request->file('excel');
        ini_set('memory_limit', '-1');
        $rows = Excel::toCollection(new RegSanImport, $request->file('excel'));
        $con_c=0;
        $error=0;
        foreach ($rows[0] as $row) {
        	if($row[0]!=''){
	        	try {
	                DB::table('rs_registros')
	                    ->upsert([
	                        'codigo'   		=> $row[0],
	                        'id_marca'		=> $this->rs_marcas($row[1]),
	                        'reg'  			=> $row[2],
	                        'fecha'     	=> $this->fecha_excel($row[3]),
	                        'exp'       	=> $row[4],
	                        'formula'   	=> $row[5],
	                        'cpe'     		=> $row[6],
	                        'id_status' 	=> $this->rs_status($row[7]),
	                        'producto1' 	=> $row[8],
	                        'producto2' 	=> $row[9],
	                        'fechae'   		=> $this->fecha_excel($row[10]),
	                        'iln'   		=> $row[11],                        
	                        'fabricante1'	=> $row[12],
	                        'fabricante2'   => $row[13],
	                        'fabricante3'   => $row[14],
	                        'observacion'   => $row[15],
	                        'contenido'    	=> $row[16],
	                        'upc' 			=> $row[17],
	                        'fechavcpe'		=> $this->fecha_excel($row[18]),
	                        'codset'		=> $row[19],
	                        'cod_solomon'	=> $row[20]
	                    ],
	                    [
	                    	'codigo', //deben ser ind unicos en BD
	                    	'id_marca',
	                    	'reg'
	                    ],[
	                    	'id_marca',
	                    	'reg',
	                        'exp',
	                        'formula',
	                        'cpe',
	                        'id_status',
	                        'producto1',
	                        'producto2',
	                        'iln',
	                        'fabricante1',
	                        'fabricante2',
	                        'fabricante3',
	                        'observacion',
	                        'contenido',
	                        'upc',
	                        'codset',
	                        'cod_solomon'
	                    ]);
	                    //dd($x);
	                    $con_c++;
	            } catch (Exception $ex) {
	                $error      = 1;
	                $msg_e[]    = $ex->getMessage();
	            }
            }
        }
        $mensaje['sucess']   = "Datos Procesados Correctamente: ".$con_c;
        $mensaje['error']    = ($error==1)?$msg_e:"";        
        return redirect('cargamass')->with('resultados', $mensaje);
    }

    function vencidos(){
    	$x_vencer1 = DB::table('rs_registros')
					//->whereRaw('DATEDIFF(DAY, GETDATE(),fechae ) BETWEEN  0 AND 30') //SqlSrv
					->whereRaw('DATEDIFF(fechae,CURDATE()) BETWEEN  0 AND 30')
					->count();

		$x_vencer2 = DB::table('rs_registros')
					//->whereRaw('DATEDIFF(DAY, GETDATE(),fechae ) BETWEEN  31 AND 50')
					->whereRaw('DATEDIFF(fechae,CURDATE()) BETWEEN  31 AND 50')
					->count();

		$vencidos = DB::table('rs_registros')
					//->whereRaw('DATEDIFF(DAY, GETDATE(),fechae ) < 0')
					->whereRaw('DATEDIFF(fechae,CURDATE()) < 0')
					->count();

		$normales = DB::table('rs_registros')
					//->whereRaw('DATEDIFF(DAY, GETDATE(),fechae ) > 50')
					->whereRaw('DATEDIFF(fechae,CURDATE()) > 50')
					->count();
		$datos=['vencer1'=>$x_vencer1,'vencer2'=>$x_vencer2,'vencidos'=>$vencidos,'normales'=>$normales];
		return $datos; 
    }

    function fecha_excel($fecha){
    	//dd($fecha);
    	if(trim($fecha)!="")
    	{
    		$fechax=\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($fecha);
    		return $fechax->format('Y-m-d');	
    	}else{
    		return $fecha;
    	}	
    	
    }
}