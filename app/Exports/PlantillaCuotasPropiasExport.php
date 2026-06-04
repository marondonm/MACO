<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Carbon\Carbon;
use DB;

/**
 * Plantilla simple para cargar cuotas OLLE de TIENDAS PROPIAS (cadena GLAM/ECLAT).
 *
 * A diferencia del formato bloqueado (PlantillaCuotasExport) que tiene 9 categorías
 * con bloques merged, ésta es una plantilla simple con 3 columnas: código, tienda, cuota OLLE.
 *
 * La gerente de tiendas propias solo llena la columna Cuota OLLE.
 */
class PlantillaCuotasPropiasExport implements FromArray, WithHeadings, WithTitle, WithEvents
{
    private $mes;
    private $anio;
    private $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

    const ID_CADENA_PROPIAS = 6;

    public function __construct(int $mes, int $anio)
    {
        $this->mes = $mes;
        $this->anio = $anio;
    }

    public function title(): string
    {
        return 'Cuotas Propias ' . $this->meses[$this->mes] . ' ' . $this->anio;
    }

    public function headings(): array
    {
        return [
            'CODIGO',
            'TIENDA',
            'Cuota OLLE ' . $this->meses[$this->mes] . ' ' . $this->anio,
        ];
    }

    public function array(): array
    {
        // Cargar cuotas existentes para este mes/año (si la gerente ya cargó antes, se pre-llena)
        $idCategoriaOlle = DB::table('so_categoria_gr')->where('nombre', 'OLLE')->value('id');
        $cuotasExistentes = DB::table('so_cuota_tienda')
            ->where('mes', $this->mes)
            ->where('anio', $this->anio)
            ->where('id_categoria_gr', $idCategoriaOlle)
            ->get()
            ->keyBy('id_tienda');

        $tiendas = DB::table('so_tiendas')
            ->where('id_cadena', self::ID_CADENA_PROPIAS)
            ->orderBy('tienda')
            ->select('id', 'codigo', 'tienda')
            ->get();

        $rows = [];
        foreach ($tiendas as $t) {
            $cuotaActual = isset($cuotasExistentes[$t->id]) ? (int)$cuotasExistentes[$t->id]->cuota_und : '';
            $rows[] = [
                str_pad((string)$t->codigo, 6, '0', STR_PAD_LEFT),
                $t->tienda,
                $cuotaActual,
            ];
        }
        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                // Header con fondo negro
                $sheet->getStyle('A1:C1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(35);

                // Cuerpo con bordes
                if ($highestRow >= 2) {
                    $sheet->getStyle("A2:C{$highestRow}")->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
                        'font' => ['size' => 10],
                    ]);
                    // Columna A (código) como texto para conservar ceros a la izquierda
                    $sheet->getStyle("A2:A{$highestRow}")->getNumberFormat()->setFormatCode('@');
                    // Forzar tipo string en cada celda de código
                    for ($r = 2; $r <= $highestRow; $r++) {
                        $val = (string)$sheet->getCell("A{$r}")->getValue();
                        $sheet->setCellValueExplicit("A{$r}", $val, DataType::TYPE_STRING);
                    }
                    // Columna C (cuota) centrada
                    $sheet->getStyle("C2:C{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Anchos
                $sheet->getColumnDimension('A')->setWidth(12);
                $sheet->getColumnDimension('B')->setWidth(40);
                $sheet->getColumnDimension('C')->setWidth(25);

                $sheet->freezePane('A2');
            },
        ];
    }
}
