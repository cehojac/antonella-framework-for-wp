# Guía de actualización: Antonella Framework v1.9 → v2.0

Esta guía cubre la migración de un plugin construido con Antonella v1.x al
boilerplate v2.0. La mayoría de los cambios son de estructura: la API pública
sigue siendo compatible en casi todos los casos.

## Tabla de impacto

| Área | v1.9 | v2.0 | Impacto |
|---|---|---|---|
| Configuración | Propiedades públicas en `src/Config.php` | Archivos `config/*.php` + `Config::get()` | **Medio** — las propiedades v1 siguen funcionando vía fallback |
| CLI | `antonella` monolítico (3.144 líneas) en el template | Launcher Symfony (~68 líneas) + paquete `antonella-framework/antonella` en `require-dev` | **Bajo** — mismos comandos |
| Callbacks | `'Vendor\\Class::method'` o `__NAMESPACE__ . '...'` | También `[Class::class, 'method']` | **Nulo** — sintaxis v1 soportada |
| PHP | >= 7.x | **>= 8.1** | **Alto** si el servidor es antiguo |
| REST API | Ruta forzada `/(?P<id>\d+)` y `permission_callback` a `__return_true` | `route` completa + `permission_callback` por endpoint | **Medio** — rutas posicionales v1 siguen funcionando, pero es obligatorio declarar `permission_callback` propio en producción |
| `Request` | Procesado en `__construct`, sin nonce | Procesado en `init`, nonce `_wpnonce` automático en POST | **Medio** — los formularios POST deben emitir `wp_nonce_field()` |
| Bloques | Lista de handles en `config/gutenberg.php` | `config/blocks.php` con `['path' => 'dir-con-block.json']` o handles legacy | **Bajo** |

## Paso 1 — `composer.json`

Actualiza el requisito de PHP y verifica que el CLI está en `require-dev`:

```json
"require": { "php": ">=8.1.0" },
"require-dev": {
    "antonella-framework/antonella": "1.*",
    "phpunit/phpunit": "^10.5 || ^11.0"
}
```

## Paso 2 — Configuración: `src/Config.php` → `config/*.php`

**Antes (v1):**

```php
class Config
{
    public $add_filter = [
        ['the_content', 'MyController::filter', 10, 1],
    ];
    public $plugin_options = [ /* ... */ ];
    public $post_types = [ /* ... */ ];
}
```

**Después (v2):**

```php
// config/filters.php
return [
    ['the_content', [CH\Controllers\MyController::class, 'filter'], 10, 1],
];

// config/options.php
return [ /* ... */ ];

// config/cpt.php
return [ /* ... */ ];
```

El runtime lee `Config::get('filters')`, `Config::get('options')`, etc. Los
plugins v1 **no necesitan migrar de inmediato**: si la clase `Config` expone
las propiedades públicas v1, `Config::legacy()` las mapea a las claves nuevas
(`post_types`→`cpt`, `add_filter`→`filters`, `plugin_options`→`options`,
`database_tables`→`database.tables`, `hooks.*`→`post`/`get`/`actions`/`filters`,
`gutenberg.blocks`→`blocks`, `admin.menu`→`menu`).

### Mapa de archivos `config/`

| Clave `Config::get()` | Archivo | Contenido |
|---|---|---|
| `app.*` | `app.php` | `language_name`, `plugin_prefix` |
| `options` | `options.php` | Opciones del plugin (`update_option`) |
| `database.tables` / `database.updates` | `database.php` | Tablas `dbDelta` y columnas |
| `actions` / `filters` | `actions.php`, `filters.php` | `add_action` / `add_filter` |
| `post` / `get` | `post.php`, `get.php` | Mapeos `Request` |
| `shortcodes` | `shortcodes.php` | `add_shortcode` |
| `cpt` | `cpt.php` | `register_post_type` |
| `taxonomies` | `taxonomies.php` | `register_taxonomy` |
| `api.*` | `api.php` | `register_rest_route` |
| `menu` | `menu.php` | Páginas de admin |
| `blocks` | `blocks.php` | Bloques (`block.json` o handles) |
| `widgets` | `widgets.php` | `register_widget` |
| `admin.*` / `security.*` | `admin.php`, `security.php` | Varios |

## Paso 3 — Callbacks navegables (recomendado)

**Antes:** `'my_hook' => __NAMESPACE__ . '\\Controllers\\Foo::bar'`

**Después:** `'my_hook' => [CH\Controllers\Foo::class, 'bar']`

Ventajas: el IDE resuelve `Foo::class` (Ctrl+Click, refactor-rename, análisis
estático). Si `bar` no es estático, `CallbackResolver` instancia la clase
automáticamente. Los strings v1 siguen funcionando — migración incremental.

## Paso 4 — REST API: permisos nativos (sin Middleware)

v2 no incluye capa `Middleware`. Los permisos se gestionan con el mecanismo
nativo de WordPress: `permission_callback` por endpoint.

**Antes (v1 — implícito e inseguro):**

```php
public $api = [
    'endpoint_name' => 'my-plugin',
    'version' => 1,
    'routes' => [
        ['items', 'POST', 'ApiController::store'], // → /items/(?P<id>\d+), __return_true
    ],
];
```

**Después (v2):**

```php
// config/api.php
return [
    'endpoint_name' => 'my-plugin',
    'version' => 1,
    'routes' => [
        [
            'route' => 'items',                    // sin /(?P<id>) forzado
            'methods' => 'POST',
            'callback' => [CH\Controllers\ApiController::class, 'store'],
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
            'args' => [
                'name' => ['required' => true, 'sanitize_callback' => 'sanitize_text_field'],
            ],
        ],
    ],
];
```

Regla: **nunca uses `__return_true` en un endpoint que escribe o lee datos
privados**. Usa `current_user_can()`, checks de nonce o autenticación por
token según el caso.

## Paso 5 — `Request`: nonces en POST

En v2 todo POST mapeado en `config/post.php` exige un campo `_wpnonce`
verificado con `wp_verify_nonce($nonce, $key)` donde `$key` es la clave del
mapeo.

**En tus formularios:**

```php
<form method="post">
    <?php wp_nonce_field('submit_myform'); ?>
    <input type="hidden" name="submit_myform" value="1">
    ...
</form>
```

Para endpoints donde otro mecanismo garantiza la autenticidad (API con token),
opta por salir explícitamente:

```php
'mi_post' => ['callback' => [Ctrl::class, 'handle'], 'nonce' => false],
```

## Paso 6 — Bloques Gutenberg

Si tus bloques tienen `block.json` (recomendado), muévelos a
`config/blocks.php`:

```php
return [
    ['path' => 'assets/blocks/mi-bloque'], // directorio que contiene block.json
    'handle-legacy',                        // scripts v1 siguen en enqueue_block_editor_assets
];
```

## Verificación post-migración

1. `composer update` — confirma `php >= 8.1` y que el CLI queda en dev.
2. `php -l` sobre `src/` y `config/` (o `php tests/smoke.php` en este repo).
3. Activa el plugin en un entorno de staging: no debe haber fatals en
   `debug.log` (`WP_DEBUG_LOG`).
4. Prueba cada formulario POST → debe funcionar con nonce; sin nonce debe
   `wp_die()`.
5. `curl` contra cada endpoint REST → respuestas 401/403 donde corresponda.
6. `wp plugin check` (Plugin Check) — sin errores de severidad `ERROR`.
7. `php antonella build` — el zip excluye `tests/`, `node_modules/`, etc.
   vía `.antonellaignore`.

## Rollback

La rama v1 permanece en `master`/tags `1.9.x`. Si algo falla, vuelve al tag
v1 y conserva `config/*.php` como trabajo pendiente — la estructura modular
es acumulativa, no destructiva.
