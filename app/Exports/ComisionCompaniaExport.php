<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use App\Http\Controllers\ComisionCompaniaController;

class ComisionCompaniaExport implements WithMultipleSheets
{
    private $mes;
    private $anio;
    private $meses = [1=>'ENERO',2=>'FEBRERO',3=>'MARZO',4=>'ABRIL',5=>'MAYO',6=>'JUNIO',7=>'JULIO',8=>'AGOSTO',9=>'SEPTIEMBRE',10=>'OCTUBRE',11=>'NOVIEMBRE',12=>'DICIEMBRE'];

    public function __construct($mes, $anio)
    {
        $this->mes = (int)$mes;
        $this->anio = (int)$anio;
    }

    public function sheets(): array
    {
        $ctrl = new ComisionCompaniaController;
        $rows = $ctrl->consulta($this->mes, $this->anio);

        // Agrupar
        $estructura = ['TF' => [], 'IM' => []];
        foreach ($rows as $r) {
            $mer  = $r->mercado;
            $comp = $r->nombre_compania ?? '(Sin compañía)';
            if (!isset($estructura[$mer][$comp])) {
                $estructura[$mer][$comp] = ['marcas' => [], 'tot_und'=>0, 'tot_usd'=>0, 'tot_com'=>0];
            }
            $estructura[$mer][$comp]['marcas'][] = [
                'marca'    => $r->marca ?? '(Sin marca)',
                'unidades' => (int)$r->unidades,
                'dolares'  => (float)$r->dolares,
                'comision' => (float)$r->comision,
            ];
            $estructura[$mer][$comp]['tot_und'] += (int)$r->unidades;
            $estructura[$mer][$comp]['tot_usd'] += (float)$r->dolares;
            $estructura[$mer][$comp]['tot_com'] += (float)$r->comision;
        }

        $titulo = 'COMISIONES ';
        $periodo = ' ' . $this->meses[$this->mes] . ' ' . $this->anio;

        return [
            new ComisionCompaniaSheet('TF', $estructura['TF'], $titulo . 'TIERRA FIRME' . $periodo),
            new ComisionCompaniaSheet('IM', $estructura['IM'], $titulo . 'ISLA DE MARGARITA' . $periodo),
        ];
    }
}

class ComisionCompaniaSheet implements FromArray, WithTitle, ShouldAutoSize, WithStyles, WithEvents
{
    private $codigo; // 'TF' o 'IM'
    private $companias;
    private $titulo;

    // Guardamos los índices de filas que son "TOTAL <compañía>" y "TOTAL <mercado>" para darles formato
    public $filasTotalCompania = [];
    public $filaTotalMercado = null;

    public function __construct($codigo, $companias, $titulo)
    {
        $this->codigo = $codigo;
        $this->companias = $companias;
        $this->titulo = $titulo;
    }

    public function title(): string
    {
        return $this->codigo;
    }

    public function array(): array
    {
        $rows = [];
        // Fila 1: título grande
        $rows[] = [$this->titulo, '', '', ''];
        $rows[] = ['', '', '', '']; // espaciador

        $totGenUnd = 0; $totGenUsd = 0; $totGenCom = 0;
        $filaActual = 3; // arranca después del título + espaciador

        foreach ($this->companias as $compania => $data) {
            // Header del bloque
            $rows[] = ['MARCA', 'UNIDADES', '$ VENDIDOS', 'COMISIÓN'];
            $filaActual++;

            foreach ($data['marcas'] as $m) {
                $rows[] = [$m['marca'], $m['unidades'], $m['dolares'], $m['comision']];
                $filaActual++;
            }

            // Fila TOTAL compañía
            $rows[] = ['TOTAL ' . $compania, $data['tot_und'], round($data['tot_usd'], 2), round($data['tot_com'], 2)];
            $this->filasTotalCompania[] = $filaActual;
            $filaActual++;

            // Espaciador entre compañías
            $rows[] = ['', '', '', ''];
            $filaActual++;

            $totGenUnd += $data['tot_und'];
            $totGenUsd += $data['tot_usd'];
            $totGenCom += $data['tot_com'];
        }

        // TOTAL MERCADO al final
        $nombreMercado = ($this->codigo === 'TF') ? 'TIERRA FIRME' : 'ISLA DE MARGARITA';
        $rows[] = ['TOTAL ' . $nombreMercado, $totGenUnd, round($totGenUsd, 2), round($totGenCom, 2)];
        $this->filaTotalMercado = $filaActual;

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        // Título grande
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                // Recorrer cada fila buscando los headers 'MARCA' para darles estilo
                for ($row = 3; $row <= $highestRow; $row++) {
                    $celdaA = trim((string)$sheet->getCell('A' . $row)->getValue());
                    if ($celdaA === 'MARCA') {
                        $sheet->getStyle('A'.$row.':D'.$row)->applyFromArray([
                            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2C3E50']],
                            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                        ]);
                    }
                    if (strpos($celdaA, 'TOTAL ') === 0) {
                        $sheet->getStyle('A'.$row.':D'.$row)->applyFromArray([
                            'font' => ['bold' => true],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D5DBDB']],
                        ]);
                    }
                }

                // Total general del mercado (última fila) con color distintivo
                if ($this->filaTotalMercado) {
                    $sheet->getStyle('A'.$this->filaTotalMercado.':D'.$this->filaTotalMercado)->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                    ]);
                }

                // Formato numérico
                $sheet->getStyle('B3:B' . $highestRow)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('C3:D' . $highestRow)->getNumberFormat()->setFormatCode('#,##0.00');
            },
        ];
    }
}
