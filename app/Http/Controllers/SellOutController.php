<?php
/*
 * Creado por Yorian Lara
 * Sistema de Control Registros Sanitarios y SellOut
 * R&S 2021
 */
namespace App\Http\Controllers;
use App\Exports\InventarioExports;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ComPtoConsExports;
use App\Exports\VtasxMarcaExports;
use App\Exports\VtasTiendaMarcaExports;
use App\Exports\SelloutExports;
use App\Imports\ExcelImport;
use App\Http\Traits\SellOuFunc;
use Carbon\Carbon;
use Validator;
use DB;
use Exception;

class SellOutController extends Controller
{
    use SellOuFunc;

    public function leer(Request $request)
    {

        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '300');

        $respuesta = [];
        foreach($request->file('excel') as $file)
        {
            $nombre             = $file->getClientOriginalName();
            $rows               = Excel::toCollection(new ExcelImport, $file);
            $result             = $this->procesar_data($rows[0]);
            $result['archivo']  = "Archivo: ".$nombre;
            $respuesta[]        = $result;
        }

        //$rows = Excel::toCollection(new ExcelImport, $request->file('excel'));
        return redirect('sellout')->with('resultados',$respuesta);
    }

    function procesar_data($data)
    {
        $cont=0;
        $error=0;
        $msg_s="";
        $con_c=0;
        $cod_tienda="";
        $nom_tienda="";
        $cod_consultor="";
        $nom_consultor="";
        $mes_anio="";
        foreach ($data as $row)
        {
            if($cont==0)
            {
                $cod_tienda = $row[0];
                $nom_tienda = (isset($row[1]))?$row[1]:'';
                $mes_anio   = explode(" ",$row[4]);
            }
            if($cont==3)
            {
                $cod_consultor  = $row[0];
                $nom_consultor  = (isset($row[1]))?$row[1]:'';
            }
            if($cont>8 && trim($row[9])!="" && is_numeric($row[9]) && is_numeric($row[7]))
            {
                if(intval($row[9]) > 0)
                {
                    try
                    {
                        $id_p=$this->id_prod([
                            'cod_solomon'   => (is_null($row[0]))?'':str_replace('-','',$row[0]),
                            'ref_prov'      => (is_null($row[1]))?'':str_replace('/','',str_replace('-','',$row[1])),
                            'cod_mgta'      => (is_null($row[2]))?'':str_replace('-','',$row[2]),
                            'cod_barra'     => $row[3],
                            'marca'         => $row[4],
                            'linea'         => $row[5],
                            'producto'      => $row[6],
                            'precio'        => $row[7],
                            'ml'            => $row[8]
                        ]);

                        //if($id_p == 1296 || $id_p == 1284) dd($cod_consultor);
                        $id_con_reg = DB::table('so_consultores')->select('id_cr')->where('codigo',$cod_consultor)->first();

                        $data_busca  =  [
                                            'id_producto'   => $id_p,
                                            'cod_tienda'    => $cod_tienda,
                                            'cod_consultor' => $cod_consultor,
                                            'fecha'         => $this->fecha($mes_anio)
                                        ];
                        $data_insert = [
                                'pvs'           => $row[7],
                                'und_vendidas'  => $row[9],
                                'bs_vendidos'   => $row[10],
                                'valor_und'     => $row[11],
                                'total_pagar'   => $row[12],
                                'monto_bs'      => (isset($row[13]))?$row[13]:0,
                                's_vendidos'    => floatval($row[9]) * floatval($row[7]), //$row[14],
                                'inventario'    => (isset($row[16]))?$row[16]:0,
                                'id_coor_reg'   => $id_con_reg->id_cr
                            ];

                        DB::table('so_sellout')->updateOrInsert($data_busca,$data_insert);

                        $con_c += intval($row[9]);
                    }
                    catch (Exception $e)
                    {
                        $linea      = json_encode($row);
                        $error      = 1;
                        $msg_e[]    = $e->getMessage()." ".$linea;
                    }
                }
            }
            $cont++;
        }
        $mensaje['sucess']   = "Unidades Vendidas: ".$con_c." - Consultor(a): ".$cod_consultor."-".$nom_consultor." Tienda: ".$cod_tienda."-".$nom_tienda;
        $mensaje['error']    = ($error==1) ? $msg_e : "";

        return $mensaje;
    }

    public function sellout_consultor(Request $request)
    {
        $f   = explode(".", $request->f);
        $cod = $request->cod;
        $res=DB::table('so_sellout')
            ->selectRaw("so_sellout.id, so_products.cod_solomon, so_products.cod_mgta, so_products.producto ,und_vendidas, so_sellout.pvs, s_vendidos, comision_s,tienda,CONCAT(apellidos,' ',nombres) as consultor")
            ->leftjoin('so_consultores','so_consultores.codigo','=','cod_consultor')
            ->leftjoin('so_tiendas','so_tiendas.codigo','=','cod_tienda')
            ->leftjoin('so_products','so_products.id','=','id_producto')
            ->whereBetween('fecha',[$f[0],$f[1]])
            ->where('cod_consultor',$cod)
            ->orderBy('tienda','asc')
            ->orderBy('producto','asc')
            ->orderBy('fecha','asc')
            ->get();
        return view('sellout',compact('res'));
    }

    public function sellout_change(Request $request)
    {
        try {
            if($request->opc==1) //Elimina
            {
                DB::table('so_sellout')
                    ->where('id', $request->id)
                    ->delete();
                $msg = "Dato Eliminado con exito";
            }
            elseif($request->opc==2) //Editar
            {
                DB::table('so_sellout')
                    ->where('id', $request->idx)
                    ->update([
                        'pvs' => $request->pvs,
                        'und_vendidas' => $request->und_vendidas,
                        's_vendidos' => $request->s_vendidos
                    ]);
                $msg = "Dato Actualizado con exito";
            }
            $success = true;
        } catch (\Exception $e) {
            $success = false;
            $msg = $e->getMessage();
        }

        return ['success' => $success,'mensaje' => $msg];

    }

    public function listar(Request $request)
    {
        if(isset($request['fecha'])){
            $where=$this->where_f($request['fecha'],1);
        }else{
            $where=$this->where_f('');
        }

        $res=DB::table('so_sellout')
            ->selectRaw("so_sellout.id,cod_solomon,ref_prov,cod_sol_mgta,cod_barra,marca,linea,producto,pvs,presentacion,und_vendidas,bs_vendidos,valor_und,total_pagar,monto_bs,s_vendidos,inventario,tienda,CONCAT(apellidos,' ',nombres) as consultor")
            ->join('so_consultores','so_consultores.codigo','=','cod_consultor')
            ->join('so_tiendas','so_tiendas.codigo','=','cod_tienda')
            ->join('so_marcas','so_marcas.id','=','id_marca')
            ->whereRaw($where)
            ->orderBy('tienda','asc')
            ->orderBy('consultor','asc')
            ->get();
        return $res;
    }

    public function vtas_tienda(Request $request)
    {
        $opx    = (isset($request['opc']))?$request['opc']:'';
        $dato   = $this->fecha_porcen($opx);
        $labels = array();
        $datos  = array();
        $color  = array();
        try {

            $res=DB::table('so_sellout')
                ->selectRaw("codigo,tienda,IFNULL(SUM(und_vendidas),0) AS und_vendidas,IFNULL(ROUND(SUM(s_vendidos),2),0) AS s_vendidos,".$dato['por'])
                ->rightJoin('so_tiendas','so_tiendas.codigo','=','cod_tienda')
                ->whereRaw($dato['where'])
                ->groupBy('codigo','tienda')
                ->orderBy('s_vendidos','desc')
                ->orderBy('tienda','asc')
                ->get();

            foreach ($res as $rs)
            {
                $labels[]   = $rs->tienda;
                $datos[]    = $rs->porcentaje;
                $r          = 1;
                $c_hex      = "";
                while ($r > 0)
                {
                    $c_hex    = $this->color();
                    if(!in_array($c_hex, $color))
                    {
                        $r = 0;
                    }
                }
                $color[]    = $c_hex;
            }
            $response = ["success" => true, "data" => $res,"grafico" =>["etiquetas"=>$labels,"datos"=>$datos,"color"=>$color]];
        }
        catch (Exception $ex)
        {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        return $response;
    }

    public function vtas_consultor_tienda(Request $request)
    {
        $opc = (isset($request['opc']))?$request['opc']:1;
        $dato   = $this->fecha_porcen($opc);
        try {

            $class = " class='btn btn-success' ";
            $range = str_replace('fecha', '', $dato['where']);
            $range = str_replace('between', '', $range);
            $range = str_replace('and', '.', $range);
            $range = str_replace("'", "", $range);
            $range = str_replace(" ", "", $range);
            $blank = ' target="_blank"';

            $href = ', concat("<a '.$class.'href=","sellout_consultor?cod=",cod_consultor,"&f='.$range.'",">Editar</a>") AS datos';

            $res=DB::table('so_sellout')
                ->selectRaw("cod_consultor,CONCAT(apellidos,' ',nombres) AS consultor,sum(und_vendidas) AS und_vendidas,ROUND(SUM(s_vendidos),2) AS s_vendidos,".$dato['por'].$href)
                ->join('so_consultores','so_consultores.codigo','=','cod_consultor')
                ->whereRaw($dato['where'])
                ->where('cod_tienda',$request['cod_tienda'])
                ->groupBy('cod_consultor','apellidos','nombres')
                ->orderBy('und_vendidas','desc')
                ->get();
            $response = ["success" => true, "data" => $res];
        }
        catch (Exception $ex)
        {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        return $response;
    }

    public function view_ComPtoCons(Request $request)
    {
        $anios = DB::table('so_sellout')
                ->selectRaw('DISTINCT YEAR(fecha) as anio')
                ->orderBy('anio','DESC')
                ->get();
        return view('reports.com_pto_cons',compact('anios'));
    }

    public function view_VtasMarcas(Request $request)
    {
        $anios = DB::table('so_sellout')
                ->selectRaw('DISTINCT YEAR(fecha) as anio')
                ->orderBy('anio','DESC')
                ->get();
        return view('reports.vtas_marca',compact('anios'));
    }

    public function view_SellOut(Request $request)
    {
        $anios = DB::table('so_sellout')
                ->selectRaw('DISTINCT YEAR(fecha) as anio')
                ->orderBy('anio','DESC')
                ->get();
        return view('reports.sellout',compact('anios'));
    }

    public function view_VtasTiendasMarcas(Request $request)
    {
        $anios = DB::table('so_sellout')
                ->selectRaw('DISTINCT YEAR(fecha) as anio')
                ->orderBy('anio','DESC')
                ->get();
        return view('reports.vtas_tienda_marca',compact('anios'));
    }

    public function vtas_tienda_marca(Request $request)
    {
        $opx    = (isset($request['opc']))?$request['opc']:'';
        $dato   = $this->fecha_porcen($opx);
        $labels = array();
        $datos  = array();
        $color  = array();
        try {

            $res=DB::table('vw_vtas_tienda_marca')
                ->selectRaw("cod_tienda,tienda, SUM(und_vendidas) AS und_vendidas, SUM(s_vendidos) AS s_vendidos,".$dato['por'])
                ->whereRaw($dato['where'])
                ->groupBy('tienda','cod_tienda')
                ->orderBy('s_vendidos','desc')
                ->get();

            foreach ($res as $rs)
            {
                $labels[]   = $rs->tienda;
                $datos[]    = $rs->porcentaje;
                $r          = 1;
                $c_hex      = "";
                while ($r > 0)
                {
                    $c_hex    = $this->color();
                    if(!in_array($c_hex, $color))
                    {
                        $r = 0;
                    }
                }
                $color[]    = $c_hex;
            }
            $response = ["success" => true, "data" => $res,"grafico" =>["etiquetas"=>$labels,"datos"=>$datos,"color"=>$color]];
        }
        catch (Exception $ex)
        {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        return $response;
    }

    public function vtas_tienda_marca_detalle(Request $request)
    {
        $opx    = (isset($request['opc']))?$request['opc']:'';
        $dato   = $this->fecha_porcen($opx);
        $labels = array();
        $datos  = array();
        $color  = array();
        try {

            $res=DB::table('vw_vtas_tienda_marca')
                ->selectRaw("marca,producto,SUM(und_vendidas) AS und_vendidas, SUM(s_vendidos) AS s_vendidos,".$dato['por'])
                ->whereRaw($dato['where'])
                ->where('cod_tienda',$request['cod_tienda'])
                ->groupBy('producto','marca')
                ->orderBy('und_vendidas','desc')
                ->get();

            foreach ($res as $rs)
            {
                $labels[]   = $rs->marca;
                $datos[]    = $rs->porcentaje;
                $r          = 1;
                $c_hex      = "";
                while ($r > 0)
                {
                    $c_hex    = $this->color();
                    if(!in_array($c_hex, $color))
                    {
                        $r = 0;
                    }
                }
                $color[]    = $c_hex;
            }
            $response = ["success" => true, "data" => $res,"grafico" =>["etiquetas"=>$labels,"datos"=>$datos,"color"=>$color]];
        }
        catch (Exception $ex)
        {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        return $response;
    }

    public function vtas_marca(Request $request)
    {
        $opx    = (isset($request['opc']))?$request['opc']:'';
        $dato   = $this->fecha_porcen($opx);
        $labels = array();
        $datos  = array();
        $color  = array();
        try {

            $res=DB::table('vta_marca')
                ->selectRaw("id,marca,IFNULL(SUM(und_vendidas),0) AS und_vendidas,IFNULL(ROUND(sum(s_vendidos),2),0) AS s_vendidos,".$dato['por'])
                ->whereRaw($dato['where'])
                ->groupBy('id','marca')
                ->orderBy('s_vendidos','desc')
                ->get();

            foreach ($res as $rs)
            {
                $labels[]   = $rs->marca;
                $datos[]    = $rs->porcentaje;
                $r          = 1;
                $c_hex      = "";
                while ($r > 0)
                {
                    $c_hex    = $this->color();
                    if(!in_array($c_hex, $color))
                    {
                        $r = 0;
                    }
                }
                $color[]    = $c_hex;
            }
            $response = ["success" => true, "data" => $res,"grafico" =>["etiquetas"=>$labels,"datos"=>$datos,"color"=>$color]];
        }
        catch (Exception $ex)
        {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        return $response;
    }

    public function vtas_marca_detalle(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_marca'  => 'required|numeric',
            'opc'       => 'required'
        ]);

        if ($validator->fails())
        {
            $response = ["success" => false, "message" => $validator->errors()];
        }
        else
        {
            $opc    = (isset($request['opc']))?$request['opc']:1;
            $dato   = $this->fecha_porcen($opc);

            try
            {
                $res=DB::table('vw_vtas_marca_detalle')
                    ->selectRaw("linea,producto,sum(und_vendidas) AS und_vendidas,ROUND(SUM(s_vendidos),2) AS s_vendidos,".$dato['por'])
                    ->whereRaw($dato['where'])
                    ->where('id_marca',$request['id_marca'])
                    ->groupBy('id_prod','producto','linea')
                    ->orderBy('und_vendidas','desc')
                    ->get();
                $response = ["success" => true, "data" => $res];
            }
            catch (Exception $ex)
            {
                $response = ["success" => false, "mensaje" => $ex->getMessage()];
            }
        }
        return $response;
    }

    public function com_pto_cons_xls(Request $request)
    {
        $opx        = (isset($request['opc']))?$request['opc']:'';
        $registros  = $this->com_pto_cons($opx);
        $fecha      = date('Y-m-d_His');

        /*Si no coloco estas lineas Falla*/
        ob_end_clean();
        ob_start();
        /*Si no coloco estas lineas Falla*/

        return Excel::download(new ComPtoConsExports($registros), 'Comision x Pto de Venta y Consultor_'.$fecha.'.xlsx');
    }

    public function vtas_x_marca_xls(Request $request)
    {
        $opc    = (isset($request['opc']))?$request['opc']:1;
        $dato   = $this->fecha_porcen($opc);
        $fecha  = date('Y-m-d_His');

        $registros  = DB::table('vw_vtas_marca_detalle')
                ->selectRaw('m.marca,linea,producto,und_vendidas,s_vendidos,'.$dato['por'])
                ->join('so_marca AS m','id_marca','=','m.id')
                ->whereRaw($dato['where'])
                ->groupBy('id_prod','m.marca','producto', 'linea','und_vendidas','s_vendidos')
                ->orderBy('marca')
                ->orderBy('linea')
                ->orderBy('und_vendidas','desc')
                ->get();

        /*Si no coloco estas lineas Falla*/
        ob_end_clean();
        ob_start();
        /*Si no coloco estas lineas Falla*/

        return Excel::download(new VtasxMarcaExports($registros), 'Ventas x Marca x Producto_'.$fecha.'.xlsx');
    }

    public function vtas_tienda_marca_xls(Request $request)
    {
        $opc    = (isset($request['opc']))?$request['opc']:1;
        $dato   = $this->fecha_porcen($opc);
        $fecha  = date('Y-m-d_His');

        $registros  = DB::table('vw_vtas_tienda_marca')
                    ->selectRaw('tienda,marca,producto,SUM(und_vendidas) AS und_vendidas, SUM(s_vendidos) AS s_vendidos,'.$dato['por'])
                    ->whereRaw($dato['where'])
                    ->groupBy('tienda','marca','producto')
                    ->orderBy('tienda')
                    ->orderBy('und_vendidas','desc')
                    ->get();
        /*Si no coloco estas lineas Falla*/
        ob_end_clean();
        ob_start();
        /*Si no coloco estas lineas Falla*/
        return Excel::download(new VtasTiendaMarcaExports($registros), 'Ventas x Tienda x Producto_'.$fecha.'.xlsx');
    }

    public function reporte_sellout(Request $request)
    {
        $opx    = (isset($request['opc']))?$request['opc']:'';
        $dato   = $this->fecha_porcen($opx);

        try {

            $res=DB::table('vw_reporte_sellout')
                ->whereRaw($dato['where'])
                ->get();

            $response = ["success" => true, "data" => $res];
        }
        catch (Exception $ex)
        {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
        }
        return $response;
    }

    public function reporte_sellout_xls(Request $request)
    {
        $opc    = (isset($request['opc']))?$request['opc']:1;
        $dato   = $this->fecha_porcen($opc);
        $fecha  = date('Y-m-d_His');

        $registros  = DB::table('vw_reporte_sellout')
                    ->whereRaw($dato['where'])
                    ->get();
        /*Si no coloco estas lineas Falla*/
        ob_end_clean();
        ob_start();
        /*Si no coloco estas lineas Falla*/
        return Excel::download(new SelloutExports($registros), 'SELLOUT_'.$fecha.'.xlsx');
    }
    
    public function reporte_inventario_xls(Request $request)
    {
        $opc    = (isset($request['opc']))?$request['opc']:1;
        $dato   = $this->fecha_porcen($opc);
        $fecha  = date('Y-m-d_His');

        $registros = DB::table('vw_reporte_sellout')
                ->select([
                    'cod_mgta',
                    'cod_solomon',
                    'ref_prov',
                    'cod_barra',
                    'marca',
                    'linea',
                    'producto',
                    DB::raw('SUM(inventario) AS inventario_tot'),
                    'tienda',
                    'cadena',
                    'mes',
                    'anio',
                    
                ])
                ->whereRaw($dato['where'])
                ->groupBy([
                    'marca',
                    'linea',
                    'producto',
                    'tienda'
                ])
                ->get();
        /*Si no coloco estas lineas Falla*/
        ob_end_clean();
        ob_start();
        /*Si no coloco estas lineas Falla*/
        return Excel::download(new InventarioExports($registros), 'INVENTARIO_'.$fecha.'.xlsx');
    }


    function id_prod($dat)
    {
        try
        {

            if(is_null($dat['cod_solomon']) || trim($dat['cod_solomon'])=='')
            {
                $condicion = ['cod_mgta' => $dat['cod_mgta']];
            }
            else
            {
                $condicion = ['cod_solomon' => $dat['cod_solomon']];
            }

            $res = DB::table('so_products')->select('id')->where($condicion)->get();


            if(count($res)==0)
            {
                $res = DB::table('so_products')
                        ->select('id')
                        ->Where('cod_barra',$dat['cod_barra'])
                        ->Where('ref_prov',$dat['ref_prov'])
                        ->get();

                if(count($res)==0)
                {
                    $res[]=(object)[];
                    $res[0]->id = $this->crear_producto($dat);
                }

            }
            return $res[0]->id;
        }
        catch (Exception $e)
        {
            $res=[
                "Mensaje" => "Datos Faltantes en la Base de Datos",
                "Datos" => $dat,
                'Exception' => [
                                'Info' => $e->getMessage(),
                                'file' => $e->getFile(),
                                'line' => $e->getLine()
                            ]
            ];
            dd($res);
        }
    }

    function com_pto_cons($opc)
    {
        $dato=$this->fecha_porcen($opc);

        $cadena = "ti.tienda,comp.compania,CONCAT(cons.apellidos,' ',cons.nombres) AS consultor,cons.ci,cons.codigo,sum(und_vendidas) AS und_vendidas,ROUND(SUM(s_vendidos),2) AS s_vendidos,".$dato['por'];
        $cadena .= ",IFNULL(ROUND(SUM(comision_s),2),0) AS comision_s,IFNULL(tasa_s,0),IFNULL(ROUND(SUM(comision),2),0) as comision_bs";

        $res = DB::table('so_sellout as so')
            ->selectRaw($cadena)
            ->join('so_consultores as cons','cons.codigo','=','so.cod_consultor')
            ->join('so_tiendas as ti','ti.codigo','=','so.cod_tienda')
            ->leftJoin('so_compania as comp','cons.compania_id','=','comp.id')
            ->join('so_coordreg as cr','cons.id_cr','=','cr.id')
            ->whereRaw($dato['where'])
            ->groupBy('cod_consultor','tienda','cons.apellidos','cons.nombres','tasa_s','compania','ci','codigo')
            ->orderBy('tienda','asc')
            ->orderBy('s_vendidos','desc')
            ->orderBy('consultor','asc')
            ->get();
        return $res;
    }

    function crear_producto($data)
    {
        $id_marca = DB::table('so_marca')->select('id')->where('marca',$data['marca'])->get();

        if(count($id_marca) == 0)
        {
            $id_marca[]=(object)[];
            $id_marca[0]->id = DB::table('so_marca')->insertGetId(['marca' => $data['marca']]);
        }
        $id_marca = $id_marca[0]->id;
        //var_dump($id_marca);

        $id_linea = DB::table('so_linea')->select('id')->where([['linea',$data['linea']],['id_marca',$id_marca]])->get();
        if(count($id_linea) == 0)
        {
            $id_linea[]=(object)[];
            $id_linea[0]->id = DB::table('so_linea')->insertGetId(['id_marca' => $id_marca,'linea' => $data['linea']]);
        }
        $id_linea = $id_linea[0]->id;

        return DB::table('so_products')
            ->insertGetId([
                'cod_solomon'   => trim($data['cod_solomon']),
                'cod_mgta'      => trim($data['cod_mgta']),
                'ref_prov'      => trim($data['ref_prov']),
                'cod_barra'     => trim($data['cod_barra']),
                'id_linea'      => $id_linea,
                'producto'      => strtoupper($data['producto']),
                'pvs'           => trim($data['precio']),
                'ml'            => trim($data['ml'])
            ]);
    }
}
