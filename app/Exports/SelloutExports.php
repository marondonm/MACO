<?php

namespace App\Exports;

use DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SelloutExports implements FromCollection,WithHeadings
{
    protected $registros;

    public function __construct($registros = null)
    {
        $this->registros = $registros;
    }

    public function headings(): array
    {
        return [
            'COD. MARGARITA',
            'COD. SOLOMON',
            'REF PROVEEDOR',
            'COD. BARRA',
            'MARCA',
            'LINEA',
            'PRODUCTO',
            '$ VENDIDOS',
            'UNID. VENDIDAS',
            'INVENTARIO',
            'COD. TIENDA',
            'TIENDA',
            'CADENA',
            'NOMBRES',
            'APELLIDOS',
            'FECHA',
            'MES',
            'AÑO',
            'GTE REGIONAL',
            'ZONA',
            'COMPAÑIA'
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return $this->registros; //?: Product::all();
    }

}