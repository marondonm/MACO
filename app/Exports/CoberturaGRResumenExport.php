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

/**
 * Resumen de cobertura por Gerente Regional, desglosado por categoría.
 * Una fila por gerente: Cuota/Ventas/% por cada categoría + total.
 */
class CoberturaGRResumenExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    private $mes;
    private $anio;
    private $categorias;
    private $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

    public function __construct($mes, $anio)
    {
        $this->mes = (int)$mes;
        $this->anio = (int)$anio;
        $this->categorias = DB::table('so_categoria_gr')->where('activo', 1)->orderBy('orden')->orderBy('nombre')->get();
    }

    public function title(): string
    {
        return 'Resumen ' . $this->meses[$this->mes] . ' ' . $this->anio;
    }

    public function headings(): array
    {
        $h = ['GTE. REGIONAL'];
        foreach ($this->categorias as $c) {
            $h[] = $c->nombre . ' - CUOTA';
            $h[] = $c->nombre . ' - VENTAS';
            $h[] = $c->nombre . ' - % COB.';
        }
        $h[] = 'TOTAL CUOTA';
        $h[] = 'TOTAL VENTAS';
        $h[] = 'TOTAL % COB.';
        return $h;
    }

    public function array(): array
    {
        $mes = $this->mes;
        $anio = $this->anio;

        $cuotas = DB::table('so_cuota_tienda AS q')
            ->select('t.id_coor_reg AS id_gerente', 'q.id_categoria_gr', DB::raw('SUM(q.cuota_und) AS cuota'))
            ->join('so_tiendas AS t', 't.id', '=', 'q.id_tienda')
            ->where('q.mes', $mes)->where('q.anio', $anio)
            ->groupBy('t.id_coor_reg', 'q.id_categoria_gr')
            ->get()->keyBy(fn($r) => $r->id_gerente . '|' . $r->id_categoria_gr);

        $ventas = DB::table('so_sellout AS so')
            ->select('t.id_coor_reg AS id_gerente', 'cgm.id_categoria_gr', DB::raw('SUM(so.und_vendidas) AS unds'))
            ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
            ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
            ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->join('so_categoria_gr_marca AS cgm', 'cgm.id_marca', '=', 'm.id')
            ->whereYear('so.fecha', $anio)->whereMonth('so.fecha', $mes)
            ->groupBy('t.id_coor_reg', 'cgm.id_categoria_gr')
            ->get()->keyBy(fn($r) => $r->id_gerente . '|' . $r->id_categoria_gr);

        $gerentes = DB::table('so_coordreg AS cr')
            ->select('cr.id', DB::raw("CONCAT(cr.nombres,' ',cr.apellidos) AS gerente"))
            ->where(function ($q) use ($mes, $anio) {
                $q->whereExists(function ($sub) use ($mes, $anio) {
                    $sub->select(DB::raw(1))->from('so_cuota_tienda AS q2')
                        ->join('so_tiendas AS t2', 't2.id', '=', 'q2.id_tienda')
                        ->whereColumn('t2.id_coor_reg', 'cr.id')->where('q2.mes', $mes)->where('q2.anio', $anio);
                })->orWhereExists(function ($sub) use ($mes, $anio) {
                    $sub->select(DB::raw(1))->from('so_sellout AS so2')
                        ->join('so_tiendas AS t3', 't3.codigo', '=', 'so2.cod_tienda')
                        ->whereColumn('t3.id_coor_reg', 'cr.id')->whereYear('so2.fecha', $anio)->whereMonth('so2.fecha', $mes);
                });
            })
            ->orderBy('gerente')->get();

        $filas = [];
        $totCol = [];
        foreach ($this->categorias as $c) { $totCol[$c->id] = ['cuota' => 0, 'ventas' => 0]; }
        $totGenCuota = 0; $totGenVentas = 0;

        foreach ($gerentes as $g) {
            $row = [trim($g->gerente)];
            $totalCuota = 0; $totalVentas = 0;
            foreach ($this->categorias as $c) {
                $k = $g->id . '|' . $c->id;
                $cuota = isset($cuotas[$k]) ? (int)$cuotas[$k]->cuota : 0;
                $vend  = isset($ventas[$k]) ? (int)$ventas[$k]->unds : 0;
                $cob = $cuota > 0 ? round(($vend / $cuota) * 100, 1) . '%' : ($vend > 0 ? '-' : '0%');
                $row[] = $cuota;
                $row[] = $vend;
                $row[] = $cob;
                $totalCuota += $cuota;
                $totalVentas += $vend;
                $totCol[$c->id]['cuota'] += $cuota;
                $totCol[$c->id]['ventas'] += $vend;
            }
            $row[] = $totalCuota;
            $row[] = $totalVentas;
            $row[] = $totalCuota > 0 ? round(($totalVentas / $totalCuota) * 100, 1) . '%' : '0%';
            $filas[] = $row;
            $totGenCuota += $totalCuota;
            $totGenVentas += $totalVentas;
        }

        // Fila TOTAL
        $totalRow = ['TOTAL'];
        foreach ($this->categorias as $c) {
            $cuota = $totCol[$c->id]['cuota'];
            $vts   = $totCol[$c->id]['ventas'];
            $totalRow[] = $cuota;
            $totalRow[] = $vts;
            $totalRow[] = $cuota > 0 ? round(($vts / $cuota) * 100, 1) . '%' : '0%';
        }
        $totalRow[] = $totGenCuota;
        $totalRow[] = $totGenVentas;
        $totalRow[] = $totGenCuota > 0 ? round(($totGenVentas / $totGenCuota) * 100, 1) . '%' : '0%';
        $filas[] = $totalRow;

        return $filas;
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2C3E50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle('A' . $highestRow . ':' . $lastCol . $highestRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'BDC3C7']],
        ]);
        return [];
    }
}
