# Despliegue de Producción v6 — Pantalla Mantenimiento de Cadenas

**Fecha:** 2026-06-09
**Hecho por:** Miguel Rondón

---

## Qué incluye este despliegue

Despliegue **muy pequeño**. Nueva pantalla de mantenimiento para gestionar las cadenas (`so_cadena`) desde el sistema, sin tener que tocar BD.

### Pantalla nueva: Cadenas

**Menú:** SellOut → Configurar → Cadenas

- **Listado** ordenado alfabéticamente con columna **N° TIENDAS** (cuántas tiendas tiene asignadas cada cadena)
- **Crear** cadena (nombre se guarda automáticamente en MAYÚSCULAS)
- **Editar** nombre de cadena
- **Eliminar** con doble protección:
  - Si la cadena tiene tiendas asociadas → bloquea con aviso y muestra cuántas
  - Si está vacía → pide confirmación
- **Validación de duplicados** (no permite 2 cadenas con el mismo nombre)
- **Log de auditoría**: cada acción se registra (C/U/D) en la tabla `log`

### Caso de uso inmediato

La gerente puede cambiar el nombre de **TIENDAS PROPIAS → GLAM ECLAT** directamente desde la UI, sin tener que hacerlo por base de datos.

---

## ⚠️ Pre-requisitos

✓ NO requiere cambios de BD
✓ NO requiere composer install
✓ NO toca .env

---

## Paso 1 — Backup

```powershell
Compress-Archive -Path "E:\xampp\htdocs\maco\app","E:\xampp\htdocs\maco\resources","E:\xampp\htdocs\maco\routes" -DestinationPath "D:\backup_maco_pre_v6_$(Get-Date -Format yyyy-MM-dd).zip"
```

---

## Paso 2 — Copiar archivos

### 4 archivos cambiaron

| Tipo | Archivo |
|---|---|
| 🆕 Nuevo | `app/Http/Controllers/CadenaController.php` |
| 🆕 Nuevo | `resources/views/cadenas.blade.php` |
| 🔄 Modificado | `routes/web.php` (4 rutas nuevas para cadenas) |
| 🔄 Modificado | `resources/views/menu.blade.php` (link "Cadenas" en Configurar) |

### Método A — Copiar solo estos archivos (más rápido)

Desde tu PC dev, copia exactamente esos 4 archivos a las rutas equivalentes en el servidor.

### Método B — Zip de carpetas completas

En tu PC dev:
```powershell
Compress-Archive -Path "C:\xampp\htdocs\MACOCOMP\maco\app","C:\xampp\htdocs\MACOCOMP\maco\resources","C:\xampp\htdocs\MACOCOMP\maco\routes" -DestinationPath "C:\temp\maco_v6.zip" -Force
```

En el servidor:
```powershell
cd E:\xampp\htdocs\maco
Rename-Item app app.backup_pre_v6
Rename-Item resources resources.backup_pre_v6
Rename-Item routes routes.backup_pre_v6
Expand-Archive -Path "E:\temp\maco_v6.zip" -DestinationPath "E:\xampp\htdocs\maco" -Force
```

---

## Paso 3 — Limpiar cachés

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

## Paso 5 — Verificar rutas

```powershell
php artisan route:list --columns=method,uri | Select-String "cadena"
```

Debe mostrar:
```
GET|HEAD  cadenas
GET|HEAD  listcadena
POST      cadenaadd
POST      cadenadel
```

---

## Paso 6 — Pruebas funcionales

| # | Qué probar |
|---|---|
| 1 | Entrar a **SellOut → Configurar → Cadenas** — debe abrir sin error |
| 2 | Verificar que aparecen las cadenas existentes con la columna **N° TIENDAS** |
| 3 | Renombrar **"TIENDAS PROPIAS" → "GLAM ECLAT"** (el caso operativo real). Verificar que el conteo de tiendas se mantiene |
| 4 | Crear una cadena de prueba (ej: "TEST CADENA") |
| 5 | Eliminar la cadena de prueba — debe pedir confirmación y eliminarse |
| 6 | Intentar eliminar una cadena que tenga tiendas (ej: "GLAM ECLAT" después del cambio) — debe **bloquear** con mensaje |
| 7 | Intentar crear cadena con nombre duplicado — debe bloquear |
| 8 | **Tiendas**: entrar a SellOut → Tiendas → editar una de tiendas propias y verificar que en el dropdown ahora aparece "GLAM ECLAT" en vez de "TIENDAS PROPIAS" |

---

## Plan de Rollback

Si algo falla:

```powershell
cd E:\xampp\htdocs\maco
Remove-Item app, resources, routes -Recurse -Force
Rename-Item app.backup_pre_v6 app
Rename-Item resources.backup_pre_v6 resources
Rename-Item routes.backup_pre_v6 routes
php artisan route:clear; php artisan view:clear; php artisan cache:clear
```

Reinicia Apache. Vuelves al estado del deploy v5.

> **BD**: este deploy NO toca BD. Los cambios de nombre de cadenas que haga la gerente desde la UI **sí** se persisten en BD, pero pueden revertirse manualmente desde la misma pantalla.

---

## Después del despliegue

- La gerente ya puede gestionar las cadenas sin pedirte cambios por BD
- Aprovecha y cámbiale a **GLAM ECLAT** lo que era TIENDAS PROPIAS
- Conserva los `*.backup_pre_v6` por 1-2 semanas:
  ```powershell
  Remove-Item E:\xampp\htdocs\maco\app.backup_pre_v6, resources.backup_pre_v6, routes.backup_pre_v6 -Recurse -Force
  ```
