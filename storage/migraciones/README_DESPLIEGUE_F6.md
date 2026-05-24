# Despliegue F6 — Reporte Comisión por Compañía (RRHH)

Fecha: 2026-05-23
Hecho por: Miguel Rondón

---

## Qué incluye F6

Reporte agregado de comisiones por **Compañía → Marca**, separado en dos pestañas:
- **TF (Tierra Firme)**: ventas de consultoras NO Margarita.
- **IM (Isla de Margarita)**: ventas de consultoras de Margarita.

Pantalla web con vista previa + exportación a Excel de 2 hojas. Lee del cálculo v2 (`so_comision_v2`).

---

## ✅ Buenas noticias del despliegue

- **NO requiere SQL** — no toca BD, no crea tablas, no añade columnas.
- **NO requiere migraciones**.
- **NO requiere correr seeders**.
- Solo: copiar 3 archivos nuevos y sobrescribir 2 modificados.

Tiempo estimado: 5 minutos.

---

## Paso 1 — Backup preventivo

Antes de sobrescribir, **respalda los 2 archivos modificados** en el servidor. Esto te da rollback inmediato si algo sale mal:

En el servidor (por RDP), copia a una carpeta segura:
```
routes\web.php                          → routes\web.php.backup_f6
resources\views\menu.blade.php          → resources\views\menu.blade.php.backup_f6
```

Si algo falla, restauras estos 2 y todo vuelve atrás.

---

## Paso 2 — Copiar archivos al servidor

### Archivos NUEVOS (no existen en el servidor)

| Archivo | Ruta destino |
|---|---|
| `app\Http\Controllers\ComisionCompaniaController.php` | Igual ruta en el servidor |
| `app\Exports\ComisionCompaniaExport.php` | Igual ruta en el servidor |
| `resources\views\comision_compania.blade.php` | Igual ruta en el servidor |

### Archivos MODIFICADOS (sobrescribir los del servidor)

| Archivo | Qué cambia |
|---|---|
| `routes\web.php` | Se agregaron 3 rutas para F6 al final |
| `resources\views\menu.blade.php` | Se agregó el link "Comisión por Compañía (RRHH)" bajo Reportes |

**IMPORTANTE**: NO toques `.env`, `vendor/`, `storage/`.

---

## Paso 3 — Limpiar cachés de Laravel en el servidor

Después de copiar los archivos, abre PowerShell en el servidor (en la carpeta del proyecto) y ejecuta:

```powershell
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

Esto asegura que Laravel detecte las nuevas rutas y la vista nueva.

---

## Paso 4 — Verificar que las rutas se registraron

En la misma terminal del servidor:

```powershell
php artisan route:list --columns=method,uri | Select-String "comision-compania"
```

Debe mostrar exactamente:
```
GET|HEAD  comision-compania
GET|HEAD  comision-compania-exportar
GET|HEAD  comision-compania-obtener
```

Si NO aparecen → falta copiar el archivo `routes\web.php` o no se limpió el caché.

---

## Paso 5 — Probar en el navegador

1. Entra al sistema de producción.
2. Menú → **Sell Out** → **Reportes** → **Comisión por Compañía (RRHH)**.
3. Selecciona un mes que YA tenga calculada la comisión v2 (si no lo tienes calculado, primero corre el cálculo desde *Comisiones v2 (Nuevo)*).
4. Verifica que se muestren las 2 pestañas TF e IM con sus compañías.
5. Clic en **Exportar Excel** y abre el archivo. Debe tener 2 pestañas con formato similar al Excel que ya enviaba RRHH.

---

## Plan de contingencia (rollback)

Si algo falla:

1. **Borra** los 3 archivos NUEVOS:
   - `app\Http\Controllers\ComisionCompaniaController.php`
   - `app\Exports\ComisionCompaniaExport.php`
   - `resources\views\comision_compania.blade.php`

2. **Restaura** los 2 backups del Paso 1:
   - `routes\web.php.backup_f6` → `routes\web.php`
   - `resources\views\menu.blade.php.backup_f6` → `resources\views\menu.blade.php`

3. Limpia cachés:
   ```
   php artisan route:clear
   php artisan view:clear
   ```

Todo vuelve al estado anterior. F6 no toca BD así que la data está intacta.

---

## Después del despliegue

- Avisa a Mercadeo / RRHH que pueden generar el reporte desde el sistema.
- Recordatorio: para que el reporte tenga datos, primero debe correrse "Comisiones v2 (Nuevo)" para el periodo. La pantalla F6 muestra un aviso amarillo si no hay cálculo del mes.
