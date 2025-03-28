<?php

namespace App\Exports;

use DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InventarioExports implements FromCollection,WithHeadings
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
            'INVENTARIO',
            'TIENDA',
            'CADENA',
            'MES',
            'AÑO',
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