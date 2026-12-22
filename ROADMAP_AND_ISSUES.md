# Roadmap Público y Plan de Issues para GitHub (v2.0)
 


Este documento define los **Milestones e Issues públicos** para ambos repositorios (`antonella-framework/antonella` y `cehojac/antonella-framework-for-wp`), manteniendo un **runtime de producción ultraligero (0 dependencias de terceros obligatorias)** y aislando toda la tooling moderna en `require-dev`.

---

## 📊 Panel de Progreso v2

> Rama de trabajo: **`v2`** en `realdaveblanch/antonella-framework-for-wp` (base: `master` + merge de `upstream/2.0.x`).
> Verificación actual: `php -l` limpio en todo `src/` + `config/` + **smoke test 36/36 asserts** (`php tests/smoke.php`).

| Repo | Issue | Título corto | Estado | Evidencia |
| :--- | :--- | :--- | :--- | :--- |
| CLI | #1 | Arquitectura Console v2 (Symfony, prompts, tests) | ✅ Hecho (PR #4 consola) | Repo `antonella-framework/antonella` (no clonado aquí); la parte local (launcher ~68 líneas) ya mergeada en `539ee51` |
| CLI | #2 | Comandos de usuario (`make:command` + auto-discovery) | ✅ Hecho (PR #4 consola) | Repo CLI externo — ver nota CLI bajo la tabla |
| CLI | #3 | Build `.antonellaignore` + `--no-dev` + código huérfano | ✅ Hecho (PR #4 consola) | Repo CLI externo; el `.antonellaignore` del template ya existe (`7d34110`) |
| CLI | #4 | Generadores v2 + AST en `config/*.php` + `config:list` | ✅ Hecho (PR #4 consola) | Repo CLI externo — ver nota CLI bajo la tabla |
| CLI | #5 | `doctor`/`audit` híbrido (estático + Plugin Check Docker) | ✅ Hecho (PR #4 consola) | Repo CLI externo; prerequisito Docker (wpcli + plugin-check) ya presente en `docker-compose.yaml` |
| FW | #1 | Runtime ligero + CLI require-dev + bugs heredados | 🟡 En progreso | `539ee51`, `7d34110`, `7afec8a` — 7/9 puntos del checklist; quedan 2 con justificación en la sección del issue |
| FW | #2 | Carpeta `config/` modular + `ConfigRepository` | ✅ Completado | `4706e34` — 16 archivos spec + aliases + helper `config()`; smoke test 27/27 |
| FW | #3 | Sintaxis `[Controller::class, 'method']` retrocompatible | ✅ Completado | `02cf1c2` — `CallbackResolver` + wiring en 7 consumidores; smoke test 36/36 |
| FW | #4 | `src/Services/`, modelos ligeros, agent-pack | 🟡 Parcial | `031f025` — `src/Models/Model` ($wpdb) + `src/Services/` + `tests/`; el agent-pack es repo externo y debe reflejar la API final al cerrar el milestone |
| FW | #5 | Guía migración v1→v2 + `LegacyConfigAdapter` | ✅ Completado | `UPGRADE_GUIDE_V1_TO_V2.md` + adapter (`Config::legacy()` + aliases) en `539ee51`/`4706e34` |

> **Nota CLI:** los issues del Repositorio 1 (`antonella-framework/antonella`) se ejecutan en ese repositorio, no clonado en este workspace. En este repo solo vive el launcher (`antonella`, ~68 líneas) que consume `vendor/antonella-framework/antonella` como `require-dev`.

Leyenda: ⬜ pendiente · 🟡 en progreso/parcial · ✅ completado y verificado

---

## Principio Rector de Dependencias y Peso (Prod vs Dev)

| Capa | Paquetes / Componentes | Entorno | Impacto en el `.zip` de Producción |
| :--- | :--- | :--- | :--- |
| **Core Runtime** | `antonella-framework/core` (Hooks, Api, Install, Request, Security, PostTypes, Shortcodes, Widgets, Gutenberg, ConfigRepository) | `require` (Prod) | **~55–65 KB** (PHP puro, **0 dependencias externas**) |
| **CLI v2** | `antonella-framework/antonella` (`symfony/console:^7.0`, `laravel/prompts`, `nunomaduro/termwind`, `nikic/php-parser`) | `require-dev` (Dev) | **0 KB** (excluido por `--no-dev` y `.antonellaignore`) |
| **Testing** | `phpunit/phpunit` (`^10.5 \|\| ^11.0`) | `require-dev` (Dev) | **0 KB** (excluido por `--no-dev` y `.antonellaignore`) |
| **Debug** | `symfony/var-dumper` (`dd()`) | `require-dev` (Dev) | **0 KB** (aviso en build si quedan llamadas `dd()`/`dump()`) |
| **Modelos (Base)** | Base Model ligero nativo sobre `$wpdb` + `$wpdb->prepare()` | `require` / boilerplate | **~2–4 KB** (PHP puro, 0 dependencias) |
| **Módulos opcionales** | `blade` (`jenssegers/blade` + `illuminate/*`), `eloquent` (`wordpress-eloquent-models`), `react` (assets compilados Vite) | Opcional bajo demanda (`add`) | **Alto peso en PHP** si se instalan Blade/Eloquent (varios MB en `vendor/`); solo entran si el proyecto los instala explícitamente |

---

## Decisiones Cerradas y Elementos Descartados

| Elemento revisado | Decisión | Motivo |
| :--- | :--- | :--- |
| Separar `serve` de `docker:up` / `docker:down` | **Descartado** | Se mantiene el flujo actual (`serve [-d]` con detección de puertos + `docker [-d]`). |
| Comando `install:launcher` en raíz | **Descartado** | Se gestiona de forma nativa mediante `composer` (`vendor/bin/antonella` y `scripts` en `composer.json`). |
| Capa `Middleware` (`make:middleware`, `src/Middleware/`) | **Descartado** | WordPress ya provee control nativo mediante `permission_callback`, capabilities (`Security::check_user_capability`), nonces y hooks (`admin_init`, `template_redirect`). |
| Nombre `route:list` / `index:list` | **Renombrado** | Se unifica exclusivamente como **`config:list`**. |
| Cambio de sintaxis `[Controller::class, 'method']` | **Separado a Issue propio** | No bloquea la modularización de `config/*.php`; tiene 0 bytes de peso extra y se evaluará con retrocompatibilidad v1. |
| Gutenberg: unificación vs plugin por bloque | **En revisión / validación** | WP solo exige plugin único para el *Block Directory*; el *Plugin Directory* estándar permite múltiples bloques con `block.json`. Pendiente de contrastar con colaboradores históricos del repo. |

---

## Repositorio 1: `antonella-framework/antonella` (Core CLI v2)

### Milestone: `v2.0.0 — Antonella Console Core (Artisan for WordPress)`

#### Issue #1: `[RFC / Roadmap] Arquitectura Antonella Console v2.0 — Consola desacoplada en require-dev y suite de tests`
- **Objetivo:** Evolucionar la CLI monolítica (`antonella` de 3.144 líneas) hacia una librería `require-dev` moderna instalada y gestionada íntegramente vía Composer (`vendor/bin/antonella`), con PHPUnit incluido por defecto para tests del plugin.
- **Checklist:**
  - [ ] Actualizar baseline CLI a PHP `>= 8.2` y `symfony/console: ^7.0`
  - [ ] Integrar `laravel/prompts` y `nunomaduro/termwind` para UX interactiva en desarrollo
  - [ ] Implementar auto-discovery real de comandos propios del usuario (`src/Commands/`)
  - [ ] Mantener el comportamiento actual de `serve` y `docker` sin separarlos en `docker:up`/`docker:down`
  - [ ] Incluir `phpunit/phpunit` (`^10.5 || ^11.0`) en `require-dev` por defecto en el template, junto con `phpunit.xml.dist`, carpeta `tests/` y ejecución mediante `php vendor/bin/antonella test`
  - [ ] Mantener tabla de aliases retrocompatibles v1 (`make`, `helper`, `widget`, `cpt`, `block`, `react`, `add`, `remove`, `makeup`, `namespace`, `updateproject`, `add:action`, `add:filter`, `test`)

#### Issue #2: `feat(console): Sistema extensible de comandos de usuario (make:command + Auto-Discovery)`
- **Descripción:** Corregir el `MakeCommand` heredado de `antonella-console` (que apuntaba a `dev/Commands` sin cargador) para permitir que cualquier desarrollador cree sus propios comandos (`make:command MiComando` en `src/Commands/`) y la consola los detecte automáticamente al arrancar mediante el binario de Composer (`vendor/bin/antonella`).
- **Criterios de aceptación:**
  - [ ] Generación de clase de comando desde stub limpio en `src/Commands/`
  - [ ] Escaneo configurable de directorios de comandos del proyecto cliente (`src/Commands/`)
  - [ ] Invocación directa vía `vendor/bin/antonella` / `composer antonella` (sin comando `install:launcher`)
  - [ ] Aislamiento total respecto al runtime de producción de WordPress

#### Issue #3: `feat(build): Soporte .antonellaignore, build aislado (--no-dev), detección de código huérfano y compatibilidad de módulos`
- **Descripción:** Reemplazar los arrays hardcodeados de exclusiones (`$files_to_exclude`, `$base_dirs_to_exclude`, `$vendor_dirs_to_exclude`) por un archivo `.antonellaignore` con sintaxis `.gitignore`. El comando `build` (alias `makeup`) debe empaquetar en un directorio temporal ejecutando `composer install --no-dev --optimize-autoloader` para regenerar un `vendor/autoload.php` limpio de producción, validar que no queden referencias huérfanas a paquetes dev y corregir el conflicto histórico entre Blade y Eloquent.
- **Criterios de aceptación:**
  - [ ] Parser compatible con `.gitignore` (`*`, `**`, `!`, `#`, carpetas) + comando `ignore:init`
  - [ ] Build aislado en directorio temporal con copia filtrada por `.antonellaignore` + `composer install --no-dev -o` (generando autoloader exclusivo de producción y eliminando `composer.json`/`composer.lock` del `.zip` si así lo marca `.antonellaignore`)
  - [ ] Análisis estático pre-empaquetado para **detectar y advertir sobre código huérfano de consola/dev** en `src/` y `config/` (p. ej. usos de `Symfony\Component\Console`, `Antonella\Commands`, `PHPUnit` o llamadas activas a `dd()`/`dump()`), con flag `--strict` opcional
  - [ ] Refactorizar comando `namespace` para reemplazar namespaces de forma segura (AST/tokens PHP en lugar de `str_replace` global sobre `CH`, que hoy puede alterar cadenas como `INFORMATION_SCHEMA` o `CHARSET`), manteniendo soporte multi-plugin en WordPress
  - [ ] Build Vite condicional (solo si existe `package.json`)
  - [ ] Alinear dependencias opcionales (`add blade` / `add model`) o documentar incompatibilidad explícita cuando coexisten distintas ramas `illuminate/*`
  - [ ] Garantía de que ni `antonella-framework/antonella` ni `src/Commands/` ni `tests/` ni `require-dev` entren en el `.zip` final

#### Issue #4: `feat(scaffolding): Generadores v2, edición AST sobre config/*.php, config:list, stubs publicables y estrategia de Modelos`
- **Descripción:** Incorporar generadores v2 (`make:service`, `make:model`, `make:test`), reemplazar ediciones por strings en `Config.php` por edición AST sobre `config/*.php`, añadir **`config:list`** para inspeccionar todo lo registrado en el plugin y unificar `make:block` siguiendo las buenas prácticas de Gutenberg (`block.json`).
- **Criterios de aceptación:**
  - [ ] Stubs desacoplados en archivos `.stub` y comando `stub:publish`
  - [ ] Inyección de código segura sobre `config/*.php` (y soporte `Config.php` legacy) mediante AST (`nikic/php-parser`)
  - [ ] Comando **`config:list`** (con filtro opcional `--type=`) para inspeccionar en tabla acciones, filtros, rutas REST, shortcodes, CPTs, taxonomías, menús y bloques del plugin
  - [ ] **Estrategia de Modelos (`make:model` + `add:model`):**
    - Por defecto, `make:model` genera un modelo ligero basado en `$wpdb` (`src/Models/`) con **0 dependencias externas** (alineado con `database_standards.md`).
    - Si el usuario solicita modo Eloquent (`--eloquent` o configuración ORM) y no tiene instalado el módulo ORM, el CLI pregunta interactivamente si desea ejecutar `add:model` (`composer require ...`) en ese instante y completa la rutina.
  - [ ] **Gutenberg (`make:block`):** Unificar generación de bloques con estructura moderna `block.json` + soporte estático/dinámico (`render_callback`). *(Nota abierta: validar con colaboradores de WordPress/repo si mantener fallback para scripts legacy en `assets/js/`).*

#### Issue #5: `feat(audit): Comando doctor / audit híbrido (Estático OOP/Seguridad + WP-CLI Plugin Check en Docker)`
- **Descripción:** Añadir verificación automatizada de estándares OOP, seguridad y cumplimiento WordPress.org tanto en desarrollo como antes de compilar el `.zip`. Aprovechar que el entorno Docker oficial (`docker/init-wordpress.sh`) ya instala `plugin-check` y expone el contenedor `wpcli`.
- **Criterios de aceptación:**
  - [ ] **Modo estático offline (sin Docker):** Verificar `ABSPATH`, uso de `Security` (nonces, capabilities, sanitización/escape), `$wpdb->prepare()`, encapsulación OOP (sin accesos directos a propiedades privadas/protegidas) y detección de dependencias dev huérfanas
  - [ ] **Modo WP-CLI Plugin Check (cuando Docker está activo):** Invocar `docker compose exec -T wpcli wp plugin check <plugin-slug> --format=json --allow-root` (usando el plugin `plugin-check` ya preinstalado en Docker), parsear la salida JSON y mostrar errores/warnings formateados directamente en la CLI con `termwind`
  - [ ] Flag opcional `--audit` en `build` para ejecutar la auditoría antes de empaquetar el `.zip`

---

## Repositorio 2: `cehojac/antonella-framework-for-wp` (Framework WP v2)

### Milestone: `v2.0.0 — Adaptación al Core CLI, Runtime Ligero y Carpeta config/ Modular`

#### Issue #1: `[RFC / Roadmap] Antonella Framework v2.0 — Extracción de runtime ligero, CLI require-dev y corrección de bugs heredados`
- **Objetivo:** Adaptar el template de plugins WordPress para consumir `antonella-framework/antonella` como dependencia `require-dev`, extraer el runtime mínimo (~55 KB, 0 dependencias externas) a `antonella-framework/core` (o paquete core versionado), eliminar el monolito `antonella` (3.144L) de producción y corregir bugs críticos detectados en `v1.9.3`.
- **Estado:** 🟡 En progreso — rama `v2` (base: `master` + merge `upstream/2.0.x`). Evidencia: commits `539ee51` (merge), `7d34110` (fixes), `7afec8a` (tests), `4706e34` (config/). Smoke test standalone: **27/27 asserts OK** (`php tests/smoke.php`).
- **Checklist:**
  - [x] Eliminar script monolítico `antonella` (3.144L) del template de producción — ✅ launcher Symfony Console (~68 líneas) que carga comandos desde `vendor/antonella-framework/antonella` (commit `f1e593d` de cehojac, mergeado en `539ee51`)
  - [ ] Extraer runtime (`Hooks`, `Api`, `Install`, `Request`, `Security`, `PostTypes`, `Shortcodes`, `Widgets`, `Gutenberg`, `Language`, `Admin`) a `antonella-framework/core` (`php: >=8.1`, **0 dependencias externas**) — ⏳ **Justificación:** `ConfigRepository` (~3 KB, 0 deps) ya está extraído, pero mover el runtime completo a un paquete `vendor/` implica crear y publicar un repo/paquete Composer nuevo y redefine cómo `namespace`/`updateproject` reescriben `CH\` en `src/`; también determina la convivencia multi-plugin. Es una decisión arquitectónica a consensuar con upstream antes de ejecutarse
  - [x] Configurar `composer.json` separando `require` (solo runtime ligero), `require-dev` (`antonella-framework/antonella` + `phpunit/phpunit`) y `scripts` de comodidad (`composer antonella`) — ✅ `php >=8.2.0` + `config.platform` (8.1 EOL — actualizado tras test real), `require-dev`: `antonella-framework/antonella: 1.*` + `phpunit/phpunit: ^10.5 || ^11.0` (commit `7d34110`)
  - [ ] Evaluar estrategia de aislamiento multi-plugin en WordPress (documentar convivencia de namespaces en `src/` vs `vendor/` compartido entre varios plugins Antonella en un mismo sitio) — ⏳ **Justificación:** la documentación depende del punto anterior: la estrategia cambia según se elija runtime-en-`vendor/` (compartido entre plugins) vs runtime-en-`src/` (namespaces por plugin). Se redacta tras decidir la extracción a `core`
  - [x] Corregir bugs heredados verificados en `src/` — ✅ todos corregidos en commit `7d34110`, verificados con `php -l` + smoke test:
    - [x] `Hooks.php`: ruta hardcoded resuelta vía constante `ANTONELLA_PLUGIN_FILE` (definida en el archivo principal) + fallback de escaneo por header `Plugin Name` en `Config::plugin_file()`; prioridades/args por defecto `10`/`1` en `add_filter`/`add_action`
    - [x] `Install.php`: `$safe_table_name` ya definida (merge `539ee51`); `catch (\Exception $e)` corregido en líneas 85/124/157; versión hardcodeada `'1.9.2'` eliminada → `Config::plugin_version()` lee el header `Version:` del archivo principal
    - [x] `Gutenberg.php`: `wp_enqueue_style` media `'all'` (era `true`); `wp_enqueue_script($block)` con string; nueva vía `register_block_type()` en `init` para entradas `['path' => 'dir-con-block.json']` en `config/blocks.php` (formato legacy por string preservado)
    - [x] `Api.php`: ruta completa por endpoint (`'route'`), `permission_callback` y `args` explícitos por endpoint en `config/api.php`; `__return_true` solo como fallback para formato posicional v1
    - [x] `PostTypes.php`: clave `'gutenberg'` aceptada (alias legacy `'gutemberg'` mantenido); `$capabilities` definido antes de su uso en `$args`; `register_taxonomy($slug, ...)` en lugar de `$plural`
    - [x] `Request.php`: procesamiento diferido a `init` (era en `__construct`); distinción `$_POST`/`$_GET` según el mapa de config; verificación automática de `_wpnonce` para POST (action = clave del mapping, opt-out `'nonce' => false`); `wp_die()` en lugar de `die()`
  - [x] Incluir `.antonellaignore` oficial en el template — ✅ archivo creado con sintaxis `.gitignore` (commit `7d34110`)

#### Issue #2: `feat(config): Carpeta config/ modular estilo Laravel (app, options, database, actions, filters, post, get, shortcodes, cpt, api...)`
- **Descripción:** Dividir el monolítico `src/Config.php` en archivos declarativos `return [...]` dentro de `config/`, uno por cada apartado de WordPress, manteniendo el concepto de "índice del libro" y encapsulándolo mediante un `ConfigRepository` ligero (~3 KB, 0 dependencias).
- **Estado:** ✅ Completado — commit `4706e34`. Smoke test 27/27 asserts (`php tests/smoke.php`).
- **Criterios de aceptación:**
  - [x] Estructura `config/` con archivos dedicados — ✅ 16 archivos: `app`, `options`, `database`, `actions`, `filters`, `post`, `get`, `shortcodes`, `cpt`, `taxonomies`, `api`, `menu`, `blocks`, `widgets` + `admin` y `security` (extras). `hooks.php` dividido, `post_types.php`→`cpt.php`, `gutenberg.php`→`blocks.php` (commit `4706e34`)
  - [x] Implementar `ConfigRepository` / helper `config('actions')` eliminando accesos directos a propiedades públicas (cumpliendo `oop_standards.md`) — ✅ `ConfigRepository` + `Config::get()` (`539ee51`), helper global `config()` en `src/helpers.php`, mapa de aliases (`hooks.*`→nuevos archivos, `post_types`→`cpt`, `gutenberg.blocks`→`blocks`, `admin.menu`→`menu`, `app.*`→`options`/`database`) y casos `legacy()` para los archivos nuevos — el runtime ya no lee propiedades públicas salvo vía adapter (commit `4706e34`)
  - [x] Permitir definir ruta completa y `permission_callback` explícito en cada endpoint REST de `config/api.php` (eliminando `__return_true` y `/(?P<id>\d+)` forzados en `Api.php`) — ✅ commit `7d34110`; verificado en smoke test (rutas keyed + posicionales v1)

#### Issue #3: `feat(config): Sintaxis declarativa navegable para callbacks ([Controller::class, 'method']) con retrocompatibilidad v1` *(Issue separado)*
- **Descripción:** Evaluar e implementar soporte y generación automática de referencias navegables `[Controller::class, 'method']` en los archivos `config/*.php` y en el runtime (`Hooks`, `Api`, `Shortcodes`, `Admin`, `Request`), manteniendo compatibilidad con strings v1 (`__NAMESPACE__ . '\Controllers\...'`).
- **Estado:** ✅ Completado — commit `02cf1c2`. Smoke test **36/36 asserts OK**.
- **Implementación:** `src/CallbackResolver.php` centraliza la resolución: strings `'Class::method'` (v1), arrays `[Class::class, 'method']` (v2, estáticos o instanciados automáticamente si el método no es estático), `[$instancia, 'method']` y closures. Integrado en `Hooks` (actions + filters), `Api` (callback + permission_callback), `Request` (post/get), `Shortcodes`, `Admin` (menu + subpages + options pages), `Dashboard` (widgets + control callbacks) y `Widgets` (acepta `[Clase::class]`). Ejemplos `config/*.php` actualizados a sintaxis v2 con nota v1.
- **Nota técnica:** Peso **0 bytes** (sintaxis nativa de PHP resuelta en compilación); se gestiona en issue aparte para no acoplar la reestructuración de `config/` con la actualización de todos los resolvers y stubs.

#### Issue #4: `feat(architecture): Estandarizar capa Services, Modelos ligeros por defecto y actualizar antonella-agent-pack`
- **Descripción:** Incorporar `src/Services/` (y `src/Models/` según la estrategia ligera `$wpdb` por defecto + módulo Eloquent opcional) en el boilerplate v2 —sin `src/Middleware/`— y alinear `antonella-agent-pack` con la arquitectura real v2.
- **Estado:** 🟡 Parcial — commit `031f025`. Template v2 ya incluye `src/Services/` (`Service` base + `ExampleService`), `src/Models/` (`Model` base ligero sobre `$wpdb`: `find`/`where`/`insert`/`update`/`delete` con tabla prefijada) y `tests/` (smoke standalone). Sin `src/Middleware/` ✅. **Pendiente:** `antonella-agent-pack` (repo externo — los normatives deben documentar la API v2 final, por eso se actualiza al cierre del milestone).
- **Criterios de aceptación:**
  - [x] Incluir `src/Services/` y `tests/` en el template inicial (sin `src/Middleware/`) — ✅ `031f025`
  - [ ] Actualizar `antonella-agent-pack` — ⏳ repo externo (no clonado); se alinea al cerrar la arquitectura v2:
    - `normative/architecture_standards.md`: cambiar `config/Config.php` por `config/*.php` y eliminar `src/Middleware/`
    - `normative/security_standards.md`: corregir nombres reales de `Security.php` (`verify_nonce` y `check_user_capability` en lugar de `verify_nonce_or_die` / `check_user_capability_or_die`)
    - `normative/database_standards.md`: documentar modelo base ligero `$wpdb` vs módulo Eloquent opcional
    - `normative/deployment.md` y `skills/04-audit-and-release/`: actualizar `makeup` → `build` + `.antonellaignore` + `audit` (`wp plugin check`)

#### Issue #5: `feat(migration): Guía de actualización v1.9 -> v2.0 y LegacyConfigAdapter`
- **Descripción:** Proveer la guía oficial `UPGRADE_GUIDE_V1_TO_V2.md` (tabla de impacto, ejemplos Antes/Después, manejo nativo de permisos en WP sin Middleware y pasos de verificación) junto con un `LegacyConfigAdapter` opcional (~1–2 KB en PHP puro) para compatibilidad progresiva con `src/Config.php` de la v1.
- **Estado:** ✅ Completado — `UPGRADE_GUIDE_V1_TO_V2.md` creado (tabla de impacto, ejemplos Antes/Después por área, permisos nativos WP sin Middleware, nonces POST, bloques `block.json`, verificación post-migración y rollback). El `LegacyConfigAdapter` está integrado en `Config::get()`/`Config::all()` (mapeo de propiedades públicas v1 → archivos `config/*.php`, commits `539ee51`/`f1e593d` + aliases `4706e34`).