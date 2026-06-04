<?php

namespace App\Services;

use thiagoalessio\TesseractOCR\TesseractOCR;

/**
 * Wrapper para Tesseract OCR y conversión PDF→imagen con Ghostscript.
 *
 * Detecta automáticamente el binario de Tesseract y Ghostscript en rutas
 * estándar de Windows; se pueden sobreescribir por ENV para producción.
 */
class OcrService
{
    private $tesseractBin;
    private $ghostscriptBin;
    private $tempDir;

    public function __construct()
    {
        $this->tesseractBin = env('TESSERACT_BIN', $this->detectarTesseract());
        $this->ghostscriptBin = env('GHOSTSCRIPT_BIN', $this->detectarGhostscript());
        $this->tempDir = storage_path('app/ocr_tmp');
        if (!is_dir($this->tempDir)) {
            @mkdir($this->tempDir, 0777, true);
        }
    }

    /**
     * OCR de una imagen (JPG/PNG). Devuelve el texto extraído.
     * Usa --psm 1 para auto-detección de orientación (las imágenes de las
     * consultoras a veces vienen rotadas 180°/270°).
     */
    public function ocrImagen(string $rutaImagen): string
    {
        try {
            $tesseract = (new TesseractOCR($rutaImagen))
                ->lang('spa', 'eng')
                ->psm(1); // auto-detección de orientación + segmentación
            if ($this->tesseractBin) {
                $tesseract->executable($this->tesseractBin);
            }
            return $tesseract->run();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Convierte cada página de un PDF a JPG con Ghostscript y OCR-ea cada una.
     * Devuelve el texto consolidado de todas las páginas.
     *
     * Sirve para PDFs que son escaneos / imágenes embebidas (sin texto extraíble).
     */
    public function ocrPdfImagen(string $rutaPdf): string
    {
        if (!$this->ghostscriptBin || !file_exists($this->ghostscriptBin)) {
            return '';
        }

        // Carpeta temporal única para este PDF (limpiamos al final)
        $sesion = uniqid('ocr_', true);
        $dirSesion = $this->tempDir . DIRECTORY_SEPARATOR . $sesion;
        @mkdir($dirSesion, 0777, true);

        $output = $dirSesion . DIRECTORY_SEPARATOR . 'page_%03d.jpg';

        // Convertir PDF a JPGs (200 DPI = balance entre nitidez y tamaño)
        $cmd = sprintf(
            '"%s" -dNOPAUSE -dBATCH -dQUIET -sDEVICE=jpeg -r200 -sOutputFile="%s" "%s" 2>&1',
            $this->ghostscriptBin,
            $output,
            $rutaPdf
        );
        @exec($cmd, $salida, $codigo);

        if ($codigo !== 0) {
            $this->limpiarDir($dirSesion);
            return '';
        }

        // OCR cada página y consolidar
        $textoTotal = '';
        $paginas = glob($dirSesion . DIRECTORY_SEPARATOR . 'page_*.jpg');
        sort($paginas);
        foreach ($paginas as $pag) {
            $textoPag = $this->ocrImagen($pag);
            $textoTotal .= $textoPag . "\n\n--- FIN PÁGINA ---\n\n";
        }

        $this->limpiarDir($dirSesion);
        return $textoTotal;
    }

    /**
     * Detecta si un PDF tiene texto extraíble. Si no tiene (o tiene muy poco),
     * se asume que es un PDF imagen y debe procesarse con OCR.
     */
    public function esPdfImagen(string $textoExtraidoPdfParser): bool
    {
        // Si el texto tiene menos de 100 caracteres alfanuméricos, asumimos imagen
        $alfanum = preg_replace('/[^a-zA-Z0-9]/', '', $textoExtraidoPdfParser);
        return strlen($alfanum) < 100;
    }

    // ──────────────────────────────────────────────────────────
    // Detección de binarios
    // ──────────────────────────────────────────────────────────

    private function detectarTesseract(): ?string
    {
        $candidatos = [
            'C:\Program Files\Tesseract-OCR\tesseract.exe',
            'C:\Program Files (x86)\Tesseract-OCR\tesseract.exe',
            '/usr/bin/tesseract',
            '/usr/local/bin/tesseract',
        ];
        foreach ($candidatos as $c) {
            if (file_exists($c)) return $c;
        }
        return null; // que tesseract_ocr intente con PATH
    }

    private function detectarGhostscript(): ?string
    {
        // Busca cualquier versión de Ghostscript en Program Files
        $patrones = [
            'C:\Program Files\gs\gs*\bin\gswin64c.exe',
            'C:\Program Files (x86)\gs\gs*\bin\gswin32c.exe',
        ];
        foreach ($patrones as $p) {
            $matches = glob($p);
            if ($matches) return $matches[0];
        }
        $candidatosNix = ['/usr/bin/gs', '/usr/local/bin/gs'];
        foreach ($candidatosNix as $c) {
            if (file_exists($c)) return $c;
        }
        return null;
    }

    private function limpiarDir(string $dir): void
    {
        if (!is_dir($dir)) return;
        $files = glob($dir . DIRECTORY_SEPARATOR . '*');
        foreach ($files as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }
}
