# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

MACOSARTO internal admin app ("MACO") — Laravel 8 / PHP ^7.3|^8.0 application for managing **Registros Sanitarios** (sanitary product registrations) and **SellOut** (point-of-sale reporting, inventory, commissions). Runs under XAMPP on Windows; MySQL database named `maco` (see `.env`). The UI is Spanish and uses session-based auth against a custom `usuarios` table — not Laravel's built-in auth.

## Common commands

Run from the project root in PowerShell:

```powershell
# Front-end assets (Laravel Mix / Webpack)
npm install
npm run dev          # one-shot dev build (alias of `mix`)
npm run watch        # rebuild on change
npm run prod         # minified production build

# PHP / Laravel
composer install
php artisan serve                # http://127.0.0.1:8000 (XAMPP also serves via .htaccess → server.php)
php artisan migrate              # run DB migrations against the `maco` MySQL DB
php artisan tinker

# Cache clear (also wrapped by clear.sh)
php artisan cache:clear; php artisan route:clear; php artisan config:clear; php artisan view:clear

# Tests (phpunit, configured in phpunit.xml)
vendor\bin\phpunit                            # all suites
vendor\bin\phpunit --testsuite Unit           # Unit suite only
vendor\bin\phpunit --testsuite Feature        # Feature suite only
vendor\bin\phpunit --filter SomeTest          # single test
```

Only example tests ship in `tests/` — there is no real test coverage yet.

## Architecture

### Routing & controllers
All routes are declared in [routes/web.php](routes/web.php) using the legacy `'Controller@method'` string syntax (Laravel 8 still supports it). There is no `RouteServiceProvider` namespace prefix configured — controllers are referenced unqualified, so they must live in `App\Http\Controllers`. `routes/api.php` is unused.

Controllers are grouped by domain, each backed by raw `DB::table(...)` query-builder calls (no Eloquent models except `User` and `SoInvTienda`):

- **`UsrController`** — login (`POST /valida`), logout, user CRUD. Session keys: `id`, `nombre`, `id_grp`, `permisos`.
- **`GroupController`** — user groups + permission sets. **Permissions are stored as `Crypt::encryptString(serialize($array))` in `grupos.permisos`** and decrypted into `Session::get('permisos')` at login. Views gate features with `@if(in_array('verReg', $permisos))` etc.
- **`RegSanController`** — Registros Sanitarios CRUD, Excel import/export, expiration buckets (calculated via raw `DATEDIFF(fechae, CURDATE())`).
- **`SellOutController`** — bulk Excel ingest of monthly sell-out reports per store/consultant; reports for `com_pto_cons`, `vtas_marca`, `vtas_tienda_marca`, `sellout`. Each report has a matching `App\Exports\*Exports` class for XLSX download.
- **`SoInvTiendaController`** — store inventory upload (newer feature, uses Eloquent model `App\Models\SoInvTienda` and a migration).
- **`ComisionController`** — commission table per product (`so_comisiones`), with percentage or fixed-amount types (`tipo_t`, `tipo_m`).
- Other domain controllers: `ConsultorController`, `CoordRegController`, `TiendaController`, `ProductosController`, `MarcasController`, `LineaController`, `SetsController`, `TasaController`.

### Shared traits
- **`App\Http\Traits\traitLog::guardarLog($id_usr, $descrip, $tipo)`** — writes audit entries to the `log` table. Tipo codes: `C`→ADD, `R`→READ, `U`→UPDATE, `D`→DEL, `A`→ACCESS. Use this for any new state-changing controller action; existing controllers call `$this->guardarLog(\Session::get('id'), '...', 'X')`.
- **`App\Http\Traits\SellOuFunc`** — lookup helpers (`so_marcas`, `rs_marcas`, `rs_status`, `id_prod`, etc.) that resolve names to IDs against reference tables. Shared between `SellOutController` and `RegSanController`.

### Views
Two view roots exist; **only `resources/views` is registered** (`config/view.php`). The top-level `views/` directory contains stale duplicates that are NOT loaded — do not edit them; modify the copies in `resources/views/`.

Layout: [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) — Bootstrap 4 + SB Admin–style sidebar. Bails out to `/login` if `Session::has('permisos')` is false. The sidebar partial [resources/views/menu.blade.php](resources/views/menu.blade.php) gates each link with `@if(in_array('permKey', $permisos))`. Reports live under `resources/views/reports/`.

Front-end assets are loaded from `public/assets/...` (Bootstrap, bootstrap-table, fileinput, select2, sweetalert2, FontAwesome) — not via Mix output. `resources/js/app.js` + `resources/css/app.css` go through Mix into `public/js` / `public/css` but most pages use the static `public/assets` bundles directly.

### Excel pipeline
The app leans heavily on **maatwebsite/excel 3.1**. Two-sided pattern:
- **Imports** (`app/Imports/*`) for bulk ingest: `ExcelImport`, `RegSanImport`, `InventarioImport`, `SoInvTiendasImport`. `SellOutController::leer` reads uploaded files via `Excel::toCollection(new ExcelImport, $file)` and dispatches to `procesar_data` which walks the rows and writes to `so_sellout` / related tables. A `fecha_corte` (YYYY-MM-DD) is required on upload.
- **Exports** (`app/Exports/*`) return `Excel::download(new XxxExports($params), 'name.xlsx')` from controller methods like `*_xls`.

When adding a new report: build a `*Exports` class, add a `xxx_xls` controller method, and wire it in `routes/web.php`.

### Database conventions
- MySQL only (the project relies on MySQL-specific `DATEDIFF(a,b)`, `YEAR(...)`, etc.). Switching DB engines will break date filters in `RegSanController` and year pickers in `ComisionController`.
- Almost all table access is via `DB::table('...')` query builder; Eloquent is used only for `User` and `SoInvTienda`. Follow the existing query-builder pattern when extending domain controllers — do not introduce Eloquent models opportunistically.
- Migrations cover only the default Laravel tables plus `so_inv_tiendas`. The bulk of the schema (`usuarios`, `grupos`, `rs_registros`, `rs_marcas`, `rs_status`, `so_*`, `log`, etc.) lives in the database without migrations. **Do not assume a migration exists for a table you see referenced** — check the live DB.

### Auth model
- Login is `POST /valida` → `UsrController::validauser` → `Hash::check` against `usuarios.clave`, then `Session::put('permisos', unserialize(Crypt::decryptString(...)))`.
- There is **no `auth` middleware on routes**; access control is enforced entirely by the layout check (`@if(!Session::has('permisos'))`) plus per-link `@if(in_array(...))` gates in `menu.blade.php`. Server-side endpoints (`/listarreg`, `/guardareg`, etc.) are reachable without permission checks — keep this in mind when adding sensitive operations and consider gating in the controller.
- Permission keys seen in views so far: `verReg`, `addReg`, `verSet`, `verMarc`, `verSel`, `addSel`, plus more — search `menu.blade.php` and other views for the full list before introducing new ones.

### Heavy-data endpoints
`SellOutController::leer` and other import paths set `ini_set('memory_limit', '-1')` and `max_execution_time = 300`. Preserve these (or equivalents) when adding similar bulk-ingest endpoints — the input Excel files are large.

## Things to keep in mind
- Timezone is forced to `america/caracas` inside the admin layout (`date_default_timezone_set` in [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php)). PHP code paths should not assume server default time.
- UI strings, controller comments, and DB column names are in Spanish (`usuarios`, `grupos`, `permisos`, `marcas`, `tiendas`, `consultores`, `fecha_corte`). Match the existing language when adding code/UI.
- `.env` is committed and contains a real `APP_KEY` plus DB creds (`root` / `Maco2021`) — this is an internal dev artifact. Do not rotate or rewrite it without checking with the user.
- `clear.sh` is a bash script; on Windows run the four `php artisan ... :clear` commands directly in PowerShell.
- The root `views/` directory and `.htaccess.rar` are dead artifacts. Don't try to "fix" them — confirm with the user before deleting.
