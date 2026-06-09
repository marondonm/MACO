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

        // NUEVO: Obtener fecha de corte del formulario (YYYY-MM-DD)
        $fecha_corte = $request->input('fecha_corte');
        
        // Validar que la fecha esté presente
        if (!$fecha_corte) {
            return redirect('sellout')->with('error', 'Debe seleccionar la fecha del corte');
        }

        $respuesta = [];
        foreach($request->file('excel') as $file)
        {
            $nombre             = $file->getClientOriginalName();
            $rows               = Excel::toCollection(new ExcelImport, $file);
            // NUEVO: Pasar fecha_corte al método procesar_data
            $result             = $this->procesar_data($rows[0], $fecha_corte);
            $result['archivo']  = "Archivo: ".$nombre;
            $respuesta[]        = $result;
        }

        return redirect('sellout')->with('resultados',$respuesta);
    }

    function procesar_data($data, $fecha_corte = null)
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

        // F3: warnings de validación de categoría (col S del Excel). Deduplicados por marca+categoría.
        $warnings = [];
        $warning_hashes = [];

        foreach ($data as $row)
        {
            if($cont==0)
            {
                $cod_tienda = $row[0];
                $nom_tienda = (isset($row[1]))?$row[1]:'';
                $mes_anio   = explode(" ",$row[4]);  // "AGOSTO 2025" del Excel (solo referencia)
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

                        $id_con_reg = DB::table('so_consultores')->select('id_cr')->where('codigo',$cod_consultor)->first();

                        // NUEVO: Usar fecha_corte específica en lugar de calcular último día del mes
                        $fecha_registro = $fecha_corte; // Formato YYYY-MM-DD del formulario

                        $data_busca  =  [
                                            'id_producto'   => $id_p,
                                            'cod_tienda'    => $cod_tienda,
                                            'cod_consultor' => $cod_consultor,
                                            'fecha'         => $fecha_registro,  // Fecha específica del corte
                                        ];
                        $data_insert = [
                                'pvs'           => $row[7],
                                'und_vendidas'  => $row[9],
                                'bs_vendidos'   => $row[10],
                                'valor_und'     => $row[11],
                                'total_pagar'   => $row[12],
                                'monto_bs'      => (isset($row[13]))?$row[13]:0,
                                's_vendidos'    => floatval($row[9]) * floatval($row[7]),
                                'inventario'    => (isset($row[16]))?$row[16]:0,
                                'id_coor_reg'   => $id_con_reg->id_cr
                            ];

                        // updateOrInsert: Si existe registro con misma fecha → actualiza, si no → inserta
                        DB::table('so_sellout')->updateOrInsert($data_busca,$data_insert);

                        // F3: Procesar columna R (segmento) si viene en el Excel
                        $segmento_xls = isset($row[17]) ? trim((string)$row[17]) : '';
                        if ($segmento_xls !== '') {
                            $this->procesar_segmento_producto($id_p, $segmento_xls, $row[4]);
                        }

                        // F3: Validar que la marca tenga categoría asignada (deducida por la asignación marca->categoría en BD)
                        $w = $this->validar_marca_tiene_categoria($row[4]);
                        if ($w !== null) {
                            $hash = md5('marca_sin_cat|' . strtoupper(trim((string)$row[4])));
                            if (!isset($warning_hashes[$hash])) {
                                $warnings[] = $w;
                                $warning_hashes[$hash] = true;
                            }
                        }

                        // F3: Advertir si producto de marca con incentivo quedó sin segmento
                        $wseg = $this->validar_producto_sin_segmento($id_p, $row[4], $row[6]);
                        if ($wseg !== null) {
                            $hash = md5('prod_sin_seg|' . $id_p);
                            if (!isset($warning_hashes[$hash])) {
                                $warnings[] = $wseg;
                                $warning_hashes[$hash] = true;
                            }
                        }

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
        $mensaje['warnings'] = $warnings;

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
        // Capturamos los parámetros de la petición
        $opx = $request->input('opc', '');
        $f1  = $request->input('f1');
        $f2  = $request->input('f2');

        // Si recibimos fechas manuales (f1 y f2), preparamos el parámetro para el Trait
        // De lo contrario, usamos la opción directa (1, 3, 6, etc.)
        $fecha_param = ($f1 && $f2) ? [$f1, $f2] : $opx;

        // Obtenemos la cláusula WHERE generada por el Trait
        // Nota: Asegúrate de que 'fecha_porcen' o 'where_f' sea la que procesa el array
        $dato = $this->fecha_porcen($fecha_param);

        try {
            $res = DB::table('so_sellout as so')
                ->selectRaw("
                    so.cod_tienda,
                    t.tienda,
                    so.cod_consultor,
                    c.nombres,
                    c.apellidos,
                    so.id_producto,
                    p.cod_solomon,
                    p.cod_mgta,
                    p.producto,
                    m.marca,
                    l.linea,
                    DATE_FORMAT(so.fecha, '%Y-%m') as mes_anio,
                    SUM(so.und_vendidas) as und_vendidas, 
                    SUM(so.s_vendidos) as s_vendidos
                ")
                ->leftJoin('so_tiendas as t', 't.codigo', '=', 'so.cod_tienda')
                ->leftJoin('so_consultores as c', 'c.codigo', '=', 'so.cod_consultor')
                ->leftJoin('so_products as p', 'p.id', '=', 'so.id_producto')
                ->leftJoin('so_linea as l', 'l.id', '=', 'p.id_linea')
                ->leftJoin('so_marca as m', 'm.id', '=', 'l.id_marca')
                ->whereRaw($dato['where'])
                ->groupBy(
                    'so.cod_tienda', 
                    't.tienda', 
                    'so.cod_consultor', 
                    'c.nombres', 
                    'c.apellidos',
                    'so.id_producto', 
                    'p.cod_solomon', 
                    'p.cod_mgta', 
                    'p.producto',
                    'm.marca', 
                    'l.linea', 
                    'mes_anio'
                )
                ->orderBy('mes_anio', 'desc')
                ->orderBy('t.tienda', 'asc')
                ->get();

            $response = ["success" => true, "data" => $res];
        } catch (Exception $ex) {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
        }

        return response()->json($response);
    }

    public function reporte_sellout_xls(Request $request)
    {
        // 1. Capturamos todos los posibles parámetros
        $opc = $request->input('opc', 1);
        $f1  = $request->input('f1');
        $f2  = $request->input('f2');

        // 2. Lógica de decisión: Si f1 y f2 existen, mandamos el array al Trait
        // Esto es lo que garantiza que el Excel use el filtro de abril 2026
        $fecha_param = ($f1 && $f2) ? [$f1, $f2] : $opc;

        // 3. Obtenemos el WHERE usando tu función analizada fecha_porcen
        $dato = $this->fecha_porcen($fecha_param);
        
        $fecha_archivo = date('Y-m-d_His');

        // 4. Ejecutamos la consulta a la vista usando el WHERE generado
        $registros = DB::table('vw_reporte_sellout')
                    ->whereRaw($dato['where'])
                    ->get();

        // Limpieza de buffer para evitar archivos corruptos
        if (ob_get_contents()) ob_end_clean();
        ob_start();

        return Excel::download(new SelloutExports($registros), 'SELLOUT_'.$fecha_archivo.'.xlsx');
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
                    'Cod_Tienda',
                    'tienda', 
                    'cadena', 
                    'mes', 
                    'anio'
                ])
                ->whereRaw($dato['where'])
                ->groupBy('marca', 'linea', 'producto', 'tienda')
                ->having('inventario_tot', '>', 0)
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
            // Construir mensaje claro con el producto problemático y la razón.
            // Se relanza para que el catch externo lo registre en $msg_e y siga con los demás archivos.
            $codigo = trim((string)($dat['cod_solomon'] ?? '')) ?: trim((string)($dat['cod_barra'] ?? '')) ?: '(sin código)';
            $producto = trim((string)($dat['producto'] ?? '(sin nombre)'));
            $marca = trim((string)($dat['marca'] ?? ''));
            $linea = trim((string)($dat['linea'] ?? ''));

            $detalle = "No se pudo crear/encontrar producto [{$codigo}] '{$producto}'";
            if ($marca !== '') $detalle .= " - Marca: {$marca}";
            if ($linea !== '') $detalle .= " / Línea: {$linea}";
            $detalle .= ". Causa: " . $e->getMessage();

            throw new \Exception($detalle);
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
