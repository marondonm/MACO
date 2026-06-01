<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use DB;

/**
 * Reporte de comisiones de consultoras con el formato del cuadro que entrega RRHH.
 * Una fila por (consultor, tienda). Lee del cálculo v2 (so_comision_v2).
 */
class ComisionV2Export implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    private $mes;
    private $anio;
    private $totalRowIndex = null;
    private $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

    public function __construct($mes, $anio)
    {
        $this->mes = (int)$mes;
        $this->anio = (int)$anio;
    }

    public function title(): string
    {
        return 'Comisiones ' . $this->meses[$this->mes] . ' ' . $this->anio;
    }

    public function headings(): array
    {
        return [
            'NOMBRE DEL CONSULTOR (A)',
            'C.I.',
            'CÓDIGO DE EMPLEADO',
            'COMPAÑÍA',
            'FORMA DE PAGO',
            'TIENDA',
            'CIUDAD',
            'GERENTE REGIONAL',
            'UND. VEND.',
            'TOTAL A PAGAR $',
            'TOTAL A PAGAR Bs.',
            'BANCO',
            'CUENTA N°',
            'C.I.',
            'TELÉFONO',
        ];
    }

    public function array(): array
    {
        $rows = DB::table('so_comision_v2 AS cv')
            ->join('so_sellout AS so', 'so.id', '=', 'cv.id_sellout')
            ->join('so_consultores AS cn', 'cn.codigo', '=', 'so.cod_consultor')
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->leftJoin('so_compania AS comp', 'comp.id', '=', 'cn.compania_id')
            ->leftJoin('so_forma_pago AS fp', 'fp.id', '=', 'cn.id_forma_pago')
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 'cn.id_cr')
            ->select(
                'cn.codigo',
                'cn.ci',
                'cn.nombres',
                'cn.apellidos',
                'comp.compania',
                'fp.nombre AS forma_pago',
                't.tienda',
                'cn.ciudad',
                DB::raw("CONCAT(IFNULL(cr.nombres,''),' ',IFNULL(cr.apellidos,'')) AS gerente"),
                'cn.banco',
                'cn.cuenta',
                'cn.telefono',
                DB::raw('SUM(so.und_vendidas) AS unidades'),
                DB::raw('ROUND(SUM(cv.comision_total_s),2) AS total_usd'),
                DB::raw('ROUND(SUM(cv.comision_total_bs),2) AS total_bs')
            )
            ->where('cv.mes', $this->mes)
            ->where('cv.anio', $this->anio)
            ->groupBy(
                'cn.codigo', 'cn.ci', 'cn.nombres', 'cn.apellidos', 'comp.compania',
                'fp.nombre', 't.tienda', 'cn.ciudad', 'cr.nombres', 'cr.apellidos',
                'cn.banco', 'cn.cuenta', 'cn.telefono'
            )
            ->orderBy('t.tienda')
            ->orderBy('cn.apellidos')
            ->get();

        $data = [];
        $totUnd = 0; $totUsd = 0; $totBs = 0;

        foreach ($rows as $r) {
            $nombre = trim($r->apellidos . ' ' . $r->nombres);
            $ciFmt  = $r->ci ? number_format($r->ci, 0, ',', '.') : '';
            $ciVfmt = $r->ci ? 'V-' . number_format($r->ci, 0, ',', '.') : '';

            $data[] = [
                $nombre,
                $ciFmt,
                $r->codigo,
                $r->compania ?? '',
                $r->forma_pago ?? '',
                $r->tienda,
                $r->ciudad ?? '',
                trim($r->gerente),
                (int)$r->unidades,
                (float)$r->total_usd,
                (float)$r->total_bs,
                $r->banco ?? '',
                $r->cuenta ?? '',
                $ciVfmt,
                $r->telefono ?? '',
            ];

            $totUnd += (int)$r->unidades;
            $totUsd += (float)$r->total_usd;
            $totBs  += (float)$r->total_bs;
        }

        // Fila TOTAL
        $data[] = [
            'TOTAL GENERAL', '', '', '', '', '', '', '',
            $totUnd, round($totUsd, 2), round($totBs, 2), '', '', '', '',
        ];
        $this->totalRowIndex = count($data) + 1; // +1 por el header

        return $data;
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:O1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2C3E50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                // Formato numérico: UND (col I), Total $ (J), Total Bs (K)
                $sheet->getStyle('I2:I' . $highestRow)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('J2:K' . $highestRow)->getNumberFormat()->setFormatCode('#,##0.00');

                // Fila total
                if ($this->totalRowIndex) {
                    $sheet->getStyle('A' . $this->totalRowIndex . ':O' . $this->totalRowIndex)->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D5DBDB']],
                    ]);
                }
            },
        ];
    }
}
