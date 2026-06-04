# Despliegue de Producción v3 — Validador Fase 2 + Validador SellOut XLS

**Fecha:** 2026-06-01
**Hecho por:** Miguel Rondón

---

## Qué incluye este despliegue

Continuación del Validador (Fase 2) + nueva pantalla **Validador SellOut XLS**.

### 1. Validador Fase 2 (OCR para imágenes y PDFs escaneados)
- Procesa archivos JPG/PNG con OCR
- Procesa PDFs imagen (convierte páginas a JPG con Ghostscript + OCR)
- Nuevo formato **DIANEY PARFUMS** (Dianey La Granja, JPG y PDF)
- Nuevo formato **PDF DULCINEA** (`VENTAS POR PRODUCTO`)
- Consolidación por **llave canónica** (id_producto): `M887167368668` + `887167368668` se reconocen como el mismo producto
- Productos con prefijo letras (M, K, A) generan `cod_barra_alt` para match contra BD

### 2. Validador SellOut XLS (pantalla nueva)
- Pre-valida el Excel SellOut que se enviará a la consultora
- **Detecta productos nuevos** (no están en BD por ningún código)
- **Sincroniza segmentos OLLE** desde el Excel hacia BD
- Búsqueda escalonada: Cod. Barra → Cod. Solomon → Cod. MGTA → Ref. Prov → Descripción exacta
- **Códigos normalizados** (sin guiones): `0-1055-018` matchea con `01055018`
- Botón **"Generar plantilla SellOut"** que descarga un Excel pre-llenado desde BD:
  - Todos los productos activos ordenados por marca/línea/nombre
  - Subtotales por marca + Total General
  - Header negro replicando el formato original
  - Dropdown de segmentos en col R para productos OLLE
  - Códigos como texto (sin notación científica)
  - Tienda/consultor opcionales

---

## ⚠️ Pre-requisitos críticos

### Binarios NUEVOS a instalar en el servidor

Estos NO se instalan automáticamente con `composer install` — son binarios del sistema operativo:

#### A. Tesseract OCR (motor de reconocimiento de texto)

1. Descargar de **UB-Mannheim**: https://github.com/UB-Mannheim/tesseract/wiki
   - Versión recomendada: `tesseract-ocr-w64-setup-v5.x.x.exe`
2. Instalar como administrador, marcando **"Spanish"** en idiomas adicionales
3. Instalar en: `C:\Program Files\Tesseract-OCR\`
4. Marcar **"Add to PATH"** durante instalación
5. Verificar (en PowerShell nueva):
   ```powershell
   tesseract --version
   tesseract --list-langs   # debe mostrar eng, osd, spa
   ```

Si falta `spa`, descargar manualmente:
```powershell
Invoke-WebRequest -Uri "https://github.com/tesseract-ocr/tessdata/raw/main/spa.traineddata" -OutFile "C:\Program Files\Tesseract-OCR\tessdata\spa.traineddata"
```

#### B. Ghostscript (convierte PDF a imagen)

1. Descargar de https://ghostscript.com/releases/gsdnld.html
   - Versión: **Ghostscript AGPL Release** para Windows **64-bit**
2. Instalar con opciones por defecto en `C:\Program Files\gs\gs10.07.1\`
3. Verificar:
   ```powershell
   & "C:\Program Files\gs\gs10.07.1\bin\gswin64c.exe" --version
   ```

---

## Paso 1 — Backup

### 1a. BD con Navicat (opcional este deploy, NO hay cambios de schema)
Aún así, recomiendo dump completo por seguridad.

### 1b. Carpetas del proyecto
En el servidor:
```powershell
Compress-Archive -Path "E:\xampp\htdocs\maco\app","E:\xampp\htdocs\maco\resources","E:\xampp\htdocs\maco\routes","E:\xampp\htdocs\maco\vendor" -DestinationPath "D:\backup_maco_pre_v3_$(Get-Date -Format yyyy-MM-dd).zip"
```

---

## Paso 2 — Instalar Tesseract + Ghostscript

Ver sección "Pre-requisitos críticos" arriba.

---

## Paso 3 — Copiar archivos del proyecto al servidor

Mismo método que el deploy v2: **robocopy con /MIR** de las 3 carpetas + vendor.

```powershell
# En tu PC dev: comprimir las 4 carpetas
Compress-Archive -Path "C:\xampp\htdocs\MACOCOMP\maco\app","C:\xampp\htdocs\MACOCOMP\maco\resources","C:\xampp\htdocs\MACOCOMP\maco\routes","C:\xampp\htdocs\MACOCOMP\maco\vendor" -DestinationPath "C:\temp\maco_v3.zip" -Force
```

Lleva el zip al servidor y allá:

```powershell
cd E:\xampp\htdocs\maco

# Backup de seguridad de las 4 carpetas actuales
Rename-Item app app.backup_pre_v3
Rename-Item resources resources.backup_pre_v3
Rename-Item routes routes.backup_pre_v3
Rename-Item vendor vendor.backup_pre_v3

# Descomprimir el zip de dev encima
Expand-Archive -Path "E:\temp\maco_v3.zip" -DestinationPath "E:\xampp\htdocs\maco" -Force
```

---

## Paso 4 — Crear carpeta para temporales del OCR

```powershell
New-Item -ItemType Directory -Force -Path "E:\xampp\htdocs\maco\storage\app\ocr_tmp"
```

---

## Paso 5 — Limpiar cachés de Laravel

```powershell
cd E:\xampp\htdocs\maco
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan config:clear
```

---

## Paso 6 — Reiniciar Apache

Desde el panel de control de XAMPP: **Stop → Start** en Apache.
**Importante**: si no reinicias, opcache puede mantener las clases viejas en memoria.

---

## Paso 7 — Verificar rutas registradas

```powershell
php artisan route:list --columns=method,uri | Select-String "validador"
```

Debe mostrar al menos:
```
GET|HEAD  validador
POST      validador-procesar
POST      validador-asociar
GET|HEAD  validador-sellout-xls
POST      validador-sellout-xls-procesar
POST      validador-sellout-xls-confirmar
GET|HEAD  validador-sellout-xls-plantilla
```

---

## Paso 8 — Pruebas funcionales

| # | Pantalla | Qué probar |
|---|---|---|
| 1 | Menu SellOut | Debe aparecer **"Validador SellOut XLS"** como link nuevo |
| 2 | Validar Carga (Fase 2) | Subir un JPG (ej. Clinique de la prueba) — debe detectar productos vía OCR |
| 3 | Validar Carga (Fase 2) | Subir un PDF imagen (ej. Fragancias.pdf de Dianey) — Ghostscript debe convertir y OCR debe extraer |
| 4 | Validar Carga (Fase 2) | Subir PDF de Dulcinea — debe detectar `PDF_DULCINEA` con 67 productos |
| 5 | Validador SellOut XLS | Subir un Excel SellOut — debe mostrar resumen y filas con problemas |
| 6 | Validador SellOut XLS | Click **"Generar plantilla SellOut"** — descarga Excel con header negro, productos desde fila 17, subtotales por marca, dropdown OLLE |
| 7 | Validador SellOut XLS | Re-subir el Excel pre-llenado → debe mostrar 0 problemas |

---

## Plan de Rollback

Si algo falla:

1. **Restaurar las 4 carpetas** desde los `.backup_pre_v3`:
   ```powershell
   cd E:\xampp\htdocs\maco
   Remove-Item app, resources, routes, vendor -Recurse -Force
   Rename-Item app.backup_pre_v3 app
   Rename-Item resources.backup_pre_v3 resources
   Rename-Item routes.backup_pre_v3 routes
   Rename-Item vendor.backup_pre_v3 vendor
   ```
2. Limpiar cachés + reiniciar Apache.

Eso restaura el estado del deploy v2.

> **BD**: este deploy NO toca BD, así que no hay nada que revertir ahí.

---

## Después del despliegue

- Avisa a la gerente: **"Generar plantilla SellOut"** en Validador SellOut XLS resuelve los errores de códigos abreviados.
- Si el OCR funciona lento la primera vez, es normal — Tesseract carga el modelo de idioma en memoria.
- Conserva los `*.backup_pre_v3` por 1-2 semanas. Si todo va bien:
  ```powershell
  Remove-Item E:\xampp\htdocs\maco\app.backup_pre_v3, resources.backup_pre_v3, routes.backup_pre_v3, vendor.backup_pre_v3 -Recurse -Force
  ```
