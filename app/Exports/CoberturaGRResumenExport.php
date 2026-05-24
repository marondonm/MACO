<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use DB;

class CoberturaGRResumenExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    private $mes;
    private $anio;
    private $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

    public function __construct($mes, $anio)
    {
        $this->mes = (int)$mes;
        $this->anio = (int)$anio;
    }

    public function title(): string
    {
        return 'Cobertura ' . $this->meses[$this->mes] . ' ' . $this->anio;
    }

    public function headings(): array
    {
        $periodo = strtoupper($this->meses[$this->mes]) . ' ' . $this->anio;
        return [
            'GTE. REGIONAL',
            'CUOTA ' . $periodo,
            'COBERTURA ' . $periodo,
            'ALCANCE (%)',
        ];
    }

    public function array(): array
    {
        $cuotas = DB::table('so_cuota_tienda AS q')
            ->select('cr.id AS id_gerente',
                     DB::raw("CONCAT(cr.nombres,' ',cr.apellidos) AS gerente"),
                     DB::raw('SUM(q.cuota_und) AS cuota'))
            ->join('so_tiendas AS t', 't.id', '=', 'q.id_tienda')
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 't.id_coor_reg')
            ->where('q.mes', $this->mes)
            ->where('q.anio', $this->anio)
            ->groupBy('cr.id', 'cr.nombres', 'cr.apellidos')
            ->get()
            ->keyBy('id_gerente');

        $coberturas = DB::table('so_sellout AS so')
            ->select('cr.id AS id_gerente',
                     DB::raw('SUM(so.und_vendidas) AS cobertura'))
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 't.id_coor_reg')
            ->whereYear('so.fecha', $this->anio)
            ->whereMonth('so.fecha', $this->mes)
            ->groupBy('cr.id')
            ->get()
            ->keyBy('id_gerente');

        $idsGerentes = collect($cuotas->keys())->merge($coberturas->keys())->unique()->values();
        $filas = [];
        $totalC = 0; $totalCob = 0;
        foreach ($idsGerentes as $id) {
            $cuota = isset($cuotas[$id]) ? (int)$cuotas[$id]->cuota : 0;
            $cob   = isset($coberturas[$id]) ? (int)$coberturas[$id]->cobertura : 0;
            $gerente = trim($cuotas[$id]->gerente ?? $coberturas[$id]->gerente ?? '(Sin gerente)');
            $alc = $cuota > 0 ? round(($cob / $cuota) * 100, 2) : 0;
            $filas[] = [$gerente, $cuota, $cob, $alc . '%'];
            $totalC += $cuota;
            $totalCob += $cob;
        }
        usort($filas, fn($a,$b) => strcmp($a[0], $b[0]));

        $totalAlc = $totalC > 0 ? round(($totalCob / $totalC) * 100, 2) : 0;
        $filas[] = ['TOTAL', $totalC, $totalCob, $totalAlc . '%'];

        return $filas;
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2C3E50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle('A' . $highestRow . ':' . $lastCol . $highestRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'BDC3C7']],
        ]);
        return [];
    }
}
