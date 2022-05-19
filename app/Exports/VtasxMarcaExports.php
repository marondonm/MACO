<?php

namespace App\Exports;

use DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class VtasxMarcaExports implements FromCollection,WithHeadings
{
    protected $registros;

    public function __construct($registros = null)
    {
        $this->registros = $registros;
    }

    public function headings(): array
    {
        return [
            'MARCA',
            'LINEA',
            'PRODUCTO',
            'UNID VENDIDAS',
            '$ VENDIDOS',
            '% DE VENTA'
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