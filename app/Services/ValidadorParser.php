<?php

namespace App\Services;

use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Services\OcrService;

/**
 * Extrae lista de productos vendidos desde archivos de tiendas y consultoras
 * para validar la carga de SellOut.
 *
 * Devuelve siempre el mismo formato:
 *   [
 *     'formato' => 'PDF_ST88' | 'PDF_FB1999' | 'PDF_DIANEY' | 'IMG_DIANEY' | 'XLSX_GLAM' | 'XLSX_CONSULTORA' | 'DESCONOCIDO',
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
    private $ocr;

    public function __construct()
    {
        $this->ocr = new OcrService();
    }

    public function parseArchivo(string $ruta, string $nombreOriginal = ''): array
    {
        $ext = strtolower(pathinfo($nombreOriginal ?: $ruta, PATHINFO_EXTENSION));

        if ($ext === 'pdf') {
            return $this->parsePdf($ruta);
        }
        if (in_array($ext, ['xlsx', 'xls'])) {
            return $this->parseExcel($ruta);
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
            return $this->parseImagen($ruta);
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

        $texto = '';
        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($ruta);
            $texto = $pdf->getText();
        } catch (\Throwable $e) {
            // PDFs cifrados/protegidos no se pueden leer con smalot.
            // Si parece ser PDF imagen igualmente, intentamos vía OCR.
            restore_error_handler();
            return $this->parsePdfImagen($ruta);
        }
        restore_error_handler();

        // Si el texto extraído está vacío/casi vacío → es PDF imagen (escaneado)
        // y procesamos con OCR
        if ($this->ocr->esPdfImagen($texto)) {
            return $this->parsePdfImagen($ruta);
        }

        if (stripos($texto, 'INVERSIONES ST88') !== false) {
            return $this->parseFormatoST88($texto);
        }
        if (stripos($texto, 'FRAGANCIAS BOUTIQUE 1999') !== false) {
            return $this->parseFormatoFB1999($texto);
        }
        if (stripos($texto, 'DIANEY PARFUMS') !== false) {
            return $this->parseFormatoDianey($texto, 'PDF_DIANEY');
        }
        if (stripos($texto, 'Dulcinea') !== false && stripos($texto, 'VENTAS POR PRODUCTO') !== false) {
            return $this->parseFormatoDulcinea($texto);
        }
        // Formato LATIS / Solomon: "Productos vendidos" + "Departamentos :"
        // Cubre ~10 tiendas distintas (Lagunita, San Ignacio, Zulia, Ciudad Jardín, Metrópoli,
        // Aromas Margarita, Las Villas Caribe/Margarita, Stands Caribe, etc.)
        if (stripos($texto, 'Productos vendidos') !== false && stripos($texto, 'Departamentos') !== false) {
            return $this->parseFormatoLatis($texto);
        }
        // Formato Villas FAN: "PERFUMERIA LAS VILLAS FAN" + "Detalle de Operaciones de Venta"
        if (stripos($texto, 'PERFUMERIA LAS VILLAS FAN') !== false) {
            return $this->parseFormatoVillasFan($texto);
        }
        // Formato Morris (El Yaque + Mas de El Yaque): contiene "EL YAQUE" o "MORRIS" como header
        if (stripos($texto, 'EL YAQUE') !== false || stripos($texto, 'MAS DE EL YAQUE') !== false) {
            return $this->parseFormatoMorris($texto);
        }

        return $this->resultado('DESCONOCIDO', [], 0, [
            'Formato de PDF no reconocido. Texto inicial: ' . substr(trim($texto), 0, 200),
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // IMAGEN (JPG/PNG) y PDF IMAGEN (vía OCR)
    // ──────────────────────────────────────────────────────────

    /**
     * Procesa una imagen (JPG/PNG) con OCR y delega al parser según formato.
     */
    private function parseImagen(string $ruta): array
    {
        $texto = $this->ocr->ocrImagen($ruta);
        if ($texto === '') {
            return $this->resultado('DESCONOCIDO', [], 0, [
                'No se pudo extraer texto de la imagen con OCR. Verifique que Tesseract esté instalado.',
            ]);
        }
        return $this->dispatchOcr($texto, 'IMG');
    }

    /**
     * Procesa un PDF imagen (escaneado) — convierte páginas a JPG con Ghostscript,
     * OCR cada una, consolida texto y delega al parser de formato.
     */
    private function parsePdfImagen(string $ruta): array
    {
        $texto = $this->ocr->ocrPdfImagen($ruta);
        if ($texto === '') {
            return $this->resultado('DESCONOCIDO', [], 0, [
                'No se pudo extraer texto del PDF imagen. Verifique Tesseract y Ghostscript.',
            ]);
        }
        return $this->dispatchOcr($texto, 'PDF');
    }

    /**
     * Despacha el texto OCR-eado al parser correspondiente según el formato detectado.
     */
    private function dispatchOcr(string $texto, string $origen): array
    {
        if (stripos($texto, 'DIANEY PARFUMS') !== false) {
            return $this->parseFormatoDianey($texto, $origen . '_DIANEY');
        }
        return $this->resultado($origen . '_DESCONOCIDO', [], 0, [
            'Formato no reconocido tras OCR. Texto inicial: ' . substr(trim($texto), 0, 200),
        ]);
    }

    /**
     * Parser para el formato DIANEY PARFUMS (Dianey La Granja).
     *
     * Tesseract con --psm 1 extrae cada celda de la tabla como una LÍNEA separada,
     * así que reconstruimos las filas detectando bloques que arrancan con un código
     * de producto y leyendo las siguientes ~6 líneas (depto, cantidad, IVA, bruto,
     * neto, total).
     */
    private function parseFormatoDianey(string $texto, string $formato): array
    {
        $productos = [];
        $errores = [];
        $totalEsperado = null;

        // Limpiar texto: quitar separadores "|" y normalizar
        $texto = str_replace('|', ' ', $texto);
        $lineas = preg_split('/\r\n|\n|\r/', $texto);

        // Normalizar y filtrar vacías
        $lineas = array_values(array_filter(array_map(fn($l) => trim($l), $lineas), fn($l) => $l !== ''));

        $n = count($lineas);
        for ($i = 0; $i < $n; $i++) {
            $linea = $lineas[$i];

            // Detectar fila TOTAL global (puede ser "TOTAL ... X ..." en una sola línea o multilínea)
            if (preg_match('/^\s*TOTAL\s+(\d{1,4})\s+[\d.,]+/i', $linea, $m)) {
                $totalEsperado = (int)$m[1];
                continue;
            }
            if (preg_match('/^\s*TOTAL\s*$/i', $linea)) {
                // Layout multilínea: buscar entero pequeño en próximas 8 líneas
                for ($k = $i + 1; $k < min($i + 8, $n); $k++) {
                    if (preg_match('/^\s*(\d{1,4})\s*$/', $lineas[$k], $m)) {
                        $totalEsperado = (int)$m[1];
                        break;
                    }
                }
                continue;
            }

            // ──── LAYOUT 2: fila completa en una línea ────
            // Ej: "663350062014-LA COMPLICITE HOMME EDT 100 |00025-OLLE MK i 3.426,35 21.414,67 24.841,02 5915"
            // Estrategia: 2 pasadas para evitar confundir tokens del departamento con la cantidad.
            // Paso 1: detectar código + descripción + departamento
            // Paso 2: del resto, capturar el token JUSTO antes del primer decimal "X.XXX,XX"
            // En el formato DIANEY cada fila representa 1 transacción individual
            // (la columna Cantidad siempre es 1). El OCR a veces lee mal el "1" como otros
            // caracteres (4, <, |, etc.), así que asumimos cantidad=1 por fila siempre y
            // dejamos que la consolidación cuente las repeticiones.
            if (preg_match('/^[^A-Z0-9]*[lIi]?(\d{12,14}|[A-Z]\d{10,14})[-—](.+?)[\s_|()\-]+?\d{4,6}-[A-Z][A-Z0-9\s\-]*?[\s_|]+\S+?[\s_|]+(\d[\d.,]*,\d{2}|\d{4,})/iu', $linea, $m)) {
                $codigo = strtoupper(trim($m[1]));
                $descripcion = trim(rtrim($m[2], ' ¢-/\\|'));

                $productos[] = [
                    'cod_barra'     => $codigo,
                    'cod_barra_alt' => $this->codigoSinPrefijoLetras($codigo),
                    'descripcion'   => $descripcion,
                    'cantidad'      => 1,
                ];
                continue;
            }

            // ──── LAYOUT 1: una celda por línea (estilo Clinique JPG) ────
            // Línea con SOLO código-descripción (sin depto en la misma línea)
            // Tolera ruido OCR al inicio ($, ™, |, etc.) y caracteres raros al final (_, ¢, etc.)
            if (!preg_match('/^[^A-Z0-9]*[lIi]?([A-Z0-9]{8,20})[-—\s]+([A-Z][A-Z0-9\s\.\-\/\(\)%_,]{3,80}?)[\s\W]*$/iu', $linea, $m)) {
                continue;
            }
            $codigo = strtoupper(trim($m[1]));
            $descripcion = trim($m[2]);

            if (!preg_match('/\d/', $codigo) || strlen($codigo) < 8) continue;

            // Verificar que en las siguientes líneas haya datos consistentes con una fila de producto
            // (departamento o número decimal). Si no, descartar (no es producto real).
            $tieneDatos = false;
            for ($j = $i + 1; $j < min($i + 10, $n); $j++) {
                $sig = $lineas[$j];
                if (preg_match('/^[lIi]?[A-Z0-9]{8,20}[-—\s]+[A-Z]/iu', $sig)) break;
                if (preg_match('/^\d{4,6}-[A-Z]/i', $sig) || preg_match('/^\s*[\d\.,]+,\d{1,2}\s*$/', $sig)) {
                    $tieneDatos = true;
                    break;
                }
            }
            if (!$tieneDatos) continue;

            // Formato Dianey: cada fila representa 1 unidad (la columna Cantidad siempre dice 1).
            // No intentamos leer la cantidad porque el OCR la confunde con caracteres ruidosos.
            $productos[] = [
                'cod_barra'     => $codigo,
                'cod_barra_alt' => $this->codigoSinPrefijoLetras($codigo),
                'descripcion'   => $descripcion,
                'cantidad'      => 1,
            ];
        }

        $productos = $this->consolidar($productos);
        $totalCalculado = array_sum(array_column($productos, 'cantidad'));

        if ($totalEsperado !== null && $totalCalculado !== $totalEsperado) {
            $errores[] = "Total OCR (TOTAL: {$totalEsperado}) no coincide con suma de productos ({$totalCalculado}). Las cantidades pueden haber sido mal leídas por OCR; revise manualmente.";
        }

        return $this->resultado($formato, $productos, $totalCalculado, $errores);
    }

    /**
     * Formato LATIS / Solomon "Productos vendidos" — el más común entre las perfumerías
     * (Lagunita, San Ignacio, Zulia, Ciudad Jardín, Aromas Margarita, Las Villas
     * Caribe/Margarita, Metrópoli, Stands Caribe, etc.).
     *
     * Hay 3 variantes según las columnas que incluya:
     *   V1: DESCRIPCION CODIGO MONTO DESCUENTOS IVA CANTIDAD       (San Ignacio)
     *   V2: DESCRIPCION CODIGO MONTO DESCUENTOS IVA{CANTIDAD pegada} (Ciudad Jardín)
     *   V3: DESCRIPCION CODIGO MONTO DESC COSTO UTIL IVA %UTIL{CANTIDAD pegada} (Zulia)
     *
     * Estrategia tolerante: identificar el código (12-13 dígitos pegados a la descripción)
     * y luego extraer la cantidad como el último entero al final de la línea.
     */
    private function parseFormatoLatis(string $texto): array
    {
        $productos = [];
        $errores = [];
        $lineas = preg_split('/\r\n|\n|\r/', $texto);

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') continue;

            // 1. Buscar el código (12-13 dígitos consecutivos donde el caracter previo NO sea dígito)
            // El código viene PEGADO al final de la descripción (no separado por espacio).
            if (!preg_match('/^(.+?)(\d{12,13})(?=\s|\t|$|\D)/u', $linea, $m, PREG_OFFSET_CAPTURE)) continue;

            $descripcion = trim($m[1][0]);
            $codigo      = $m[2][0];
            $resto       = substr($linea, $m[2][1] + strlen($codigo));

            // Validar descripción
            if (strlen($descripcion) < 3 || !preg_match('/[A-Za-z]/', $descripcion)) continue;
            // Descartar líneas de total/encabezado (descripciones que empiezan con "Total" o son sólo números)
            if (preg_match('/^total/i', $descripcion)) continue;

            // 2. La cantidad es el último entero al final del resto.
            //    Casos posibles del final:
            //      "...3.614,36 1"      → cantidad 1 (separada por espacio)
            //      "...3.346,081"       → IVA pegado con cantidad → cantidad 1 (después de ,\d{2})
            //      "...34,54%1"         → cantidad después del %
            //      "...5,621.75   34,54%1"  → cantidad después del %
            $cantidad = null;
            $resto = rtrim($resto);

            // Caso A: termina con espacio + dígitos (cantidad separada)
            if (preg_match('/[\s\t]+(\d{1,3})\s*$/', $resto, $mm)) {
                $cantidad = (int)$mm[1];
            }
            // Caso B: termina con %dígitos (variante 3)
            elseif (preg_match('/%(\d{1,3})\s*$/', $resto, $mm)) {
                $cantidad = (int)$mm[1];
            }
            // Caso C: termina con ,XX seguido de cantidad pegada (variante 2)
            elseif (preg_match('/,\d{2}(\d{1,3})\s*$/', $resto, $mm)) {
                $cantidad = (int)$mm[1];
            }

            if ($cantidad === null || $cantidad < 1 || $cantidad > 500) continue;

            $productos[] = [
                'cod_barra'     => $codigo,
                'cod_barra_alt' => strlen($codigo) === 13 ? substr($codigo, -12) : null,
                'descripcion'   => $descripcion,
                'cantidad'      => $cantidad,
            ];
        }

        $productos = $this->consolidar($productos);
        return $this->resultado('PDF_LATIS', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
    }

    /**
     * Formato Villas FAN — Perfumería Las Villas FAN, C.A.
     *
     * Líneas separadas por TAB con 4 columnas:
     *   VENDEDOR  CODIGO-DESCRIPCION  CANTIDAD+DEPTO-MARCA  MONTO
     *
     * Ejemplo:
     *   08-NORVIC LUGO  8411061026342-CH GOOD GIRL EDP 80ML  109-MACOSARTO  110,265.23
     *
     * La cantidad viene PEGADA al departamento (siempre 2 dígitos). En el ejemplo:
     *   "109-MACOSARTO" → cantidad=1, departamento=09
     *   "1009-MACOSARTO" → cantidad=10, departamento=09
     */
    private function parseFormatoVillasFan(string $texto): array
    {
        $productos = [];
        $errores = [];
        $lineas = preg_split('/\r\n|\n|\r/', $texto);

        foreach ($lineas as $linea) {
            $linea = rtrim($linea);
            if ($linea === '' || strpos($linea, '---') === 0) continue;

            // Split por TAB (puede haber múltiples espacios también, pero el separador real es TAB)
            $partes = preg_split('/\t+/', $linea);
            if (count($partes) < 3) continue;

            // Buscar la parte que contiene el código de 12-13 dígitos seguido de "-DESCRIPCION"
            $codigo = $descripcion = '';
            $idxCodDesc = -1;
            foreach ($partes as $i => $p) {
                if (preg_match('/^(\d{12,13})-(.+)$/u', trim($p), $m)) {
                    $codigo = $m[1];
                    $descripcion = trim($m[2]);
                    $idxCodDesc = $i;
                    break;
                }
            }
            if ($codigo === '' || $idxCodDesc < 0) continue;

            // La siguiente parte debe contener cantidad+depto+marca (ej. "109-MACOSARTO")
            $cantidad = 1;
            if (isset($partes[$idxCodDesc + 1])) {
                $deptoStr = trim($partes[$idxCodDesc + 1]);
                // Patrón: <cantidad>(\d+)<depto2>(\d{2})-<MARCA>(letras)
                if (preg_match('/^(\d+)(\d{2})-[A-Z]/u', $deptoStr, $m)) {
                    $cant = (int)$m[1];
                    if ($cant >= 1 && $cant <= 200) $cantidad = $cant;
                }
            }

            $productos[] = [
                'cod_barra'     => $codigo,
                'cod_barra_alt' => strlen($codigo) === 13 ? substr($codigo, -12) : null,
                'descripcion'   => $descripcion,
                'cantidad'      => $cantidad,
            ];
        }

        $productos = $this->consolidar($productos);
        return $this->resultado('PDF_VILLAS_FAN', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
    }

    /**
     * Formato Morris — tiendas El Yaque y Mas de El Yaque (variantes muy simples).
     *
     * Dos variantes:
     *   V1 (El Yaque):
     *     2 8411061081563 AB Blue Seduction cab 200 ml
     *     → CANTIDAD <espacio> CODIGO <espacio> DESCRIPCION
     *
     *   V2 (Mas de El Yaque):
     *     8411061081846Banderas Queen 80	7
     *     → CODIGO+DESCRIPCION <TAB> CANTIDAD
     */
    private function parseFormatoMorris(string $texto): array
    {
        $productos = [];
        $errores = [];
        $lineas = preg_split('/\r\n|\n|\r/', $texto);

        foreach ($lineas as $linea) {
            $linea = rtrim($linea);
            if ($linea === '') continue;

            $codigo = $descripcion = ''; $cantidad = 0;

            // V1: CANTIDAD CODIGO DESCRIPCION (separado por espacios)
            if (preg_match('/^\s*(\d{1,3})\s+(\d{12,13})\s+(.+)$/u', $linea, $m)) {
                $cantidad = (int)$m[1];
                $codigo = $m[2];
                $descripcion = trim($m[3]);
            }
            // V2: CODIGO+DESCRIPCION<TAB>CANTIDAD (código pegado a descripción)
            elseif (preg_match('/^(\d{12,13})(.+?)\s*\t\s*(\d{1,3})\s*$/u', $linea, $m)) {
                $codigo = $m[1];
                $descripcion = trim($m[2]);
                $cantidad = (int)$m[3];
            }

            if ($codigo === '' || $cantidad < 1 || $cantidad > 500) continue;
            if (strlen($descripcion) < 2 || !preg_match('/[A-Za-z]/', $descripcion)) continue;

            $productos[] = [
                'cod_barra'     => $codigo,
                'cod_barra_alt' => strlen($codigo) === 13 ? substr($codigo, -12) : null,
                'descripcion'   => $descripcion,
                'cantidad'      => $cantidad,
            ];
        }

        $productos = $this->consolidar($productos);
        return $this->resultado('PDF_MORRIS', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
    }

    /**
     * Si el código viene con letras al inicio (ej. "M8411061000915"), devuelve la versión
     * sin las letras ("8411061000915") como candidato alternativo de match contra la BD.
     * Útil cuando el OCR le pega una letra extra al código de barras.
     */
    private function codigoSinPrefijoLetras(string $codigo): ?string
    {
        if (preg_match('/^[A-Z]+(\d{12,14})$/', $codigo, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * Formato Dulcinea (PDF con texto extraíble, reporte "VENTAS POR PRODUCTO").
     *
     * Cada línea de producto:
     *   <cant>\t<prc>UND\t<costo><utl><vta><total><codigo_12-13> <DESCRIPCION>
     *
     * Ejemplo:
     *   "2  34,458.71UND   1,497.1095.74.668,917.41027131187035 ESTEE LAUDER DOUBLE WEAR 2C3 FRESCO 30ML"
     *
     * El código está PEGADO al monto final sin separador. Lo identificamos como el último
     * bloque de 12-13 dígitos antes de un espacio + letra (inicio de descripción).
     */
    private function parseFormatoDulcinea(string $texto): array
    {
        $productos = [];
        $errores = [];

        // Algunos productos en el PDF Dulcinea quedan partidos en 2-3 líneas por saltos de
        // página/columna del PDF (smalot extrae fragmentado). Antes de parsear, "aplanamos"
        // uniendo líneas cortas que no tienen código pero parecen continuación.
        $texto = $this->aplanarLineasDulcinea($texto);
        $lineas = preg_split('/\r\n|\n|\r/', $texto);

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') continue;

            // Caso 1: línea completa con cantidad + UND + código + descripción
            if (preg_match('/^(\d{1,3})\s+\d[\d,\.]*UND.*?(\d{13})\s+([A-Z].+)$/u', $linea, $m)) {
                $cantidad = (int)$m[1];
                $cod13 = trim($m[2]);
                $descripcion = trim($m[3]);
            }
            // Caso 2: fila partida — la línea NO tiene cantidad al inicio pero sí código + descripción
            // (la cantidad la asumimos 1, que es lo más común)
            elseif (preg_match('/(\d{13})\s+([A-Z].+)$/u', $linea, $m) && preg_match('/UND/i', $linea)) {
                $cantidad = 1;
                $cod13 = trim($m[1]);
                $descripcion = trim($m[2]);
            }
            else {
                continue;
            }

            $cod12 = substr($cod13, -12);
            if ($cantidad < 1 || $cantidad > 100) continue;

            $productos[] = [
                'cod_barra'     => $cod13,
                'cod_barra_alt' => $cod12,
                'descripcion'   => $descripcion,
                'cantidad'      => $cantidad,
            ];
        }

        $productos = $this->consolidar($productos);
        return $this->resultado('PDF_DULCINEA', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
    }

    /**
     * Une líneas partidas del PDF Dulcinea. Si una línea termina con UND pero no tiene código,
     * y la siguiente tiene código + descripción, las unimos en una sola fila.
     */
    private function aplanarLineasDulcinea(string $texto): string
    {
        $lineas = preg_split('/\r\n|\n|\r/', $texto);
        $resultado = [];
        $n = count($lineas);
        for ($i = 0; $i < $n; $i++) {
            $linea = rtrim($lineas[$i]);
            // Si arranca con cantidad + ...UND... pero NO tiene código, intentar unir con siguientes
            if (preg_match('/^\s*\d{1,3}\s+\d[\d,\.]*UND/u', $linea) && !preg_match('/\d{13}\s+[A-Z]/', $linea)) {
                // Buscar hasta 5 líneas adelante el código + descripción
                for ($j = $i + 1; $j < min($i + 6, $n); $j++) {
                    $sig = trim($lineas[$j]);
                    if ($sig === '') continue;
                    $linea .= ' ' . $sig;
                    if (preg_match('/\d{13}\s+[A-Z]/', $linea)) {
                        $i = $j; // saltar las líneas ya consumidas
                        break;
                    }
                }
            }
            $resultado[] = $linea;
        }
        return implode("\n", $resultado);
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
        // Formato "vendedor" (Glam Eclat tiendas propias): tiene "NOMBRE VENDEDOR" en alguna fila
        // de las primeras 10. Cubre Cerro Verde, La Candelaria, Lider, Tolón, Sambil Chacao,
        // Costa Azul, La Vela, Sambil IM, MAC, etc. (cada uno con orden distinto de columnas).
        if (strpos($textoMuestra, 'NOMBRE VENDEDOR') !== false) {
            return $this->parseExcelVendedor($sheet);
        }
        // Formato Dianey Sambil: "Operaciones con productos" + "Departamentos :"
        if (strpos($textoMuestra, 'OPERACIONES CON PRODUCTOS') !== false) {
            return $this->parseExcelDianeySambil($sheet);
        }

        return $this->resultado('DESCONOCIDO', [], 0, ['Formato de Excel no reconocido. Texto: ' . substr($textoMuestra, 0, 200)]);
    }

    /**
     * Parser para Excels de Dianey Sambil (reportes por departamento/marca).
     *
     * Estructura:
     *   R7: "Operaciones con productos"
     *   R9: Departamentos : XXXXX-MARCA
     *   R17: Header con [A]=Documento [B]=Descripción [D o E]=Cantidad (varía según marca)
     *   R18+: Datos con A=código, B=descripción, D o E=cantidad, F=monto
     *
     * Estrategia: buscar la fila con "Documento" + "Cantidad" en sus headers para mapear
     * las columnas dinámicamente.
     */
    private function parseExcelDianeySambil($sheet): array
    {
        $productos = [];
        $errores = [];
        $hr = $sheet->getHighestRow();

        // Buscar fila de header (con "Documento" en A). La col de "Cantidad" varía:
        //  - Estee Lauder: header solo tiene "Documento/Descripción", cantidad en D
        //  - Clinique/Macosarto/Olle: header tiene "Documento/Descripción/.../Cantidad", cantidad en E
        $filaHeader = null;
        for ($r = 1; $r <= min(25, $hr); $r++) {
            $valA = trim($this->normalizar((string)$sheet->getCell('A' . $r)->getValue()));
            if ($valA === 'DOCUMENTO') {
                $filaHeader = $r;
                break;
            }
        }

        if (!$filaHeader) {
            return $this->resultado('XLSX_DIANEY_SAMBIL', [], 0, ['No se pudo identificar la fila de header (Documento).']);
        }

        // Procesar desde la fila siguiente al header
        // Cantidad: primer entero positivo pequeño (1-200) entre cols C-F. Monto va después.
        for ($r = $filaHeader + 1; $r <= $hr; $r++) {
            $codigo = trim((string)$sheet->getCell('A' . $r)->getValue());
            $descripcion = trim((string)$sheet->getCell('B' . $r)->getValue());

            if ($codigo === '' || $descripcion === '') continue;
            if (!preg_match('/^M?(\d{10,14})$/i', $codigo)) continue;

            // Detectar cantidad: primer entero 1-200 entre C-F
            $cantidad = null;
            foreach (['C', 'D', 'E', 'F'] as $c) {
                $v = $sheet->getCell($c . $r)->getValue();
                if ($v === null || $v === '') continue;
                // Es un entero "puro" (no un decimal grande tipo monto)
                if (is_numeric($v) && (int)$v == $v && (int)$v >= 1 && (int)$v <= 200) {
                    $cantidad = (int)$v;
                    break;
                }
            }
            if ($cantidad === null) continue;

            $alt = preg_match('/^M(\d+)$/i', $codigo, $m) ? $m[1] : null;

            $productos[] = [
                'cod_barra'     => $codigo,
                'cod_barra_alt' => $alt,
                'descripcion'   => $descripcion,
                'cantidad'      => $cantidad,
            ];
        }

        $productos = $this->consolidar($productos);
        return $this->resultado('XLSX_DIANEY_SAMBIL', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
    }

    /**
     * Parser flexible para Excels "VENTAS POR VENDEDOR" de las tiendas propias Glam Eclat.
     *
     * Detecta dinámicamente:
     *   - La fila de headers (busca en las primeras 10 filas la que contiene "Nombre Vendedor")
     *   - Las columnas (mapea por nombre de header):
     *       "Referencia"  → cod_solomon (puede ser único identificador si no hay cod_barra)
     *       "Cód. Barras" / "Cod. Barras" → cod_barra (opcional)
     *       "Descripción" / "Descripcion" → producto
     *       "Uds." / "Uds" / "Unidades"   → cantidad
     */
    private function parseExcelVendedor($sheet): array
    {
        $productos = [];
        $errores = [];
        $hr = $sheet->getHighestRow();

        // Buscar la fila de headers en las primeras 12 filas
        $filaHeader = null;
        $mapaCols = [];   // ['referencia' => 'A', 'cod_barra' => 'E', 'descripcion' => 'D', 'uds' => 'H']

        for ($r = 1; $r <= min(12, $hr); $r++) {
            $colsTemp = [];
            foreach (range('A', 'L') as $c) {
                $v = $this->normalizar((string)$sheet->getCell($c . $r)->getValue());
                if ($v === '') continue;
                // En Glam Eclat la col "Código" es el código del VENDEDOR (no del producto).
                // El cod_solomon real del producto viene en "Referencia". Por eso solo mapeamos
                // "Cod. Solomon" explícito (no "Código" suelto).
                if (preg_match('/^COD\.?\s*SOLOMON$/', $v))               $colsTemp['cod_solomon'] = $c;
                elseif (preg_match('/^COD\.?\s*SOLOMON\s*MGTA$/', $v))    $colsTemp['cod_mgta']    = $c;
                elseif (preg_match('/^COD\.?\s*MGTA$/', $v))              $colsTemp['cod_mgta']    = $c;
                elseif (preg_match('/^COD\.?\s*BARRA[S]?$/', $v))         $colsTemp['cod_barra']   = $c;
                elseif (preg_match('/^REFERENCIA$/', $v))                 $colsTemp['referencia']  = $c;
                elseif (preg_match('/^REF\.?\s*PROV(EEDOR)?$/', $v))      $colsTemp['ref_prov']    = $c;
                elseif (preg_match('/^DESCRIPCION$/', $v))                $colsTemp['descripcion'] = $c;
                elseif (preg_match('/^MARCA$/', $v))                      $colsTemp['marca']       = $c;
                elseif (preg_match('/^(UDS\.?|UNIDADES?)$/', $v))         $colsTemp['uds']         = $c;
                elseif (preg_match('/^NOMBRE VENDEDOR$/', $v))            $colsTemp['vendedor']    = $c;
            }
            // Header válido si contiene al menos descripcion + uds (mínimo)
            if (isset($colsTemp['descripcion']) && isset($colsTemp['uds'])) {
                $filaHeader = $r;
                $mapaCols = $colsTemp;
                break;
            }
        }

        if (!$filaHeader) {
            return $this->resultado('XLSX_VENDEDOR', [], 0, ['No se pudo identificar la fila de headers (se busca "Descripción" y "Uds." en las primeras 12 filas).']);
        }

        // Procesar desde la fila siguiente al header
        for ($r = $filaHeader + 1; $r <= $hr; $r++) {
            $unds = $sheet->getCell($mapaCols['uds'] . $r)->getValue();
            if (!is_numeric($unds) || (int)$unds <= 0) continue;

            $descripcion = trim((string)$sheet->getCell($mapaCols['descripcion'] . $r)->getValue());
            if ($descripcion === '') continue;

            // Leer TODOS los códigos disponibles
            $codBarra   = isset($mapaCols['cod_barra'])   ? trim((string)$sheet->getCell($mapaCols['cod_barra']   . $r)->getValue()) : '';
            $codSolomon = isset($mapaCols['cod_solomon']) ? trim((string)$sheet->getCell($mapaCols['cod_solomon'] . $r)->getValue()) : '';
            $codMgta    = isset($mapaCols['cod_mgta'])    ? trim((string)$sheet->getCell($mapaCols['cod_mgta']    . $r)->getValue()) : '';
            $refProv    = isset($mapaCols['ref_prov'])    ? trim((string)$sheet->getCell($mapaCols['ref_prov']    . $r)->getValue()) : '';
            $referencia = isset($mapaCols['referencia'])  ? trim((string)$sheet->getCell($mapaCols['referencia']  . $r)->getValue()) : '';

            // En Glam Eclat la col "Referencia" es el código solomon real del producto (ej. "0-6138-005").
            // Si no hay col explícita de cod_solomon pero sí de referencia, usar la referencia.
            if ($codSolomon === '' && $referencia !== '') $codSolomon = $referencia;

            // Necesita al menos un código identificador
            if ($codBarra === '' && $codSolomon === '' && $codMgta === '' && $refProv === '') continue;

            // Código principal: cod_barra > cod_solomon > cod_mgta > ref_prov
            $codigoPrincipal = $codBarra !== '' ? $codBarra : ($codSolomon !== '' ? $codSolomon : ($codMgta !== '' ? $codMgta : $refProv));

            $productos[] = [
                'cod_barra'     => $codigoPrincipal,
                'cod_barra_alt' => null,
                'cod_solomon'   => $codSolomon,
                'cod_mgta'      => $codMgta,
                'ref_prov'      => $refProv,
                'cod_barra_xls' => $codBarra,
                'descripcion'   => $descripcion,
                'cantidad'      => (int)$unds,
            ];
        }

        $productos = $this->consolidar($productos);
        return $this->resultado('XLSX_VENDEDOR', $productos, array_sum(array_column($productos, 'cantidad')), $errores);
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
            // R16 headers: A=Cod.Solomon, B=Ref Prov, C=Cod.Solomon MGTA, D=Cod.Barra, G=Producto, J=Uds
            $codSolomon = trim((string)$sheet->getCell('A' . $r)->getValue());
            $refProv    = trim((string)$sheet->getCell('B' . $r)->getValue());
            $codMgta    = trim((string)$sheet->getCell('C' . $r)->getValue());
            $codBarra   = trim((string)$sheet->getCell('D' . $r)->getValue());
            $producto   = trim((string)$sheet->getCell('G' . $r)->getValue());
            $unds       = $sheet->getCell('J' . $r)->getValue();

            if (!is_numeric($unds) || (int)$unds <= 0) continue;

            // Acepta si tiene CUALQUIERA de los 4 códigos (no solo cod_barra)
            if ($codBarra === '' && $codSolomon === '' && $codMgta === '' && $refProv === '') continue;

            // Código principal en orden de prioridad
            $codigoPrincipal = $codBarra !== '' ? $codBarra : ($codSolomon !== '' ? $codSolomon : ($codMgta !== '' ? $codMgta : $refProv));

            $productos[] = [
                'cod_barra'     => $codigoPrincipal,
                'cod_barra_alt' => null,
                'cod_solomon'   => $codSolomon,
                'cod_mgta'      => $codMgta,
                'ref_prov'      => $refProv,
                'cod_barra_xls' => $codBarra,
                'descripcion'   => $producto,
                'cantidad'      => (int)$unds,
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
