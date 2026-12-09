# Dream Tuning ERP

Prototipo funcional para una MIPYME de lavado de autos y venta de accesorios de tuneo.
Hoy incluye **inicio de sesión por roles**, **dashboard** y **gestión de inventario** (consulta, alta y edición de productos).

**Tecnologías:** Laravel 13 · Livewire 4 · Flux · Tailwind 4 · Vite · PostgreSQL

**Equipo:** Acosta Josue · Minda Dylan · Pupiales Kevin

---

## Requisitos

| Programa | Versión |
|---|---|
| PHP | 8.3 o superior, con la extensión `pdo_pgsql` |
| Composer | 2.x |
| Node.js y npm | 22 o superior |
| PostgreSQL | 16 o superior |

## Instalación paso a paso

**1. Instalar las dependencias** (desde la carpeta del proyecto)

```bash
composer install
npm install
```

**2. Crear el archivo `.env`**

```bash
cp .env.example .env
php artisan key:generate
```

**3. Crear la base de datos** (vacía) en PostgreSQL, por ejemplo con el nombre `dream_tuning`:

```bash
createdb -U postgres dream_tuning
```

Si prefieres pgAdmin: clic derecho en *Databases* → *Create* → *Database*.

**4. Configurar la conexión** en el `.env`:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=dream_tuning
DB_USERNAME=postgres
DB_PASSWORD=la_clave_de_tu_postgres
DB_SSLMODE=prefer
```

**5. Crear las tablas y los datos base** (roles, usuario `admin`, unidades, categorías y 5 productos de ejemplo):

```bash
psql -h 127.0.0.1 -U postgres -d dream_tuning -f database/scripts/dreamtuning_login_inventario.sql
```

En pgAdmin: clic derecho sobre `dream_tuning` → *Query Tool* → abrir el archivo → F5.

**6. Cargar datos de ejemplo** (opcional, recomendado para ver el dashboard con información). Elige **una** de las dos formas:

```bash
# Con el seeder de Laravel
php artisan db:seed --class=DemoSeeder

# O con el script SQL
psql -h 127.0.0.1 -U postgres -d dream_tuning -f database/scripts/dreamtuning_datos_demo.sql
```

Agrega 4 usuarios, 5 proveedores, 23 productos más y 161 movimientos de kardex. Si ya se cargaron, no vuelve a hacerlo.

**7. Limpiar la caché y levantar el sistema** (en dos terminales)

```bash
php artisan config:clear
php artisan serve
```

```bash
npm run dev
```

> Para una prueba rápida sin dejar Vite corriendo, ejecuta una vez `npm run build` y usa solo `php artisan serve`.

**8. Abrir** <http://127.0.0.1:8000> e iniciar sesión.

## Usuarios de prueba

El inicio de sesión usa el **código** del usuario, no el correo.

| Código | Rol | Clave | Qué ve |
|---|---|---|---|
| `admin` | Administrador | `Admin123*` | Todo: dashboard completo e inventario con costos |
| `cajero1`, `cajero2` | Cajero | `Demo123*` | Dashboard sin valores ni usuarios; sin menú Inventario |
| `lavador1`, `lavador2` | Lavador | `Demo123*` | Igual que el cajero |

Los cajeros y lavadores existen solo si cargaste los datos de ejemplo (paso 6).

## Estructura del proyecto

| Ruta | Contenido |
|---|---|
| `app/Models` | Un modelo por tabla: `User`, `Rol`, `Categoria`, `Producto`, `Movimiento` |
| `app/Http/Controllers/ProductoController.php` | CRUD de productos |
| `app/Providers/FortifyServiceProvider.php` | Login con código de usuario |
| `routes/web.php` | Rutas del sistema |
| `resources/views/pages/` | Páginas: login, dashboard, inventario de consulta, configuración |
| `resources/views/productos/` | Listado, alta y edición de productos |
| `resources/views/layouts/` | Marco de la aplicación: menú lateral y pantalla de login |
| `database/scripts/` | Scripts SQL: tablas y datos de ejemplo |
| `database/seeders/` | `AdminSeeder` (usuario admin) y `DemoSeeder` (datos de ejemplo) |

## Base de datos

Prefijo `seg_` = seguridad, prefijo `inv_` = inventario.

`seg_rol` · `seg_usuario` · `inv_unidad` · `inv_categoria` · `inv_proveedor` · `inv_producto` · `inv_movimiento` (kardex: cada entrada o salida de stock deja un registro con su saldo y quién lo hizo).

## Importante

- **No ejecutar** `php artisan migrate`, `migrate:fresh` ni `db:wipe`. La base se crea con los scripts SQL de `database/scripts/`, no con migraciones.
- Sesión, caché y colas usan archivos (`SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`), por eso no hacen falta las tablas `sessions`, `cache` ni `jobs`.
- El archivo `.env` es personal y no se sube al repositorio.

## Trabajo en equipo

Cada integrante trabaja en su rama (`feature/josue`, `feature/kevin`, `feature/dylan`) y se une a `develop` mediante Pull Request.
