<?php

namespace App\Exports;

use DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ComPtoConsExports implements FromCollection,WithHeadings
{
    protected $registros;

    public function __construct($registros = null)
    {
        $this->registros = $registros;
    }

    public function headings(): array
    {
        return [
            'TIENDA',
            'CONSULTOR',
            'UND VENDIDAS',
            '$ VENDIDOS',
            '% DE VENTA',
            'COMISION $',
            'TASA $',
            'COMISION BS'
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