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

    /**
     * F3: Asigna un segmento al producto a partir del nombre que viene en el Excel.
     * Si el segmento no existe para esa marca, se crea automáticamente.
     */
    public function procesar_segmento_producto($id_producto, $nombre_segmento, $nombre_marca)
    {
        $nombre_segmento = strtoupper(trim((string)$nombre_segmento));
        $nombre_marca    = strtoupper(trim((string)$nombre_marca));

        if ($nombre_segmento === '' || $nombre_marca === '') return null;

        $marca = DB::table('so_marca')
            ->whereRaw('UPPER(TRIM(marca)) = ?', [$nombre_marca])
            ->first();
        if (!$marca) return null;

        $segmento = DB::table('so_segmento')
            ->where('id_marca', $marca->id)
            ->whereRaw('UPPER(TRIM(nombre)) = ?', [$nombre_segmento])
            ->first();

        if (!$segmento) {
            $idSegmento = DB::table('so_segmento')->insertGetId([
                'id_marca'   => $marca->id,
                'nombre'     => $nombre_segmento,
                'activo'     => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $idSegmento = $segmento->id;
        }

        DB::table('so_products')
            ->where('id', $id_producto)
            ->where(function($q) use ($idSegmento) {
                $q->whereNull('id_segmento')->orWhere('id_segmento', '<>', $idSegmento);
            })
            ->update(['id_segmento' => $idSegmento]);

        return $idSegmento;
    }

    /**
     * F3: Si el producto pertenece a una marca con incentivo activo y NO tiene segmento
     * asignado, devuelve un mensaje de advertencia (la comisión por incentivo no se podrá calcular).
     */
    public function validar_producto_sin_segmento($id_producto, $nombre_marca, $producto)
    {
        $nombre_marca = strtoupper(trim((string)$nombre_marca));
        if ($nombre_marca === '') return null;

        $marca = DB::table('so_marca')
            ->whereRaw('UPPER(TRIM(marca)) = ?', [$nombre_marca])
            ->first();
        if (!$marca || !$marca->tiene_incentivo) return null;

        $idSeg = DB::table('so_products')->where('id', $id_producto)->value('id_segmento');
        if ($idSeg) return null; // ya tiene segmento

        return "El producto '{$producto}' (marca {$nombre_marca}) NO tiene segmento asignado. "
             . "Como {$nombre_marca} tiene incentivo por cuota, asígnele el segmento en 'SellOut > Configurar > Productos' "
             . "o llene la columna R (Segmento) en el Excel. Sin segmento no se podrá calcular su comisión por incentivo.";
    }

    /**
     * F3: Verifica que la marca del Excel tenga al menos una categoría asignada en BD.
     * Si no tiene, devuelve un mensaje listo para mostrar como advertencia.
     * No corrige nada automáticamente — solo reporta. Idempotente.
     */
    public function validar_marca_tiene_categoria($nombre_marca)
    {
        $nombre_marca = strtoupper(trim((string)$nombre_marca));
        if ($nombre_marca === '') return null;

        $marca = DB::table('so_marca')
            ->whereRaw('UPPER(TRIM(marca)) = ?', [$nombre_marca])
            ->first();
        if (!$marca) return null;

        $tieneCategoria = DB::table('so_categoria_gr_marca')
            ->where('id_marca', $marca->id)
            ->exists();

        if (!$tieneCategoria) {
            return "La marca '{$nombre_marca}' no tiene categoría asignada en BD. "
                 . "Asígnela en 'SellOut > Configurar > Categorías Gte. Reg.' para que aparezca en los reportes de cobertura del Gerente Regional.";
        }

        return null;
    }

    public function fecha_porcen($opx)
    {
        $where = "";
        $porce = "";
        
        if ($opx == '') {
            // Último mes por defecto
            $newdate = $this->ValFecha(Carbon::now()->subMonth(1));
            $mes = explode(' ', $newdate);
            
            $fecha_desde = $this->fecha($mes, 1, true);   // 2026-04-01
            $fecha_hasta = $this->fecha($mes, 1, false);  // 2026-04-30
            
            $where = "fecha BETWEEN '" . $fecha_desde . "' AND '" . $fecha_hasta . "'";
            $porce = "IFNULL(porcen_ventas('" . $fecha_desde . "','" . $fecha_hasta . "',SUM(s_vendidos)),0) AS porcentaje";
            
        } elseif (is_array($opx)) {
            // Rango de fechas desde el formulario [f1, f2]
            // f1 y f2 vienen como "2026-04-30" (YYYY-MM-DD)
            
            $fecha_desde = $opx[0];  // Ya está en formato correcto
            $fecha_hasta = $opx[1];  // Ya está en formato correcto
            
            // Ajustar: si es el mismo día, buscar todo el mes
            // o usar el rango exacto si son días diferentes
            if ($fecha_desde == $fecha_hasta) {
                // Mismo día = buscar todo el mes de esa fecha
                $anio_mes = substr($fecha_desde, 0, 7); // "2026-04"
                $where = "DATE_FORMAT(fecha, '%Y-%m') = '" . $anio_mes . "'";
            } else {
                // Rango específico
                $where = "fecha BETWEEN '" . $fecha_desde . "' AND '" . $fecha_hasta . "'";
            }
            
            $porce = "IFNULL(porcen_ventas('" . $fecha_desde . "','" . $fecha_hasta . "',SUM(s_vendidos)),0) AS porcentaje";
            
        } else {
            // Últimos N meses (1, 3, 6 meses)
            $fech1 = $this->ValFecha(Carbon::now()->subMonth($opx));
            $fech2 = $this->ValFecha(Carbon::now()->subMonth(1));

            $mes1 = explode(' ', $fech1);
            $mes2 = explode(' ', $fech2);
            
            $fecha_desde = $this->fecha($mes1, 1, true);
            $fecha_hasta = $this->fecha($mes2, 1, false);
            
            $where = "fecha BETWEEN '" . $fecha_desde . "' AND '" . $fecha_hasta . "'";
            $porce = "IFNULL(porcen_ventas('" . $fecha_desde . "','" . $fecha_hasta . "',SUM(s_vendidos)),0) AS porcentaje";
        }
        
        return ['where' => $where, 'por' => $porce];
    }

    public function color()
    {
        $rand = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9', 'a', 'b', 'c', 'd', 'e', 'f');
        $color = '#'.$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)];
        return $color;
    }

    public function fecha($fecha, $op = 0, $primer_dia = true)
    {
        // Si $fecha ya es string YYYY-MM-DD, devolverlo
        if (is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return $fecha;
        }
        
        // Si es array con formato ["Abril", "2026"]
        if (is_array($fecha) && count($fecha) >= 2) {
            $mesx = strtoupper($fecha[0]);
            $anio = trim($fecha[1]);
        } else {
            // Fallback: intentar parsear
            return date('Y-m-d');
        }
        
        // Mapeo de nombres de meses a números
        $meses_num = [
            'ENERO'     => '01', 'FEBRERO'   => '02', 'MARZO'     => '03',
            'ABRIL'     => '04', 'MAYO'      => '05', 'JUNIO'     => '06',
            'JULIO'     => '07', 'AGOSTO'    => '08', 'SEPTIEMBRE'=> '09',
            'OCTUBRE'   => '10', 'NOVIEMBRE' => '11', 'DICIEMBRE' => '12',
            '01'        => '01', '02'        => '02', '03'        => '03',
            '04'        => '04', '05'        => '05', '06'        => '06',
            '07'        => '07', '08'        => '08', '09'        => '09',
            '10'        => '10', '11'        => '11', '12'        => '12'
        ];
        
        $mes = $meses_num[$mesx] ?? date('m');
        
        if ($primer_dia) {
            return $anio . '-' . $mes . '-01';
        } else {
            $ultimo_dia = date('t', strtotime($anio . '-' . $mes . '-01'));
            return $anio . '-' . $mes . '-' . $ultimo_dia;
        }
    }

    public function where_f($fechax, $op = 0)
    {
        $wherex = "";
        
        // Si la opción es manual (9) o por selección de mes (10)
        // $fechax vendrá como ['YYYY-MM-DD', 'YYYY-MM-DD'] desde el controlador
        if ($op == 9 || $op == 10) {
            if (is_array($fechax) && count($fechax) == 2) {
                $wherex = "so.fecha BETWEEN '" . $fechax[0] . "' AND '" . $fechax[1] . "'";
            }
        } 
        // Si son opciones automáticas (Último mes, trimestre, etc.)
        elseif ($op != 0) {
            $fecha_fin = Carbon::now()->format('Y-m-d');
            $fecha_inicio = "";

            switch ($op) {
                case 1: // Último mes (30 días atrás hasta hoy)
                    $fecha_inicio = Carbon::now()->subMonth(1)->format('Y-m-d');
                    break;
                case 3: // Último trimestre
                    $fecha_inicio = Carbon::now()->subMonths(3)->format('Y-m-d');
                    break;
                case 6: // Último semestre
                    $fecha_inicio = Carbon::now()->subMonths(6)->format('Y-m-d');
                    break;
            }
            
            $wherex = "so.fecha BETWEEN '" . $fecha_inicio . "' AND '" . $fecha_fin . "'";
        } 
        // Caso por defecto (si op es 0)
        else {
            $newdate = $this->ValFecha(Carbon::now()->subMonth(1));
            $mes = explode(' ', $newdate);
            $fecha_desde = $this->fecha($mes, 1, true);
            $fecha_hasta = $this->fecha($mes, 1, false);
            $wherex = "so.fecha BETWEEN '" . $fecha_desde . "' AND '" . $fecha_hasta . "'";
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