<?php

namespace App\Exports;

use DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class RegSanExports implements FromCollection,WithHeadings
{
    protected $registros;

    public function __construct($registros = null)
    {
        $this->registros = $registros;
    }

    public function headings(): array
    {
        return [
            'ID',
            'CODIGO PROV',
            'MARCA',
            'REGISTRO',
            'FECHA',
            'EXP',
            'FORMULA',
            'CPE',
            'ESTATUS',
            'PRODUCTO1',
            'PRODUCTO2',
            'FECHAE',
            'ILN',
            'FABRICANTE1',
            'FABRICANTE2',
            'FABRICANTE3',
            'OBSERVACION',
            'CONTENIDO',
            'UPC',
            'FECHAVCPE',
            'CODSET',
            'COD_SOLOMON',
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return $this->registros;
    }

    /*public function collection()
    {
         $registro = DB::table('rs_registros')
                    ->select('codigo', 'rs_marcas.marca', 'reg',  'fecha', 'exp','formula','cpe', 'rs_status.status', 'producto1', 'producto2', 'fechae', 'iln','fabricante1','fabricante2','fabricante3','observacion','contenido','upc','fechavcpe','codset','cod_solomon')
                    ->join('rs_marcas','rs_marcas.id','=','id_marca')
                    ->join('rs_status','rs_status.ID','=','id_status')
                    ->orderBy('marca','asc')
                    ->orderBy('codigo','asc')
                    ->get();
         return $registro;

    }*/
}