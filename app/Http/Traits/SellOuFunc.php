<?php
/* 
 * Creado por Yorian Lara
 * Sistema de Control Registros Sanitarios y SellOut
 * R&S 2021
 */
namespace App\Http\Traits;
use DB;
use Exception;
use Carbon\Carbon;

trait SellOuFunc
{

/*================== FUNCIONES =======================*/

    public function so_marcas($marca)
    {
        try {
            $res=DB::table('so_marca')
            ->select('id')
            ->where('marca',$marca)
            ->get();
            return $res[0]->id;
        } catch (Exception $e) {
            var_dump($marca);
            dd($e);   
        }        
        
    }

    public function rs_marcas($marca)
    {
        try {
            $res=DB::table('rs_marcas')
            ->select('id')
            ->where('marca',$marca)
            ->get();
            return $res[0]->id;
        } catch (Exception $e) {
            var_dump($marca);
            dd($e);   
        }        
        
    }

    public function rs_status($status)
    {
        try {
            $res=DB::table('rs_status')
            ->select('id')
            ->where('status',$status)
            ->get();            
            return $res[0]->id;
        } catch (Exception $e) {
            var_dump($status);
            dd($e);   
        }        
        
    }
    
    public function linea($linea,$marca)
    {
        try {
            $res=DB::table('so_linea')
            ->select('id')
            ->where('linea',$linea)
            ->where('id_marca',$marca)
            ->get();
            return $res[0]->id;
        } catch (Exception $e) {
            var_dump($marca);
            dd($e);   
        }        
        
    }

    public function fecha_porcen($opx)
    {
        $where = "";
        $porce = "";
        if($opx==''){
            $where      = $this->where_f($opx);
            $newdate    = $this->ValFecha(Carbon::now()->subMonth(1));
            $mes        = explode(' ',$newdate);
            $fecha      = $this->fecha($mes,1);
            $porce      = "IFNULL(porcen_ventas('".$fecha."','".$fecha."',SUM(s_vendidos)),0) AS porcentaje";
        }else{
            if(is_array($opx)){
                $porce  = "IFNULL(porcen_ventas('".$opx[0]."','".$opx[1]."',SUM(s_vendidos)),0) AS porcentaje";
            }else{

                $fech1  = $this->ValFecha(Carbon::now()->subMonth($opx)); //->format("m Y");
                $fech2  = $this->ValFecha(Carbon::now()->subMonth(1)); //->format("m Y");

                $mes1   = explode(' ',$fech1);
                $mes2   = explode(' ',$fech2);
                $fech1  = $this->fecha($mes1,1);
                $fech2  = $this->fecha($mes2,1);
                $porce  = "IFNULL(porcen_ventas('".$fech1."','".$fech2."',SUM(s_vendidos)),0) AS porcentaje";
                $opx    = [$fech1,$fech2];
            }
            $where  = $this->where_f($opx,1);
        }
        return ['where'=>$where,'por'=>$porce];
    }

    public function color()
    {
        $rand = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9', 'a', 'b', 'c', 'd', 'e', 'f');
        $color = '#'.$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)];
        return $color;
    }

    public function fecha($fecha,$op=0)
    {
        $mesx=strtoupper($fecha[0]);
        if($op==0){
           $meses=[
            'ENERO'     => '01-31',
            'FEBRERO'   => '02-28',
            'MARZO'     => '03-31',
            'ABRIL'     => '04-30',
            'MAYO'      => '05-31',
            'JUNIO'     => '06-30',
            'JULIO'     => '07-31',
            'AGOSTO'    => '08-31',
            'SEPTIEMBRE'=> '09-30',
            'OCTUBRE'   => '10-31',
            'NOVIEMBRE' => '11-30',
            'DICIEMBRE' => '12-31' 
            ];
        }else{
            $meses=[
            '01'    => '01-31',
            '02'    => '02-28',
            '03'    => '03-31',
            '04'    => '04-30',
            '05'    => '05-31',
            '06'    => '06-30',
            '07'    => '07-31',
            '08'    => '08-31',
            '09'    => '09-30',
            '10'    => '10-31',
            '11'    => '11-30',
            '12'    => '12-31' 
            ];
        }
        
        //dd($meses[$mesx]);
        return trim($fecha[1]).'-'.$meses[$mesx];
    }

    public function where_f($fechax,$op=0)
    {
        $wherex="";
        if($op!=0){
            if(is_array($fechax)){
                $wherex  = "fecha between '".$fechax[0]."' and '".$fechax[1]."' ";
            }else{
                $wherex  = "fecha='".$fechax."'";
            }
        }else{
            $newdate    = $this->ValFecha(Carbon::now()->subMonth(1));//->format("m Y");
            $mes        = explode(' ',$newdate);
            $fecha      = $this->fecha($mes,1);
            $wherex     = "fecha='".$fecha."'";
        }
        return $wherex;
    }

    function ValFecha($fecha)
    {
        if ($fecha->format('m') == date('m'))
        {
            $j=1;
            while ($fecha->format('m') >= date('m')) {
                $fecha->subDays($j);
                $j++;
            }                    
        }
        $fecha  = $fecha->format('m Y');
        return $fecha;        
    }
}