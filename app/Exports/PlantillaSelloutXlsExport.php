<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use DB;

/**
 * Plantilla SellOut pre-llenada desde BD.
 *
 * Construye TODO el Excel en AfterSheet usando setCellValue (sin usar FromArray para datos)
 * para tener control total de la fila exacta donde va cada producto.
 */
class PlantillaSelloutXlsExport implements FromArray, WithTitle, WithEvents
{
    private $idTienda;
    private $idConsultor;
    private $mes;
    private $anio;
    private $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

    public function __construct(?int $idTienda, ?int $idConsultor, int $mes, int $anio)
    {
        $this->idTienda = $idTienda;
        $this->idConsultor = $idConsultor;
        $this->mes = $mes;
        $this->anio = $anio;
    }

    public function title(): string
    {
        return $this->meses[$this->mes] . ' ' . $this->anio . ' TF';
    }

    /**
     * Retornamos array vacío — el sheet se construye 100% en AfterSheet.
     * Sin FromArray, Maatwebsite no escribe nada automáticamente.
     */
    public function array(): array
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $tienda = $this->idTienda ? DB::table('so_tiendas')->where('id', $this->idTienda)->first() : null;
                $consultor = $this->idConsultor ? DB::table('so_consultores')->where('id', $this->idConsultor)->first() : null;

                $productos = DB::table('so_products AS p')
                    ->select('p.cod_solomon', 'p.ref_prov', 'p.cod_mgta', 'p.cod_barra',
                             'm.marca', 'l.linea', 'p.producto', 'p.pvs', 'p.ml',
                             's.nombre AS segmento')
                    ->leftJoin('so_linea AS l', 'l.id', '=', 'p.id_linea')
                    ->leftJoin('so_marca AS m', 'm.id', '=', 'l.id_marca')
                    ->leftJoin('so_segmento AS s', 's.id', '=', 'p.id_segmento')
                    ->whereNotNull('m.marca')
                    ->orderBy('m.marca')->orderBy('l.linea')->orderBy('p.producto')
                    ->get();

                // Lista de segmentos disponibles para el dropdown de la col R
                $segmentosLista = DB::table('so_segmento')
                    ->where('activo', 1)
                    ->orderBy('nombre')
                    ->pluck('nombre')
                    ->toArray();
                $segmentosFormula = '"' . implode(',', $segmentosLista) . '"';

                // ────────────────────────────────────────────────────────
                // PRIMERO: escribir productos desde fila 17, tomando nota
                // de los rangos de cada marca para luego escribir subtotales.
                // ────────────────────────────────────────────────────────
                $row = 17;
                $marcaActual = null;
                $inicioMarca = 17;
                $rangosMarcas = []; // ['marca' => ['inicio' => 17, 'fin' => 95, 'subtotal' => 96]]

                foreach ($productos as $p) {
                    $marca = $p->marca;

                    // Si cambió la marca → escribir subtotal de la anterior
                    if ($marcaActual !== null && $marca !== $marcaActual) {
                        $finMarca = $row - 1;
                        $this->escribirSubtotal($sheet, $row, $marcaActual, $inicioMarca, $finMarca);
                        $rangosMarcas[$marcaActual] = ['inicio' => $inicioMarca, 'fin' => $finMarca, 'subtotal' => $row];
                        $row++;
                        $inicioMarca = $row;
                    }
                    $marcaActual = $marca;

                    // Escribir producto — códigos como TEXTO para evitar notación científica (8.43E+12)
                    $sheet->setCellValueExplicit("A{$row}", (string)($p->cod_solomon ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("B{$row}", (string)($p->ref_prov ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("C{$row}", (string)($p->cod_mgta ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("D{$row}", (string)($p->cod_barra ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValue("E{$row}", $p->marca ?? '');
                    $sheet->setCellValue("F{$row}", $p->linea ?? '');
                    $sheet->setCellValue("G{$row}", $p->producto ?? '');
                    if ($p->pvs)   $sheet->setCellValue("H{$row}", (float)$p->pvs);
                    if ($p->ml)    $sheet->setCellValue("I{$row}", $p->ml);
                    // Col J = Unidades Vendidas (llena la consultora)
                    $sheet->setCellValue("K{$row}", "=P{$row}*\$M\$15");
                    $sheet->setCellValue("L{$row}", "=O{$row}");
                    $sheet->setCellValue("M{$row}", "=L{$row}*J{$row}");
                    $sheet->setCellValue("N{$row}", "=M{$row}*\$M\$15");
                    if ($p->pvs) {
                        $sheet->setCellValue("O{$row}", "=H{$row}*0.02");
                        $sheet->setCellValue("P{$row}", "=J{$row}*H{$row}");
                    }
                    // Segmento: si ya tiene en BD se muestra, si no queda vacío.
                    // Para productos OLLE, además se agrega dropdown con la lista de segmentos.
                    if (!empty($p->segmento)) {
                        $sheet->setCellValue("R{$row}", $p->segmento);
                    }
                    if (stripos($p->marca ?? '', 'OLLE') !== false && !empty($segmentosLista)) {
                        $v = $sheet->getCell("R{$row}")->getDataValidation();
                        $v->setType(DataValidation::TYPE_LIST);
                        $v->setErrorStyle(DataValidation::STYLE_INFORMATION);
                        $v->setAllowBlank(true);
                        $v->setShowInputMessage(true);
                        $v->setShowErrorMessage(true);
                        $v->setShowDropDown(true);
                        $v->setPromptTitle('Segmento');
                        $v->setPrompt('Seleccione el segmento OLLE de la lista');
                        $v->setFormula1($segmentosFormula);
                    }

                    $row++;
                }

                // Subtotal de la última marca
                if ($marcaActual !== null) {
                    $finMarca = $row - 1;
                    $this->escribirSubtotal($sheet, $row, $marcaActual, $inicioMarca, $finMarca);
                    $rangosMarcas[$marcaActual] = ['inicio' => $inicioMarca, 'fin' => $finMarca, 'subtotal' => $row];
                    $row++;
                }

                // TOTAL GENERAL al final
                $filaTotal = $row;
                $sheet->setCellValue("G{$filaTotal}", 'TOTAL GENERAL');
                // Suma solo de las filas que son SUBTOTALES por marca (no de productos individuales)
                $sumaJ = $sumaK = $sumaM = $sumaN = $sumaP = [];
                foreach ($rangosMarcas as $r) {
                    $sumaJ[] = "J{$r['subtotal']}";
                    $sumaK[] = "K{$r['subtotal']}";
                    $sumaM[] = "M{$r['subtotal']}";
                    $sumaN[] = "N{$r['subtotal']}";
                    $sumaP[] = "P{$r['subtotal']}";
                }
                if (!empty($sumaJ)) {
                    $sheet->setCellValue("J{$filaTotal}", '=' . implode('+', $sumaJ));
                    $sheet->setCellValue("K{$filaTotal}", '=' . implode('+', $sumaK));
                    $sheet->setCellValue("M{$filaTotal}", '=' . implode('+', $sumaM));
                    $sheet->setCellValue("N{$filaTotal}", '=' . implode('+', $sumaN));
                    $sheet->setCellValue("P{$filaTotal}", '=' . implode('+', $sumaP));
                }

                // ────────────────────────────────────────────────────────
                // METADATA (filas 1-15)
                // ────────────────────────────────────────────────────────
                $sheet->setCellValue('D5', 'REPORTE UNIDADES VENDIDAS CONSULTORES');
                $sheet->mergeCells('D5:G5');
                $sheet->getStyle('D5')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->setCellValue('I5', 'RESUMEN');
                $sheet->mergeCells('I5:M5');
                $sheet->getStyle('I5')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->setCellValue('K6', 'UNIDS');
                $sheet->setCellValue('L6', 'BS');
                $sheet->setCellValue('M6', '$');
                $sheet->getStyle('K6:M6')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9D9D9']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // Bloque tienda
                $sheet->setCellValue('A7', 'CODIGO TIENDA');
                $sheet->setCellValue('B7', 'NOMBRE TIENDA');
                $sheet->mergeCells('B7:D7');
                $sheet->setCellValue('A8', $tienda ? str_pad((string)$tienda->codigo, 6, '0', STR_PAD_LEFT) : '');
                $sheet->setCellValue('B8', $tienda ? $tienda->tienda : '');
                $sheet->mergeCells('B8:D8');
                $sheet->getStyle('A7:D7')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A8:D8')->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // Bloque fecha reporte
                $sheet->setCellValue('E7', 'FECHA REPORTE');
                $sheet->mergeCells('E7:G7');
                $sheet->setCellValue('E8', $this->meses[$this->mes] . ' ' . $this->anio);
                $sheet->mergeCells('E8:G8');
                $sheet->getStyle('E7:G7')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('E8:G8')->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // Sección TRANSACCIONES (E9:G12)
                $sheet->setCellValue('E9', 'TRANSACCIONES REALIZADAS EN EL MES');
                $sheet->mergeCells('E9:G9');
                $sheet->setCellValue('E10', 'No. CONSULTAS');
                $sheet->setCellValue('E11', 'CLIENTES NUEVOS');
                $sheet->setCellValue('E12', 'DIAS TRABAJADOS');
                $sheet->getStyle('E9')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('E10:G12')->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getStyle('E10:E12')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F2F2']],
                ]);

                // RESUMEN
                $sheet->setCellValue('I7', 'Cuota Mueble');
                $sheet->setCellValue('I8', 'Cuota Consultora(o)');
                $sheet->setCellValue('I9', 'TOTAL VENTA CONSULTORA (O)');
                $sheet->setCellValue('I10', 'Venta Año Ant.');
                $sheet->setCellValue('I11', '% Variación');
                $sheet->setCellValue('K9', "=J{$filaTotal}");
                $sheet->setCellValue('L9', "=K{$filaTotal}");
                $sheet->setCellValue('M9', "=P{$filaTotal}");
                $sheet->setCellValue('K11', '=IFERROR(K9/K10-1,0)');
                $sheet->setCellValue('L11', '=IFERROR(L9/L10-1,0)');
                $sheet->setCellValue('M11', '=IFERROR(M9/M10-1,0)');
                $sheet->getStyle('I7:I11')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F2F2']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getStyle('K7:M11')->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getStyle('K11:M11')->getNumberFormat()->setFormatCode('0.00%');

                // Bloque consultor
                $sheet->setCellValue('A10', 'CODIGO CONSULTOR');
                $sheet->setCellValue('B10', 'NOMBRE CONSULTOR');
                $sheet->mergeCells('B10:D10');
                $sheet->setCellValue('A11', $consultor ? $consultor->codigo : '');
                $sheet->setCellValue('B11', $consultor ? trim(($consultor->nombres ?? '') . ' ' . ($consultor->apellidos ?? '')) : '');
                $sheet->mergeCells('B11:D11');
                $sheet->setCellValue('A12', 'Cédula de Identidad');
                $sheet->setCellValue('B12', $consultor ? $consultor->ci : '');
                $sheet->mergeCells('B12:D12');
                $sheet->getStyle('A10:D10')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A11:D11')->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getStyle('A12:D12')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F2F2']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // TOTAL BONO A PAGAR (I13:M13)
                $sheet->setCellValue('I13', 'TOTAL BONO A PAGAR');
                $sheet->setCellValue('K12', '$');
                $sheet->setCellValue('L12', 'BS');
                $sheet->setCellValue('K13', "=M{$filaTotal}");
                $sheet->setCellValue('L13', '=K13*M15');
                $sheet->getStyle('I13:M13')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getStyle('K12:L12')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9D9D9']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                // Tasa
                $sheet->setCellValue('N14', 'Tasa');
                $sheet->setCellValue('M15', 0.02);
                $sheet->getStyle('N14')->getFont()->setBold(true);
                $sheet->getStyle('M15')->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // SEGMENTOS label
                $sheet->setCellValue('R7', 'SEGMENTOS');
                $sheet->getStyle('R7')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                // ────────────────────────────────────────────────────────
                // HEADER DE TABLA (fila 16, fondo NEGRO)
                // ────────────────────────────────────────────────────────
                $headers = ['Cod. Solomon','Ref Prov','Cod. Solomon MGTA','Cod. Barra','Marca','Linea','Nombre del Producto','P.V.S.','Ml','Unidades Vendidas','Bs Vendidos','Valor x Unids $','Total a Pagar $','Monto equivalente en Bs','2%, 3% y 6%','$ Vendidos','Inventario','SEGMENTO'];
                $cols = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R'];
                foreach ($headers as $i => $h) {
                    $sheet->setCellValue($cols[$i] . '16', $h);
                }
                $sheet->getStyle('A16:R16')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
                ]);
                $sheet->getRowDimension(16)->setRowHeight(35);

                // ────────────────────────────────────────────────────────
                // ESTILOS DE FILAS DE SUBTOTAL Y TOTAL GENERAL
                // ────────────────────────────────────────────────────────
                foreach ($rangosMarcas as $r) {
                    $sheet->getStyle('A' . $r['subtotal'] . ':R' . $r['subtotal'])->applyFromArray([
                        'font' => ['bold' => true, 'size' => 10],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    ]);
                }
                $sheet->getStyle("A{$filaTotal}:R{$filaTotal}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // Estilo cuerpo de productos (bordes finos)
                $sheet->getStyle("A17:R{$filaTotal}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
                    'font' => ['size' => 9],
                ]);

                // Forzar formato TEXTO en columnas de códigos (A:D) para que no se interpreten como números
                $sheet->getStyle("A17:D{$filaTotal}")->getNumberFormat()->setFormatCode('@');

                // Anchos de columna
                $widths = ['A'=>13,'B'=>11,'C'=>14,'D'=>14,'E'=>22,'F'=>15,'G'=>40,'H'=>9,'I'=>8,'J'=>10,'K'=>12,'L'=>12,'M'=>13,'N'=>14,'O'=>12,'P'=>12,'Q'=>11,'R'=>18];
                foreach ($widths as $col => $w) {
                    $sheet->getColumnDimension($col)->setWidth($w);
                }

                $sheet->freezePane('A17');
            },
        ];
    }

    private function escribirSubtotal($sheet, int $row, string $marca, int $inicio, int $fin): void
    {
        $sheet->setCellValue("G{$row}", 'TOTAL ' . $marca);
        $sheet->setCellValue("J{$row}", "=SUM(J{$inicio}:J{$fin})");
        $sheet->setCellValue("K{$row}", "=SUM(K{$inicio}:K{$fin})");
        $sheet->setCellValue("M{$row}", "=SUM(M{$inicio}:M{$fin})");
        $sheet->setCellValue("N{$row}", "=SUM(N{$inicio}:N{$fin})");
        $sheet->setCellValue("P{$row}", "=SUM(P{$inicio}:P{$fin})");
    }
}
