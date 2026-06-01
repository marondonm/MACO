# Despliegue de Producción v2 — MACO SellOut

**Fecha:** 2026-05-29
**Hecho por:** Miguel Rondón

---

## Qué incluye este despliegue

Tanda grande, agrupa todo lo desarrollado **después** del despliegue F6 (Reporte Comisión por Compañía).

### 1. Base de datos
- Tabla nueva: `so_forma_pago` con 4 entradas base
- Columnas nuevas en `so_consultores`: `id_forma_pago`, `banco`, `cuenta`, `telefono`, `ciudad`
- Columnas nuevas en `so_products`: `cod_barra2`, `cod_barra3`, `cod_barra4`, `cod_barra5` (con índices)
- Columna nueva en `so_categoria_gr`: `orden` (con índice)
- 3 categorías nuevas: **FRAGANCIAS VICTORINOX**, **CHANEL**, **COTY**
- 12 marcas reasignadas a las nuevas categorías
- 2 categorías obsoletas eliminadas (`FRAGANCIAS MACOSARTO PRESTIGE`, `FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA`)
- Datos consolidados de **77 consultores** (forma de pago, ciudad, banco, cuenta, teléfono)

### 2. Funcionalidades nuevas
- **Pantalla Formas de Pago** (CRUD del catálogo)
- **Consultores ampliados**: forma de pago, banco, cuenta, teléfono, ciudad en la pantalla
- **Productos**: campo segmento + columnas alternas de código de barras (`cod_barra2..5`)
- **Validador PDF/Excel** de reportes de tienda vs reportes de consultora (Fase 1)
- **Importador de cuotas formato bloqueado** (Excel de la gerente con cuadrículas combinadas)
- **Plantilla de cuotas** descargable en el mismo formato bloqueado
- **Reporte de cuotas cargadas** por gerente regional (matriz tienda × categoría con totales)
- **Coordinador Regional** en pantalla Tiendas (campo `id_coor_reg`)
- **Categorías** ordenadas por campo `orden` en reportes Cobertura GR (Resumen y Detalle)

### 3. Correcciones
- Bug `dd($request)` en TasaController (form de tasa no funcionaba)
- Permisos SellOut unificados a 2 niveles (`verSel` para ver, `addSel` para CRUD)

---

## ⚠️ Pre-requisitos críticos

1. **Backup completo de la BD `maco`** con Navicat antes de tocar nada.
   - Doble-click sobre la base, **Dump SQL File → Structure + Data**, guardar con fecha.
2. **Backup de la carpeta del proyecto** (al menos `app/`, `resources/`, `routes/`, `database/`) por si hay que rollback.
3. Cerciorarse de que **nadie esté usando el sistema** durante el despliegue (avisa a Mercadeo/RRHH).

---

## Paso 1 — Backup

### 1a. BD con Navicat (lo haces tú)
- Conexión producción → BD `maco` → click derecho → **Volcar SQL → Estructura + datos**
- Guardar como `maco_backup_pre_v2_AAAA-MM-DD.sql` en lugar seguro

### 1b. Carpeta del proyecto
En el servidor:
```powershell
# Ejemplo: respaldar a la unidad D:\
Compress-Archive -Path "C:\xampp\htdocs\MACOCOMP\maco\app","C:\xampp\htdocs\MACOCOMP\maco\resources","C:\xampp\htdocs\MACOCOMP\maco\routes","C:\xampp\htdocs\MACOCOMP\maco\database" -DestinationPath "D:\backup_maco_pre_v2_$(Get-Date -Format yyyy-MM-dd).zip"
```

---

## Paso 2 — Aplicar el SQL

1. Copia `storage/migraciones/migracion_produccion_v2.sql` al servidor (ruta equivalente).
2. Desde Navicat, conectado a la BD `maco` de producción:
   - **Herramientas → Ejecutar archivo SQL**
   - Selecciona `migracion_produccion_v2.sql`
   - Ejecutar
3. Al final del log verás 5 bloques de **=== Verificaciones ===**:
   - **Categorías finales**: 9 categorías con `orden` 1..9
   - **Conteo marcas por categoría**: FRAGANCIAS MACOSARTO=37, PUIG PRESTIGE=5, LIFE STYLE=5, OLLE=1, ESTEE LAUDER=1, CLINIQUE=1, FRAGANCIAS VICTORINOX=1, CHANEL=1, COTY=9
   - **Formas de pago**: 4 entradas
   - **Consultores con datos cargados**: ~77 con forma_pago/ciudad, 16 con banco/cuenta, 6 con telefono
   - **Columnas alternas en so_products**: contador (puede ser 0 si nunca asignaste alternos en producción — es normal)

> El SQL es **idempotente**: si por accidente lo corres dos veces no rompe nada. Solo aplica cambios faltantes.

---

## Paso 3 — Copiar archivos al servidor

### Archivos NUEVOS (no existen aún en el servidor)

| Carpeta | Archivos |
|---|---|
| `app/Http/Controllers/` | `FormaPagoController.php`, `ComisionV2Controller.php`, `ValidadorController.php`, `CuotaImportController.php` |
| `app/Exports/` | `ComisionV2Export.php`, `PlantillaCuotasExport.php` |
| `app/Services/` | `ValidadorParser.php` |
| `app/Imports/` | `CuotasImport.php` *(si no estaba)* |
| `resources/views/` | `formas_pago.blade.php`, `comisiones_v2.blade.php`, `validador.blade.php`, `cuotas_importar.blade.php`, `cuotas_reporte.blade.php` |
| `database/migrations/` | Las 5 migraciones nuevas *(NO se corren, solo se copian)* |
| `database/seeders/` | `ConsultorDatosSeeder.php` *(opcional — los datos ya vienen en el SQL)* |

### Archivos MODIFICADOS (sobrescribir los del servidor)

| Archivo | Qué cambia |
|---|---|
| `routes/web.php` | Rutas nuevas para Formas de Pago, Validador, Cuotas, Comisiones v2 |
| `resources/views/menu.blade.php` | Links de menú nuevos |
| `resources/views/layouts/admin.blade.php` | Si la versión de pruebas tiene cambios visuales |
| `app/Http/Controllers/TiendaController.php` | Agrega manejo de `id_coor_reg` |
| `resources/views/tiendas.blade.php` | Dropdown de Coordinador Regional |
| `app/Http/Controllers/ConsultorController.php` | Agrega forma_pago, banco, cuenta, teléfono, ciudad |
| `resources/views/consultores.blade.php` | Nuevos campos en form/listado |
| `app/Http/Controllers/ProductosController.php` | Agrega cod_barra2..5 y segmento |
| `resources/views/productos.blade.php` | Nuevos campos en form |
| `app/Http/Controllers/SellOutController.php` | Match por cod_barra2..5 + multi-consultora |
| `app/Http/Traits/SellOuFunc.php` | Helpers de match por código alterno |
| `app/Http/Controllers/CoberturaGRController.php` | Orden por categoría.`orden` |
| `app/Exports/CoberturaGRResumenExport.php` | Orden por categoría.`orden` |
| `app/Exports/CoberturaGRDetalleExport.php` | Orden por categoría.`orden` |
| `app/Http/Controllers/TasaController.php` | Fix bug `dd($request)` |
| `resources/views/cobertura_gr.blade.php` | Ajustes visuales |
| `resources/views/loadsellout.blade.php` | Ajustes upload |
| `resources/views/reports/sellout.blade.php` | Ajustes reporte |

**Ruta canónica de cada archivo**: copiar a la ruta equivalente en el servidor.

**⚠️ NO TOCAR**:
- `.env` (queda con sus credenciales de producción)
- `storage/` excepto agregar el nuevo archivo de migración
- `vendor/` (sólo si cambiaron dependencias de composer, en este despliegue NO)

---

## Paso 4 — Limpiar cachés de Laravel

En el servidor, PowerShell desde la carpeta del proyecto:

```powershell
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan config:clear
```

---

## Paso 5 — Verificar rutas registradas

```powershell
php artisan route:list --columns=method,uri | Select-String "validador|cuotas|forma-pago|comision-v2"
```

Debe mostrar al menos:
```
GET|HEAD  validador
POST      validador-procesar
GET|HEAD  cuotas-importar
GET|HEAD  cuotas-plantilla
GET|HEAD  cuotas-reporte
POST      cuotas-previsualizar
POST      cuotas-confirmar
GET|HEAD  formas-pago
POST      formas-pago-guardar
GET|HEAD  comisiones-v2
```

---

## Paso 6 — Pruebas funcionales

| # | Pantalla | Qué probar |
|---|---|---|
| 1 | Tiendas | Editar una tienda, asignarle Coordinador Regional, guardar, validar que aparece en el listado |
| 2 | Consultores | Editar uno con datos: banco/cuenta/forma_pago/ciudad/teléfono |
| 3 | Productos | Editar un producto, verificar campos `cod_barra2..5` y segmento |
| 4 | Formas de Pago | Listar (deben aparecer 4), agregar una nueva, eliminar |
| 5 | Validador | Subir un PDF de tienda + Excel de consultora, ver matches/diferencias |
| 6 | Importar Cuotas | Descargar plantilla (Mayo 2026), debe traer el formato bloqueado |
| 7 | Importar Cuotas | Subir un archivo de cuotas, ver previa, confirmar |
| 8 | Cuotas Reporte | Click **Ver cuotas cargadas**, verifica matriz tienda × categoría |
| 9 | Cobertura GR | Generar reporte, validar que las columnas salen en orden 1..9 |
| 10 | Comisiones v2 | Calcular comisión de un mes |

---

## Plan de Rollback

Si algo sale catastróficamente mal:

1. **Restaurar BD** desde el backup hecho en Paso 1a (Navicat → Ejecutar archivo SQL del dump).
2. **Restaurar archivos** desde el zip del Paso 1b (descomprimir encima del proyecto).
3. Limpiar cachés:
   ```powershell
   php artisan route:clear; php artisan view:clear; php artisan cache:clear; php artisan config:clear
   ```

Eso te deja exactamente como antes del despliegue.

---

## Después del despliegue

- Avisa a Mercadeo: pueden usar **Importar Cuotas** con la plantilla nueva.
- Avisa a RRHH: la pantalla de Consultores ahora muestra forma de pago/banco/cuenta.
- Recordatorio: las cuentas/bancos que aún están en NULL los completas en producción a medida que la gerente entregue la información.
- El **validador PDF/Excel** está como Fase 1 — sigue mejorando con cada formato nuevo que aparezca.
