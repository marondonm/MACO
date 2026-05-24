# Despliegue a Producción — Rediseño de Comisiones (F1 a F5)

Fecha: 2026-05-23
Hecho por: Miguel Rondón

---

## Resumen de lo que vamos a hacer en producción

1. **Backup completo de la BD de producción** (ya lo hiciste, perfecto).
2. **Copiar archivos PHP nuevos/modificados** al servidor (por RDP).
3. **Ejecutar UN solo archivo SQL** en Navicat conectado a producción.
4. **Verificar en el navegador** que todo funciona.

Tiempo estimado: 15-20 minutos.

---

## Paso 1 — Backup de producción (cuando estés a punto de aplicar)

Hazlo INMEDIATAMENTE antes del cambio. Es tu seguro:

- En Navicat conectado a producción → click derecho sobre la BD → **Backup** → **New Backup**.
- Espera a que termine y verifica que se generó el archivo.

---

## Paso 2 — Copiar archivos PHP al servidor por RDP

**Carpeta destino en producción**: la misma estructura que tu proyecto local
(probablemente `c:\xampp\htdocs\MACOCOMP\maco\` o similar).

### Archivos NUEVOS a copiar

```
app\Http\Controllers\SegmentoController.php
app\Http\Controllers\CategoriaGrController.php
app\Http\Controllers\IncentivoMarcaController.php
app\Http\Controllers\CuotaTiendaController.php
app\Http\Controllers\CuotaImportController.php
app\Http\Controllers\ComisionV2Controller.php
app\Http\Controllers\CoberturaGRController.php

app\Imports\CuotasImport.php

app\Exports\PlantillaCuotasExport.php
app\Exports\ComisionV2Export.php
app\Exports\CoberturaGRResumenExport.php
app\Exports\CoberturaGRDetalleExport.php

resources\views\segmentos.blade.php
resources\views\categorias_gr.blade.php
resources\views\incentivos.blade.php
resources\views\cuotas.blade.php
resources\views\cuotas_importar.blade.php
resources\views\comisiones_v2.blade.php
resources\views\cobertura_gr.blade.php

database\migrations\2026_05_21_161801_create_so_categoria_gr_table.php
database\migrations\2026_05_21_161802_create_so_categoria_gr_marca_table.php
database\migrations\2026_05_21_161803_create_so_segmento_table.php
database\migrations\2026_05_21_161804_create_so_incentivo_marca_table.php
database\migrations\2026_05_21_161805_create_so_cuota_tienda_table.php
database\migrations\2026_05_21_161806_add_segmento_and_incentivo_columns.php
database\migrations\2026_05_23_120000_create_so_comision_v2_table.php

database\seeders\ComisionesV2Seeder.php
```

### Archivos MODIFICADOS a sobrescribir

```
routes\web.php
resources\views\menu.blade.php
resources\views\loadsellout.blade.php
resources\views\layouts\admin.blade.php
resources\views\reports\sellout.blade.php

app\Http\Controllers\SellOutController.php
app\Http\Controllers\TasaController.php
app\Http\Traits\SellOuFunc.php
```

### Sugerencia práctica para copiar

La forma más rápida: comprime la carpeta `c:\xampp\htdocs\MACOCOMP\maco\` ENTERA en tu equipo local
(EXCLUYENDO `storage`, `vendor`, `node_modules` y `.env`), súbela por RDP, y descomprime sobre la
carpeta de producción. Va a sobrescribir solo lo que cambió. No toca `.env` ni `vendor`.

**IMPORTANTE**: NO sobrescribas el archivo `.env` de producción. Tiene la conexión a la BD de prod
y otros valores que no deben tocarse.

---

## Paso 3 — Ejecutar el SQL en Navicat → Producción

1. Abre Navicat conectado a producción.
2. **Click derecho sobre la BD** de producción → **Run SQL File...** (o "Ejecutar archivo SQL").
3. Selecciona el archivo: `storage\migraciones\migracion_produccion.sql`
4. Confirma. Espera a que termine.

Salida esperada:
- Si el SQL es la primera vez que corre → muchos mensajes de "Query OK".
- Si vuelves a ejecutarlo (no es necesario) → verás "ya existe" en algunos casos. **No es error**.

NO debe aparecer ningún error rojo. Si aparece alguno, **DETENTE** y avísame antes de seguir.

---

## Paso 4 — Verificación post-migración

En Navicat ejecuta estas queries para confirmar:

```sql
SELECT '8 categorías:', COUNT(*) FROM so_categoria_gr;
SELECT '61 marcas asignadas:', COUNT(*) FROM so_categoria_gr_marca;
SELECT '9 segmentos OLLE:', COUNT(*) FROM so_segmento;
SELECT '9 incentivos OLLE:', COUNT(*) FROM so_incentivo_marca;
SELECT 'OLLE tiene_incentivo=1:', id, marca, tiene_incentivo FROM so_marca WHERE marca='OLLE';
SELECT 'Marcas 77 y 78:', id, marca FROM so_marca WHERE id IN (77,78);
```

Los conteos deben dar exactamente: 8, 61, 9, 9, 1 fila con tiene_incentivo=1, 2 filas (77, 78).

---

## Paso 5 — Validar en el navegador

Entra al sistema de producción con tu usuario admin y verifica:

1. **Sell Out → Configurar → Categorías Gte. Reg.** → debe mostrar las 8 categorías.
2. **Sell Out → Configurar → Segmentos** → 9 segmentos de OLLE.
3. **Sell Out → Configurar → Incentivos por Marca** → 9 tarifas.
4. **Sell Out → Configurar → Cuotas de Tienda** → vacío (carga después).
5. **Sell Out → Configurar → Importar Cuotas (Excel)** → pantalla carga, descarga plantilla funciona.
6. **Sell Out → Comisiones v2 (Nuevo)** → carga, dice "No hay cálculo guardado para este periodo".
7. **Sell Out → Reportes → Cobertura Gte. Regional** → carga con pestañas Resumen/Detalle.
8. **Sell Out → Cargar** → cargar un SellOut funciona como siempre.

Si algo NO funciona, revisa:
- Que copiaste TODOS los archivos de la lista.
- Que las rutas no tienen typos.
- Que el `routes/web.php` está actualizado.

---

## Plan de contingencia (rollback)

Si algo sale mal y quieres volver al estado anterior:

1. En Navicat: **Restore** del backup que hiciste en el Paso 1.
2. En el servidor: borra los archivos NUEVOS y restaura los MODIFICADOS desde un backup
   previo del proyecto (o desde git si tienes el repo).

---

## Después del despliegue exitoso

1. Avisa a Mercadeo que pueden empezar a:
   - Cargar cuotas (manual o por Excel).
   - Llenar la columna R del Excel de SellOut con el segmento (cuando aplique).
2. Cuando tengan cuotas y data del mes, pueden correr "Comisiones v2 (Nuevo)" para ver
   el cálculo con incentivos.
3. El SP viejo `calculo_comision` y la pantalla original "Comisiones" siguen funcionando
   por compatibilidad. Pueden coexistir indefinidamente.
