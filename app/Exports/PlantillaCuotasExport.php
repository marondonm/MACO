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

class PlantillaCuotasExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    private $categorias;

    public function __construct()
    {
        $this->categorias = DB::table('so_categoria_gr')
            ->where('activo', 1)
            ->orderBy('nombre')
            ->pluck('nombre')
            ->toArray();
    }

    public function title(): string
    {
        return 'Cuotas';
    }

    public function headings(): array
    {
        return array_merge(
            ['CODIGO_TIENDA', 'TIENDA', 'GERENTE_REGIONAL'],
            $this->categorias
        );
    }

    public function collection()
    {
        $tiendas = DB::table('so_tiendas AS t')
            ->select('t.codigo', 't.tienda', 'cr.nombres AS cr_nom', 'cr.apellidos AS cr_ape')
            ->leftJoin('so_coordreg AS cr', 'cr.id', '=', 't.id_coor_reg')
            ->orderBy('t.tienda')
            ->get();

        $rows = [];
        $blankCats = array_fill(0, count($this->categorias), '');

        foreach ($tiendas as $t) {
            $gerente = trim(($t->cr_nom ?? '') . ' ' . ($t->cr_ape ?? ''));
            $row = [
                $t->codigo,
                $t->tienda,
                $gerente,
            ];
            $rows[] = array_merge($row, $blankCats);
        }

        return collect($rows);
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
