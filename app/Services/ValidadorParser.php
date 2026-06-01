<?php

namespace App\Services;

use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Extrae lista de productos vendidos desde archivos de tiendas y consultoras
 * para validar la carga de SellOut.
 *
 * Devuelve siempre el mismo formato:
 *   [
 *     'formato' => 'PDF_ST88' | 'PDF_FB1999' | 'XLSX_GLAM' | 'XLSX_CONSULTORA' | 'DESCONOCIDO',
 *     'productos' => [
 *        ['cod_barra' => '...', 'descripcion' => '...', 'cantidad' => N, ...extras],
 *        ...
 *     ],
 *     'total_unidades' => N,
 *     'errores' => [ ... líneas que no se pudieron parsear ... ]
 *   ]
 */
class ValidadorParser
{
    public function parseArchivo(string $ruta, string $nombreOriginal = ''): array
    {
        $ext = strtolower(pathinfo($nombreOriginal ?: $ruta, PATHINFO_EXTENSION));

        if ($ext === 'pdf') {
            return $this->parsePdf($ruta);
        }
        if (in_array($ext, ['xlsx', 'xls'])) {
            return $this->parseExcel($ruta);
        }
        return $this->resultado('DESCONOCIDO', [], 0, ['Extensión no soportada: .' . $ext]);
    }

    // ──────────────────────────────────────────────────────────
    // PDF
    // ──────────────────────────────────────────────────────────

    private function parsePdf(string $ruta): array
    {
        // El warning "preg_match(): Compilation failed: regular expression is too large"
        // ocurre dentro de smalot/pdfparser con algunos PDFs complejos pero NO impide
        // extraer el texto. En Laravel los warnings se convierten en ErrorException,
        // por eso lo suprimimos puntualmente para que la librería pueda continuar.
        set_error_handler(function ($severity, $message) {
            if (strpos($message, 'preg_match') !== false && strpos($message, 'too large') !== false) {
                return true; // suprimido
            }
            return false; // otros warnings siguen su flujo normal
        }, E_WARNING);

        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($ruta);
            $texto = $pdf->getText();
        } catch (\Throwable $e) {
            restore_error_handler();
            return $this->resultado('DESCONOCIDO', [], 0, ['Error leyendo PDF: ' . $e->getMessage()]);
        }
        restore_error_handler();

        if (stripos($texto, 'INVERSIONES ST88') !== false) {
            return $this->parseFormatoST88($texto);
        }
        if (stripos($texto, 'FRAGANCIAS BOUTIQUE 1999') !== false) {
            return $this->parseFormatoFB1999($texto);
        }

        return $this->resultado('DESCONOCIDO', [], 0, [
            'Formato de PDF no reconocido. Texto inicial: ' . substr(trim($texto), 0, 200),
        ]);
    }

    /**
     * Formato INVERSIONES ST88 (Tolon Fashion Mall).
     * Cada línea de producto: DESCRIPCION + CODIGO_BARRA(12-13 dig) + TAB + MONTO + DESC + IVA + CANTIDAD
     *
     * Problema: si la descripción termina en dígitos (ej. "DOUBLE 02"), se pegan al
     * código de barras (12 dig) y el bloque consecutivo de dígitos puede ser 14+.
     * Solución: capturar el bloque completo de dígitos antes del TAB/monto y guardar
     * dos candidatos (últimos 12 y últimos 13). El comparador elegirá el que coincida.
     */
    private function parseFormatoST88(string $texto): array
    {
        $productos = [];
        $errores = [];
        $lineas = preg_split('/\r\n|\n|\r/', $texto);

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') continue;
            // Buscar: <dígitos> <espacio/tab> <monto formato 1,234.56 o 0.00>
            if (!preg_match('/(\d{12,20})\s+([\d,]+\.\d{2})/', $linea, $m, PREG_OFFSET_CAPTURE)) continue;

            $bloque = $m[1][0];
            $pos    = $m[1][1];
            $antes  = trim(substr($linea, 0, $pos));
            $resto  = substr($linea, $pos + strlen($bloque));

            if ($antes === '' || !preg_match('/[A-Za-z]/', $antes)) continue;

            // Candidatos de código: últimos 13 dígitos y últimos 12 (si el bloque es mayor)
            $cod13 = strlen($bloque) >= 13 ? substr($bloque, -13) : null;
            $cod12 = strlen($bloque) >= 12 ? substr($bloque, -12) : null;
            // Si el bloque es exactamente 13 dígitos, el código de 12 sería el mismo desplazado;
            // solo lo conservamos si hay dígitos sobrantes (descripción terminó en números)
            if ($cod12 === $cod13) $cod12 = null;

            // Última parte: extraer cantidad. La cantidad es el último número entero al final
            // (después del IVA con 2 decimales). Patrón al final: \d+\.\d{2}\d+
            $cantidad = null;
            if (preg_match('/\.(\d{2})(\d+)\s*$/', $resto, $mm)) {
                $cantidad = (int)$mm[2];
            } else {
                // Fallback: último token entero del resto
                preg_match_all('/[\d,]+\.\d{2}|\d+/', $resto, $nums);
                if (!empty($nums[0])) {
                    $ultimo = end($nums[0]);
                    if (strpos($ultimo, '.') === false && strpos($ultimo, ',') === false) {
                        $cantidad = (int)$ultimo;
                    }
                }
            }

            if ($cantidad === null) {
                $errores[] = "No pude identificar cantidad en: " . substr($linea, 0, 80);
                continue;
            }

            $productos[] = [
                'cod_barra'     => $cod13 ?? $cod12,    // candidato principal
                'cod_barra_alt' => $cod12,              // alternativo (puede ser null)
                'descripcion'   => $antes,
                'cantidad'      => $cantidad,
            ];
        }

        $productos = $this->consolidar($productos);
        return $this->resultado('PDF_ST88', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
    }

    /**
     * Formato FRAGANCIAS BOUTIQUE 1999 (Candelaria).
     * Por cada producto: header (DESC + EXISTENCIA_INI+CODIGO + EXISTENCIA_FIN)
     * + transacciones FACT + línea "Total Transacciones N\tN MONTO MONTO_TOTAL"
     */
    private function parseFormatoFB1999(string $texto): array
    {
        $productos = [];
        $errores = [];
        $lineas = preg_split('/\r\n|\n|\r/', $texto);

        $productoActual = null;
        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') continue;

            // Línea de header de producto: DESC<tab>EXIST_INI + CODIGO(13 dig)<tab>EXIST_FIN
            // Ej: "AB  BLACK SEDUCTION EDT 100ML\t18411061081266\t4"
            // El código de barras tiene 13 dígitos. Antes va un número (existencia inicial).
            if (preg_match('/^(.+?)\s+(\d+)(\d{13})\s+(\d+)$/', $linea, $m)) {
                if (!empty($m[1]) && preg_match('/[A-Za-z]/', $m[1])) {
                    $productoActual = [
                        'descripcion' => trim($m[1]),
                        'cod_barra'   => $m[3],
                    ];
                    continue;
                }
            }

            // Línea de Total Transacciones: "Total Transacciones N\tN MONTO_TOTAL MONTO_TOTAL"
            if ($productoActual && preg_match('/^Total Transacciones\s+(\d+)/', $linea, $m)) {
                $cantidad = (int)$m[1];
                $productos[] = [
                    'cod_barra'   => $productoActual['cod_barra'],
                    'descripcion' => $productoActual['descripcion'],
                    'cantidad'    => $cantidad,
                ];
                $productoActual = null;
            }
        }

        $productos = $this->consolidar($productos);
        return $this->resultado('PDF_FB1999', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
    }

    // ──────────────────────────────────────────────────────────
    // EXCEL
    // ──────────────────────────────────────────────────────────

    private function parseExcel(string $ruta): array
    {
        try {
            $reader = IOFactory::createReaderForFile($ruta);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($ruta);
            $sheet = $spreadsheet->getActiveSheet();
        } catch (\Exception $e) {
            return $this->resultado('DESCONOCIDO', [], 0, ['Error leyendo Excel: ' . $e->getMessage()]);
        }

        // Detectar formato por contenido
        // Formato consultora (SellOut): tiene "REPORTE UNIDADES VENDIDAS" cerca de D5
        // Formato Glam Sambil: header en R1 con "Código | Nombre Vendedor | Descripción | Cód. Barras"

        $textoMuestra = '';
        for ($r = 1; $r <= 8; $r++) {
            for ($c = 'A'; $c <= 'L'; $c++) {
                $v = (string)$sheet->getCell($c.$r)->getValue();
                if ($v !== '') $textoMuestra .= ' ' . $v;
            }
        }
        $textoMuestra = $this->normalizar($textoMuestra);

        if (strpos($textoMuestra, 'REPORTE UNIDADES VENDIDAS') !== false) {
            return $this->parseExcelConsultora($sheet);
        }
        if (strpos($textoMuestra, 'NOMBRE VENDEDOR') !== false && strpos($textoMuestra, 'COD. BARRAS') !== false) {
            return $this->parseExcelGlam($sheet);
        }

        return $this->resultado('DESCONOCIDO', [], 0, ['Formato de Excel no reconocido. Texto: ' . substr($textoMuestra, 0, 200)]);
    }

    /** Normaliza texto: mayúsculas + sin tildes. Útil para detectar headers. */
    private function normalizar(string $txt): string
    {
        $txt = strtr($txt, [
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
            'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N',
        ]);
        return mb_strtoupper($txt);
    }

    /**
     * Excel de consultora (formato SellOut estándar).
     * Header en filas 7-12 con datos del consultor/tienda.
     * Datos de productos desde la fila 17. Cols: A=cod_solomon, D=cod_barra, G=producto, J=unidades.
     */
    private function parseExcelConsultora($sheet): array
    {
        $productos = [];
        $errores = [];

        // Extraer metadatos del encabezado (filas 7-12)
        $meta = [
            'cod_tienda'    => trim((string)$sheet->getCell('A8')->getValue()),
            'nom_tienda'    => trim((string)$sheet->getCell('B8')->getValue()),
            'fecha_reporte' => trim((string)$sheet->getCell('E8')->getValue()),
            'cod_consultor' => trim((string)$sheet->getCell('A11')->getValue()),
            'nom_consultor' => trim((string)$sheet->getCell('B11')->getValue()),
            'ci'            => trim((string)$sheet->getCell('B12')->getValue()),
        ];

        $hr = $sheet->getHighestRow();
        for ($r = 17; $r <= $hr; $r++) {
            $codBarra = trim((string)$sheet->getCell('D' . $r)->getValue());
            $producto = trim((string)$sheet->getCell('G' . $r)->getValue());
            $unds     = $sheet->getCell('J' . $r)->getValue();
            if ($codBarra === '' || !is_numeric($unds) || (int)$unds <= 0) continue;
            $productos[] = [
                'cod_barra'   => $codBarra,
                'descripcion' => $producto,
                'cantidad'    => (int)$unds,
            ];
        }
        $productos = $this->consolidar($productos);

        $out = $this->resultado('XLSX_CONSULTORA', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
        $out['meta'] = $meta;
        return $out;
    }

    /**
     * Excel formato Glam Sambil (lo que envía la tienda Glam).
     * Headers en R1. Cols: A=cod_consultora, B=Nombre Vendedor, D=Cód. Barras, I=Uds.
     */
    private function parseExcelGlam($sheet): array
    {
        $productos = [];
        $errores = [];
        $hr = $sheet->getHighestRow();
        for ($r = 2; $r <= $hr; $r++) {
            $codBarra = trim((string)$sheet->getCell('D' . $r)->getValue());
            $producto = trim((string)$sheet->getCell('C' . $r)->getValue());
            $unds     = $sheet->getCell('I' . $r)->getValue();
            if ($codBarra === '' || !is_numeric($unds) || (int)$unds <= 0) continue;
            $productos[] = [
                'cod_barra'   => $codBarra,
                'descripcion' => $producto,
                'cantidad'    => (int)$unds,
            ];
        }
        $productos = $this->consolidar($productos);
        return $this->resultado('XLSX_GLAM', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
    }

    // ──────────────────────────────────────────────────────────
    // HELPERS
    // ──────────────────────────────────────────────────────────

    /** Agrupa por cod_barra sumando cantidades. */
    private function consolidar(array $productos): array
    {
        $map = [];
        foreach ($productos as $p) {
            $k = $p['cod_barra'];
            if (!isset($map[$k])) {
                $map[$k] = $p;
            } else {
                $map[$k]['cantidad'] += $p['cantidad'];
            }
        }
        return array_values($map);
    }

    private function resultado(string $formato, array $productos, int $total, array $errores): array
    {
        return [
            'formato'        => $formato,
            'productos'      => $productos,
            'total_unidades' => $total,
            'errores'        => $errores,
        ];
    }
}
