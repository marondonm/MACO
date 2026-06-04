# Despliegue de Producción v4 — Parsers nuevos para Validador SellOut

**Fecha:** 2026-06-04
**Hecho por:** Miguel Rondón

---

## Qué incluye este despliegue

Despliegue **pequeño y de bajo riesgo**. No hay cambios de BD ni dependencias nuevas. Solo se mejora el motor del Validador SellOut y se agrega la opción de cuotas para tiendas propias.

### Mejoras al Validador SellOut Carga

5 parsers nuevos para formatos que antes daban error:

| Parser | Cubre tiendas | Archivos típicos |
|---|---|---|
| **PDF_LATIS** | Lagunita, San Ignacio, Zulia, Ciudad Jardín, Premiere VIP, Aromas Margarita, Metrópoli, Las Villas Caribe/Margarita, Stands Caribe | "Productos vendidos.Pdf", "GLOBAL MES X.pdf" |
| **XLSX_VENDEDOR** | Glam Eclat (8 tiendas) + MAC | "Ventas por Vendedor X.xlsx" |
| **PDF_VILLAS_FAN** | Villas FAN | "VILLAS FAN VENTAS X.pdf" |
| **XLSX_DIANEY_SAMBIL** | Dianey Sambil | "REPORTE/REPORTES DE X.xlsx" |
| **PDF_MORRIS** | El Yaque + Mas de El Yaque | "Morris ventas X.pdf" |

**Total: ~70 archivos del lote de abril 2026 que ahora se procesan automáticamente.**

### Mejoras al matching (Validador Carga)

- **Normalización de códigos sin guiones**: `0-1094-001` matchea con `01094001`
- **Mapa BD ampliado**: prueba contra `cod_solomon`, `cod_mgta`, `ref_prov` además de `cod_barra1..5`
- **Reconciliación bidireccional**: si la consultora encuentra match en BD por un código alternativo, la tienda se mueve a esa misma llave (y viceversa)
- **Tracking de archivos**: cada producto en "Solo Tienda" / "Solo Consultora" muestra de qué archivo viene

### Importar Cuotas — Tiendas propias

- Nueva opción **"Tiendas propias"** en la pantalla **Importar Cuotas** (Sell Out → Importar Cuotas)
- Switch al inicio: **Regular** (formato bloqueado existente) o **Tiendas propias** (formato simple)
- Plantilla simple para tiendas propias: 3 columnas (Código, Tienda, Cuota OLLE)
- Solo carga cuotas de OLLE para las tiendas con `id_cadena=6` (TIENDAS PROPIAS — GLAM/ECLAT)
- Las cuotas se guardan en la misma tabla `so_cuota_tienda` (compatible con reportes existentes)

---

## ⚠️ Pre-requisitos

✓ **Tesseract OCR** y **Ghostscript** ya están instalados (desde el deploy v3).
✓ **NO requiere cambios de BD**.
✓ **NO requiere `composer install`** (no se agregaron dependencias).
✓ **NO toca `.env`**.

---

## Paso 1 — Backup

Recomendado aunque el deploy sea pequeño:

```powershell
Compress-Archive -Path "E:\xampp\htdocs\maco\app","E:\xampp\htdocs\maco\resources","E:\xampp\htdocs\maco\routes" -DestinationPath "D:\backup_maco_pre_v4_$(Get-Date -Format yyyy-MM-dd).zip"
```

> **No necesitas respaldar vendor/** porque no cambió.

---

## Paso 2 — Copiar archivos

### Solo 6 archivos cambiaron

| Tipo | Archivo |
|---|---|
| **Nuevo** | `app/Exports/PlantillaCuotasPropiasExport.php` |
| **Modificado** | `app/Http/Controllers/CuotaImportController.php` |
| **Modificado** | `app/Http/Controllers/ValidadorController.php` |
| **Modificado** | `app/Services/ValidadorParser.php` |
| **Modificado** | `resources/views/cuotas_importar.blade.php` |
| **Modificado** | `resources/views/validador.blade.php` |

### Método A — robocopy /MIR (recomendado, igual que despliegues anteriores)

En tu PC dev:
```powershell
Compress-Archive -Path "C:\xampp\htdocs\MACOCOMP\maco\app","C:\xampp\htdocs\MACOCOMP\maco\resources","C:\xampp\htdocs\MACOCOMP\maco\routes" -DestinationPath "C:\temp\maco_v4.zip" -Force
```

En el servidor:
```powershell
cd E:\xampp\htdocs\maco

# Backup rápido
Rename-Item app app.backup_pre_v4
Rename-Item resources resources.backup_pre_v4
Rename-Item routes routes.backup_pre_v4

# Descomprimir el zip de dev
Expand-Archive -Path "E:\temp\maco_v4.zip" -DestinationPath "E:\xampp\htdocs\maco" -Force
```

### Método B — Copiar solo los 6 archivos

Si prefieres ser quirúrgico, copia solo los 6 archivos listados arriba a sus rutas equivalentes en el servidor.

---

## Paso 3 — Limpiar cachés de Laravel

```powershell
cd E:\xampp\htdocs\maco
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan config:clear
```

---

## Paso 4 — Reiniciar Apache

Desde el panel de control de XAMPP: **Stop → Start** en Apache.

**Importante**: si no reinicias, opcache puede mantener las clases viejas en memoria.

---

## Paso 5 — Pruebas funcionales

| # | Pantalla | Qué probar |
|---|---|---|
| 1 | Validar Carga | Subir el conjunto **Las Villas Caribe** (5 PDFs LATIS + Excels consultoras). Debe procesarse sin errores y mostrar ~166 productos / 274 unidades del lado tienda |
| 2 | Validar Carga | Subir **Glam Eclat Cerro Verde** (Ventas por Vendedor + 12 Excels consultoras). Debe mostrar 216/314 productos del lado tienda y matchear la mayoría con consultora |
| 3 | Validar Carga | Subir **Villas FAN** (4 PDFs + Excels consultoras). Debe mostrar 53/72 del lado tienda |
| 4 | Validar Carga | Subir **Dianey Sambil** (4 reportes + Excel consultora). Debe mostrar 153/342 del lado tienda |
| 5 | Validar Carga | Verificar que en "Solo Tienda" y "Solo Consultora" aparece la columna **"Archivo(s)"** con el nombre del archivo origen |
| 6 | Importar Cuotas | Marcar **"Tiendas propias"** → seleccionar mes/año → **Descargar plantilla** → debe bajar el .xlsx simple con 9 tiendas GLAM ECLAT |
| 7 | Importar Cuotas | Llenar la plantilla con algunas cuotas OLLE → subir → vista previa → confirmar |
| 8 | Cuotas Reporte | Verificar que las cuotas de tiendas propias aparezcan en el reporte por gerente regional |

---

## Plan de Rollback

Si algo sale mal:

```powershell
cd E:\xampp\htdocs\maco
Remove-Item app, resources, routes -Recurse -Force
Rename-Item app.backup_pre_v4 app
Rename-Item resources.backup_pre_v4 resources
Rename-Item routes.backup_pre_v4 routes

php artisan route:clear; php artisan view:clear; php artisan cache:clear
```

Reinicia Apache. Vuelves al estado del deploy v3.

> **BD**: este deploy NO toca BD, así que no hay nada que revertir ahí.

---

## Después del despliegue

- Avisa a la gerente: los archivos LATIS, Villas FAN, Dianey Sambil, Morris, Glam Eclat ahora procesan automáticamente.
- Las tiendas propias (GLAM/ECLAT) ya pueden cargar cuotas OLLE desde la pantalla **Importar Cuotas** con el switch **"Tiendas propias"**.
- Recordatorio: para mejorar el match en tiendas propias Glam Eclat, sería ideal pedirle a las gerentes regionales que incluyan **Cod. Barra** en sus reportes (actualmente solo traen Referencia/Cod. Solomon).
- Conserva los `*.backup_pre_v4` por 1-2 semanas. Si todo va bien:
  ```powershell
  Remove-Item E:\xampp\htdocs\maco\app.backup_pre_v4, resources.backup_pre_v4, routes.backup_pre_v4 -Recurse -Force
  ```
