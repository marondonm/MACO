# Despliegue de Producción v5 — Mejoras UX en Cargar SellOut

**Fecha:** 2026-06-09
**Hecho por:** Miguel Rondón

---

## Qué incluye este despliegue

Despliegue **muy pequeño y de bajo riesgo**. Solo 2 archivos modificados, sin cambios de BD ni de dependencias.

### Mejoras a la pantalla "Cargar SellOut"

1. **Fecha del corte persistente entre cargas**
   - Se guarda en `sessionStorage` del navegador (clave `selloutFechaCorte`)
   - Persiste mientras la pestaña del navegador esté abierta
   - Sobrevive a recargas, logout/login, navegación a otras pantallas
   - Se borra al cerrar la pestaña/ventana

2. **Acumular archivos de varias carpetas**
   - Reemplazo del `bootstrap-fileinput` por un **drop zone custom**
   - Conserva el comportamiento **arrastrar y soltar** que ya conocía la gerente
   - Cada nueva selección/arrastre **se agrega** a la lista (no reemplaza)
   - Lista visual con cada archivo (nombre + KB) y botón X para quitar individualmente
   - Botón **"Limpiar archivos"** para vaciar todo
   - Contador en el botón Enviar: `Enviar (12)`
   - Solo acepta `.xlsx` y `.xls`; ignora otros formatos
   - Evita duplicados por nombre + tamaño

### Fix del manejo de errores en `id_prod()`

Antes: si un Excel traía un producto que no estaba en BD y el `crear_producto()` fallaba (por cualquier razón: campo NOT NULL, MySQL caído, etc.), un `dd($res)` cortaba **toda la ejecución** mostrando una pantalla con debug.

Ahora: lanza una excepción descriptiva con el detalle del producto y el caller la captura. Resultado:
- La carga **NO se detiene**: si solo 1 archivo falla, los demás siguen procesándose
- Banner rojo con mensaje claro: `"No se pudo crear/encontrar producto [01234567] 'X PRODUCT' - Marca: Y / Línea: Z. Causa: SQLSTATE..."`
- La gerente sabe **qué producto** falló y **por qué** (incluyendo si es problema de MySQL caído como vimos hoy)

---

## ⚠️ Pre-requisitos

✓ NO requiere cambios de BD
✓ NO requiere composer install
✓ NO toca .env
✓ NO requiere instalar binarios

---

## Paso 1 — Backup

Recomendado aunque sea pequeño:

```powershell
Compress-Archive -Path "E:\xampp\htdocs\maco\app","E:\xampp\htdocs\maco\resources" -DestinationPath "D:\backup_maco_pre_v5_$(Get-Date -Format yyyy-MM-dd).zip"
```

---

## Paso 2 — Copiar archivos

### Solo 2 archivos cambiaron

| Tipo | Archivo |
|---|---|
| 🔄 Modificado | `app/Http/Controllers/SellOutController.php` |
| 🔄 Modificado | `resources/views/loadsellout.blade.php` |

### Método A — Copiar solo estos 2 archivos (más rápido)

Desde tu PC dev al servidor (USB/red), copia exactamente:
- `C:\xampp\htdocs\MACOCOMP\maco\app\Http\Controllers\SellOutController.php`
- `C:\xampp\htdocs\MACOCOMP\maco\resources\views\loadsellout.blade.php`

A las rutas equivalentes en el servidor.

### Método B — robocopy/zip de toda la app + resources (como deploys anteriores)

En tu PC dev:
```powershell
Compress-Archive -Path "C:\xampp\htdocs\MACOCOMP\maco\app","C:\xampp\htdocs\MACOCOMP\maco\resources" -DestinationPath "C:\temp\maco_v5.zip" -Force
```

En el servidor:
```powershell
cd E:\xampp\htdocs\maco
Rename-Item app app.backup_pre_v5
Rename-Item resources resources.backup_pre_v5
Expand-Archive -Path "E:\temp\maco_v5.zip" -DestinationPath "E:\xampp\htdocs\maco" -Force
```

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

Panel XAMPP → Apache → **Stop → Start**

---

## Paso 5 — Pruebas funcionales

| # | Qué probar |
|---|---|
| 1 | Entrar a **SellOut → Cargar**. Verificar que aparece el **drop zone azul/gris** con "Arrastre y suelte aquí los archivos…" |
| 2 | Arrastrar 5 archivos `.xlsx` desde una carpeta → deben aparecer en la lista de abajo |
| 3 | Arrastrar 5 archivos `.xlsx` desde **otra carpeta** → se agregan a los anteriores (NO reemplazan); contador `(10)` en botón Enviar |
| 4 | Click en la **X roja** de un archivo → debe quitarse |
| 5 | Click en **"Limpiar archivos"** → debe vaciar todo |
| 6 | Click en el área o botón **"Examinar…"** → debe abrir el file picker |
| 7 | Poner una fecha, cargar archivos, **Enviar** → al recargar, la fecha sigue ahí |
| 8 | Si por casualidad un Excel trae un producto que no está en BD, debe ver banner rojo con detalle (no pantalla negra de dd) |

---

## Plan de Rollback

Si algo falla:

```powershell
cd E:\xampp\htdocs\maco
Remove-Item app, resources -Recurse -Force
Rename-Item app.backup_pre_v5 app
Rename-Item resources.backup_pre_v5 resources
php artisan view:clear; php artisan cache:clear
```

Reinicia Apache. Vuelves al estado del deploy v4.

> **BD**: este deploy NO toca BD, así que no hay nada que revertir ahí.

---

## Después del despliegue

- Avisa a la gerente: ya puede arrastrar archivos de **varias carpetas** sin perder los anteriores
- La **fecha de corte** se mantiene mientras la pestaña esté abierta
- Si un Excel tiene un producto faltante, ahora ve mensaje claro en vez de pantalla negra
- Conserva los `*.backup_pre_v5` por 1-2 semanas:
  ```powershell
  Remove-Item E:\xampp\htdocs\maco\app.backup_pre_v5, resources.backup_pre_v5 -Recurse -Force
  ```
