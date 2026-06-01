<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Carbon\Carbon;
use DB;

/**
 * Plantilla de cuotas con el formato bloqueado que usa la gerente:
 *   R2: headers de CATEGORÍA en celdas combinadas (6 columnas cada una)
 *   R3: sub-headers por categoría (Ventas mes anterior, Inventario, Cuota mes, Ventas mes, %Var, %Cob)
 *   R4+: una fila por tienda con A=Gerente, B=Ciudad, C=Código, D=Tienda
 *
 * Cada categoría ocupa 7 columnas (6 de datos + 1 separador vacío).
 * Genera una hoja por coordinador regional.
 */
class PlantillaCuotasExport implements WithMultipleSheets
{
    private $mes;
    private $anio;

    public function __construct($mes = null, $anio = null)
    {
        $hoy = Carbon::now();
        $this->mes  = $mes ?: $hoy->month;
        $this->anio = $anio ?: $hoy->year;
    }

    public function sheets(): array
    {
        $sheets = [];

        // Coordinadores que tengan tiendas asignadas
        $coords = DB::table('so_coordreg AS cr')
            ->select('cr.id', DB::raw("CONCAT(cr.nombres,' ',cr.apellidos) AS nombre"))
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('so_tiendas')->whereColumn('id_coor_reg', 'cr.id');
            })
            ->orderBy('nombre')
            ->get();

        foreach ($coords as $cr) {
            $tiendas = DB::table('so_tiendas AS t')
                ->select('t.id', 't.codigo', 't.tienda', 'r.region AS region_nom')
                ->leftJoin('so_regiones AS r', 'r.id', '=', 't.id_region')
                ->where('t.id_coor_reg', $cr->id)
                ->orderBy('t.tienda')
                ->get();
            if ($tiendas->isEmpty()) continue;

            $sheets[] = new PlantillaCuotasSheet(
                $this->limpiarTitulo($cr->nombre),
                $tiendas,
                $this->mes,
                $this->anio
            );
        }

        // Hoja para tiendas sin coordinador asignado
        $sinAsignar = DB::table('so_tiendas AS t')
            ->select('t.id', 't.codigo', 't.tienda', 'r.region AS region_nom')
            ->leftJoin('so_regiones AS r', 'r.id', '=', 't.id_region')
            ->whereNull('t.id_coor_reg')
            ->orderBy('t.tienda')
            ->get();
        if ($sinAsignar->isNotEmpty()) {
            $sheets[] = new PlantillaCuotasSheet('Sin coordinador', $sinAsignar, $this->mes, $this->anio);
        }

        return $sheets;
    }

    private function limpiarTitulo(string $titulo): string
    {
        // Excel: máximo 31 chars, sin caracteres reservados \ / ? * [ ]
        $titulo = preg_replace('/[\\\\\/\?\*\[\]]/', '', $titulo);
        return mb_substr(trim($titulo), 0, 31);
    }
}

/**
 * Una hoja de la plantilla con el formato bloqueado.
 */
class PlantillaCuotasSheet implements FromArray, WithTitle, WithEvents
{
    private $titulo;
    private $tiendas;
    private $mes;
    private $anio;
    private $categorias;
    private $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];

    // Cada categoría ocupa 7 columnas; arranca en col F (índice 6)
    const COL_INICIO_CATEGORIAS = 6;
    const COLS_POR_CATEGORIA = 7;

    public function __construct(string $titulo, $tiendas, int $mes, int $anio)
    {
        $this->titulo = $titulo;
        $this->tiendas = $tiendas;
        $this->mes  = $mes;
        $this->anio = $anio;
        $this->categorias = DB::table('so_categoria_gr')
            ->select('id', 'nombre')
            ->where('activo', 1)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();
    }

    public function title(): string
    {
        return $this->titulo;
    }

    public function array(): array
    {
        // R1 vacía
        $rows = [[]];

        // R2: headers de categorías (poblamos solo la primera celda de cada bloque)
        $r2 = array_fill(0, self::COL_INICIO_CATEGORIAS - 1, '');
        foreach ($this->categorias as $idx => $cat) {
            $colInicio = self::COL_INICIO_CATEGORIAS + ($idx * self::COLS_POR_CATEGORIA) - 1;
            while (count($r2) < $colInicio) $r2[] = '';
            $r2[] = $cat->nombre;
            for ($k = 0; $k < self::COLS_POR_CATEGORIA - 1; $k++) $r2[] = '';
        }
        $rows[] = $r2;

        // R3: sub-headers
        list($mesPrevio, $anioPrevio) = $this->mesAnterior($this->mes, $this->anio);
        $sub = [
            'Gerente Regional', 'Ciudad', 'Código de cliente', 'Tienda', '',
        ];
        foreach ($this->categorias as $idx => $cat) {
            $sub[] = "Ventas {$this->meses[$mesPrevio]} {$anioPrevio}";
            $sub[] = "Inventario al cierre de {$this->meses[$mesPrevio]} {$anioPrevio}";
            $sub[] = "Cuota {$this->meses[$this->mes]} {$this->anio}";
            $sub[] = "Ventas {$this->meses[$this->mes]} {$this->anio}";
            $sub[] = "% de variación {$this->meses[$this->mes]} {$this->anio} Vs. {$this->meses[$mesPrevio]}";
            $sub[] = "% Cobertura de Cuota";
            $sub[] = ''; // separador
        }
        $rows[] = $sub;

        // R4+: filas de tiendas (vacías en las cuotas; la gerente las llena)
        foreach ($this->tiendas as $t) {
            $fila = [
                $this->titulo,                          // A: Gerente Regional
                $t->region_nom ?? '',                   // B: Ciudad/Región
                str_pad((string)$t->codigo, 6, '0', STR_PAD_LEFT), // C: Código con padding 000XXX
                $t->tienda,                             // D: Nombre tienda
                '',                                     // E: separador
            ];
            // Por cada categoría, 7 columnas vacías
            for ($i = 0; $i < count($this->categorias); $i++) {
                for ($k = 0; $k < self::COLS_POR_CATEGORIA; $k++) {
                    $fila[] = '';
                }
            }
            $rows[] = $fila;
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // 1. Combinar celdas de R2 (header de categoría ocupa 6 columnas)
                foreach ($this->categorias as $idx => $cat) {
                    $colInicio = self::COL_INICIO_CATEGORIAS + ($idx * self::COLS_POR_CATEGORIA);
                    $colFin    = $colInicio + 5; // 6 columnas
                    $cInicio = Coordinate::stringFromColumnIndex($colInicio);
                    $cFin    = Coordinate::stringFromColumnIndex($colFin);
                    $sheet->mergeCells($cInicio . '2:' . $cFin . '2');
                    $sheet->getStyle($cInicio . '2:' . $cFin . '2')->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    ]);
                }

                // 2. Estilo R3 (sub-headers): fondo gris, texto pequeño
                $sheet->getStyle('A3:' . $sheet->getHighestColumn() . '3')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 9],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(40);

                // 3. Estilo cuerpo (tiendas): bordes finos
                $highestRow = $sheet->getHighestRow();
                if ($highestRow >= 4) {
                    $sheet->getStyle('A4:' . $sheet->getHighestColumn() . $highestRow)->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
                        'font' => ['size' => 10],
                    ]);
                    // Centrar columnas numéricas
                    $sheet->getStyle('A4:E' . $highestRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                }

                // 4. Anchos de columna
                $sheet->getColumnDimension('A')->setWidth(22); // Gerente
                $sheet->getColumnDimension('B')->setWidth(14); // Ciudad
                $sheet->getColumnDimension('C')->setWidth(14); // Código
                $sheet->getColumnDimension('D')->setWidth(35); // Tienda
                $sheet->getColumnDimension('E')->setWidth(2);  // Separador

                foreach ($this->categorias as $idx => $cat) {
                    $colInicio = self::COL_INICIO_CATEGORIAS + ($idx * self::COLS_POR_CATEGORIA);
                    for ($k = 0; $k < 6; $k++) {
                        $col = Coordinate::stringFromColumnIndex($colInicio + $k);
                        $sheet->getColumnDimension($col)->setWidth(13);
                    }
                    // Separador entre categorías
                    if ($idx < count($this->categorias) - 1) {
                        $colSep = Coordinate::stringFromColumnIndex($colInicio + 6);
                        $sheet->getColumnDimension($colSep)->setWidth(2);
                    }
                }

                // Freeze panes en la columna E (después de las columnas fijas)
                $sheet->freezePane('F4');
            },
        ];
    }

    private function mesAnterior(int $mes, int $anio): array
    {
        if ($mes == 1) return [12, $anio - 1];
        return [$mes - 1, $anio];
    }
}
