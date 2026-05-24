<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use DB;

class ComisionV2Export implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    private $mes;
    private $anio;

    public function __construct($mes, $anio)
    {
        $this->mes = (int)$mes;
        $this->anio = (int)$anio;
    }

    public function title(): string
    {
        return 'Comisiones ' . $this->mes . '-' . $this->anio;
    }

    public function headings(): array
    {
        return [
            'CÓDIGO CONSULTOR',
            'CONSULTOR',
            'TIENDA',
            'COMISIÓN BASE ($)',
            'COMISIÓN INCENTIVO ($)',
            'COMISIÓN TOTAL ($)',
            'TASA',
            'COMISIÓN TOTAL (Bs)',
        ];
    }

    public function collection()
    {
        $rows = DB::table('so_comision_v2 AS cv')
            ->select(
                'cn.codigo AS cod_consultor',
                DB::raw("CONCAT(cn.nombres,' ',cn.apellidos) AS consultor"),
                't.tienda',
                DB::raw('ROUND(SUM(cv.comision_base_s),2) AS base'),
                DB::raw('ROUND(SUM(cv.comision_incentivo_s),2) AS incentivo'),
                DB::raw('ROUND(SUM(cv.comision_total_s),2) AS total_usd'),
                'cv.tasa_aplicada',
                DB::raw('ROUND(SUM(cv.comision_total_bs),2) AS total_bs')
            )
            ->join('so_sellout AS so', 'so.id', '=', 'cv.id_sellout')
            ->join('so_consultores AS cn', 'cn.codigo', '=', 'so.cod_consultor')
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->where('cv.mes', $this->mes)
            ->where('cv.anio', $this->anio)
            ->groupBy('cn.codigo', 'cn.nombres', 'cn.apellidos', 't.tienda', 'cv.tasa_aplicada')
            ->orderBy('t.tienda')
            ->orderBy('consultor')
            ->get();

        return $rows->map(function ($r) {
            return [
                $r->cod_consultor,
                $r->consultor,
                $r->tienda,
                $r->base,
                $r->incentivo,
                $r->total_usd,
                $r->tasa_aplicada,
                $r->total_bs,
            ];
        });
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2C3E50'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        return [];
    }
}
