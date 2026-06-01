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

class CoberturaGRDetalleExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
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
        return 'Detalle ' . $this->meses[$this->mes] . ' ' . $this->anio;
    }

    public function headings(): array
    {
        $h = ['GTE. REGIONAL', 'REGION', 'COD. TIENDA', 'TIENDA'];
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

        $tiendas = DB::table('so_tiendas AS t')
            ->select('t.id', 't.codigo', 't.tienda',
                     DB::raw("CONCAT(IFNULL(cr.nombres,''),' ',IFNULL(cr.apellidos,'')) AS gerente"),
                     'r.region')
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 't.id_coor_reg')
            ->leftJoin('so_regiones AS r', 'r.id', '=', 'cr.region')
            ->where(function ($q) use ($mes, $anio) {
                $q->whereExists(function ($sub) use ($mes, $anio) {
                    $sub->select(DB::raw(1))->from('so_cuota_tienda')->whereColumn('id_tienda','t.id')->where('mes',$mes)->where('anio',$anio);
                })->orWhereExists(function ($sub) use ($mes, $anio) {
                    $sub->select(DB::raw(1))->from('so_sellout')->whereColumn('cod_tienda','t.codigo')->whereYear('fecha',$anio)->whereMonth('fecha',$mes);
                });
            })
            ->orderBy('gerente')->orderBy('t.tienda')
            ->get();

        $cuotas = DB::table('so_cuota_tienda')->where('mes',$mes)->where('anio',$anio)->get()->keyBy(fn($r)=>$r->id_tienda.'|'.$r->id_categoria_gr);

        $ventas = DB::table('so_sellout AS so')
            ->select('t.id AS id_tienda', 'cgm.id_categoria_gr', DB::raw('SUM(so.und_vendidas) AS unds'))
            ->join('so_products AS p', 'p.id', '=', 'so.id_producto')
            ->join('so_linea AS l', 'l.id', '=', 'p.id_linea')
            ->join('so_marca AS m', 'm.id', '=', 'l.id_marca')
            ->join('so_tiendas AS t', 't.codigo', '=', 'so.cod_tienda')
            ->join('so_categoria_gr_marca AS cgm', 'cgm.id_marca', '=', 'm.id')
            ->whereYear('so.fecha',$anio)->whereMonth('so.fecha',$mes)
            ->groupBy('t.id', 'cgm.id_categoria_gr')
            ->get()->keyBy(fn($r)=>$r->id_tienda.'|'.$r->id_categoria_gr);

        $filas = [];
        $totalesCol = []; // por categoría
        foreach ($this->categorias as $c) {
            $totalesCol[$c->id] = ['cuota' => 0, 'ventas' => 0];
        }
        $totalGeneralCuota = 0; $totalGeneralVentas = 0;

        foreach ($tiendas as $t) {
            $row = [
                trim($t->gerente) ?: '(Sin gerente)',
                $t->region ?? '',
                $t->codigo,
                $t->tienda,
            ];
            $totalCuotaFila = 0; $totalVentasFila = 0;
            $tieneAlgo = false;

            foreach ($this->categorias as $c) {
                $k = $t->id . '|' . $c->id;
                $cuota   = isset($cuotas[$k]) ? (int)$cuotas[$k]->cuota_und : 0;
                $vendido = isset($ventas[$k]) ? (int)$ventas[$k]->unds : 0;
                $cob = $cuota > 0 ? round(($vendido / $cuota) * 100, 2) . '%' : ($vendido > 0 ? '-' : '0%');

                $row[] = $cuota;
                $row[] = $vendido;
                $row[] = $cob;

                $totalCuotaFila += $cuota;
                $totalVentasFila += $vendido;
                $totalesCol[$c->id]['cuota'] += $cuota;
                $totalesCol[$c->id]['ventas'] += $vendido;
                if ($cuota > 0 || $vendido > 0) $tieneAlgo = true;
            }

            if (!$tieneAlgo) continue;

            $totAlc = $totalCuotaFila > 0 ? round(($totalVentasFila / $totalCuotaFila) * 100, 2) . '%' : '0%';
            $row[] = $totalCuotaFila;
            $row[] = $totalVentasFila;
            $row[] = $totAlc;
            $filas[] = $row;

            $totalGeneralCuota += $totalCuotaFila;
            $totalGeneralVentas += $totalVentasFila;
        }

        // Fila TOTAL
        $totalRow = ['TOTAL', '', '', ''];
        foreach ($this->categorias as $c) {
            $cuota = $totalesCol[$c->id]['cuota'];
            $vts   = $totalesCol[$c->id]['ventas'];
            $cob   = $cuota > 0 ? round(($vts / $cuota) * 100, 2) . '%' : '0%';
            $totalRow[] = $cuota;
            $totalRow[] = $vts;
            $totalRow[] = $cob;
        }
        $totalGenAlc = $totalGeneralCuota > 0 ? round(($totalGeneralVentas / $totalGeneralCuota) * 100, 2) . '%' : '0%';
        $totalRow[] = $totalGeneralCuota;
        $totalRow[] = $totalGeneralVentas;
        $totalRow[] = $totalGenAlc;
        $filas[] = $totalRow;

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
