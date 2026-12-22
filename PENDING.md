# Decisiones y trabajo pendiente — Antonella v2

Documento de trabajo con los puntos que **no se pueden resolver desde este
repo** (requieren decisión de upstream o viven en otros repositorios), con la
justificación de por qué están pendientes y el borrador de issue listo para
lanzar.

## Dónde lanzar cada issue

| # | Decisión pendiente | Repo destino | URL de issues |
|---|---|---|---|
| 1 | ~~Extracción del runtime a `antonella-framework/core`~~ **DECIDIDA: no extraer (ver abajo)** | — | — |
| 2 | Documentación de convivencia multi-plugin | mismo repo (puede ser sección del #1) | https://github.com/cehojac/antonella-framework-for-wp/issues |
| 3 | Actualizar `antonella-agent-pack` a la API v2 | `cehojac/antonella-agent-pack` | https://github.com/cehojac/antonella-agent-pack/issues |

Referencia útil: existe `antonella-framework/wordpress-eloquent-models`
(probable módulo Eloquent opcional del spec de modelos).

---

## Issue 1 — Extracción del runtime a `antonella-framework/core` — **DECIDIDA (21 dic 2026): NO extraer**

**Decisión:** el runtime se mantiene **embebido en `src/`** del boilerplate,
con aislamiento por namespace único por plugin (`php antonella namespace`).
No se crea el paquete `antonella-framework/core` para la v2.0. La decisión es
revisitable en el futuro solo si el número de plugins mantenidos hace
ingobernable la sincronización manual de fixes.

**Justificación (coste/beneficio):**

| | Runtime embebido (modelo actual) | Runtime extraído a `vendor/` |
| :--- | :--- | :--- |
| Aislamiento multi-plugin | Natural: `php antonella namespace` reescribe `CH\` → cada plugin lleva su copia aislada (`MYPLUGIN\Hooks`, …) | Roto: PHP solo puede declarar `CH\Hooks` una vez por request — con 2+ plugins activos gana el primero y hay version-skew o fatal (es exactamente el issue #32, conflicto de autoloaders en producción) |
| Coste de duplicación | ~60 KB por plugin, PHP puro 0 dependencias — despreciable | — |
| Actualización de fixes del runtime | Manual / re-sync | `composer update` — **único beneficio real de la extracción** |
| Piezas nuevas a mantener | Ninguna | Repo nuevo en la org + publicación Packagist + semver + guía de migración de plugins existentes |
| Flujo `namespace`/`updateproject` | Sin cambios | Roto: no se puede reescribir código en `vendor/`; habría que rediseñar el contrato de namespaces |

**El beneficio único de la extracción (versionado de fixes) se cubre sin
extraer:** se evaluará en el repo CLI un comando de sincronización del runtime
(estilo `antonella update:runtime`) que copie los archivos canónicos de `src/`
a un plugin existente reescribiendo el namespace mediante el rewriter AST ya
existente (`NamespaceRewriter`). Esto aporta la mayor parte del valor sin
abrir el problema multi-plugin ni añadir repos que mantener.

**Consecuencias inmediatas:**

- **Issue 2 (convivencia multi-plugin) desbloqueado:** la estrategia oficial
  queda reducida a "namespace único por plugin" (ya funciona así hoy) +
  verificar guards `function_exists` en helpers globales. Es documentación
  corta, sin dependencias de arquitectura.
- **Issue 3 (agent-pack) desbloqueado:** la API v2 es final — el runtime no se
  mueve a `vendor/`, así que las normatives pueden documentarse ya sin riesgo
  de reescribirlas.

---

> **Post-data (21 dic 2026):** `update:runtime` ya existe en la consola
> (rama `feature/make-taxonomy-option`, PR abierta): copia la lista canónica
> del runtime reescribiendo el namespace con el rewriter token-based,
> `--source` local o tarball de GitHub, `--dry-run`, idempotente. Verificado
> end-to-end en el E2E Docker: 23/24 archivos byte-idénticos tras round-trip.

## Issue 2 — Convivencia multi-plugin

**Por qué está pendiente:** el contenido de esta documentación depende
directamente del resultado del Issue 1 (si el runtime va embebido o en
`vendor/` cambia completamente la estrategia de aislamiento). Documentarlo
antes podría obligar a reescribirlo.

**Repo:** `cehojac/antonella-framework-for-wp`
**Recomendación:** sección/comentario dentro del Issue 1; issue propio solo
si se prefiere trazabilidad separada.

```markdown
## Contexto
Dos plugins generados con Antonella en el mismo WordPress pueden compartir
namespace `CH\` y funciones globales (`config()`, helpers). Hay que documentar
la estrategia oficial.

## Decisión a tomar
- Opción A: exigir que `php antonella namespace` dé un namespace único por
  plugin (ej. `MyPlugin\`) — ya funciona así hoy, solo falta documentarlo.
- Opción B: si se extrae `antonella-framework/core`, el runtime es compartido
  vía Composer y la convivencia es trivial — la doc se reduce a "usa
  namespaces únicos en Controllers".
- Verificar que helpers globales (`config()`, blade) usen guards
  `function_exists` para no redeclararse entre plugins.
```

---

## Issue 3 — Actualizar `antonella-agent-pack` a la API v2

**Por qué está pendiente:** es un repo externo (no clonado en este workspace)
y sus normatives deben documentar la **API final** de v2 — actualizarlo antes
de cerrar la decisión del Issue 1 arriesga a documentar una arquitectura que
cambie (runtime en `src/` vs en `vendor/`).

**Repo:** `cehojac/antonella-agent-pack`
**Título:** `feat: Alinear normatives y skills con la arquitectura v2`

```markdown
## Contexto
El agent-pack documenta la arquitectura v1 (`config/Config.php` monolítico,
`src/Middleware/`, comando `makeup`). La v2 ya tiene la API casi cerrada
(rama `v2` en realdaveblanch/antonella-framework-for-wp).

## Cambios necesarios
- `normative/architecture_standards.md`: `config/Config.php` → `config/*.php`
  (16 archivos) + `Config::get()` + aliases; eliminar `src/Middleware/`;
  añadir `src/Services/` y `src/Models/` (modelo `$wpdb` ligero por defecto,
  Eloquent opcional vía `antonella-framework/wordpress-eloquent-models`)
- `normative/security_standards.md`: nombres reales de `Security.php`
  (`verify_nonce`, `check_user_capability`); documentar nonce automático en
  POST de `Request` y `permission_callback` obligatorio en REST
- `normative/database_standards.md`: `config/database.php` (`tables`/`updates`)
  + estrategia Model `$wpdb` vs Eloquent opcional
- `normative/deployment.md` + `skills/04-audit-and-release/`:
  `makeup` → `build` + `.antonellaignore` + `audit` (`wp plugin check`)
- Callbacks: documentar sintaxis `[Class::class, 'method']` +
  `CallbackResolver` (retrocompat v1)

## Prerequisito
Esperar a que se resuelva el issue de extracción `core` para no documentar
dos veces si el runtime se mueve a `vendor/`.
```

---

## Issue 4 — Guards `ABSPATH` en el runtime — **IMPLEMENTADO (21 dic 2026): opción A**

**Repo destino:** `cehojac/antonella-framework-for-wp`
**Título sugerido:** `feat(security): ABSPATH guards en archivos del runtime`

```markdown
## Contexto
`antonella doctor` sobre un proyecto real reporta ~34 errores
`ABSPATH_GUARD`: ningún archivo `src/**/*.php` del runtime tiene
`defined('ABSPATH')` — plugin-check y la convención WP esperan el guard
en cada PHP file del plugin.

## Por qué no es un parche trivial
- `src/helpers.php` se carga vía composer `files` autoload → se incluye en
  cualquier proceso PHP que toque `vendor/autoload.php` — incluido
  `php antonella` (CLI, sin WordPress → ABSPATH indefinido → `exit`
  mataría la consola).
- `src/Helpers/*.php` se incluyen desde `helpers.php` → mismo problema.
- `src/Commands/*` del usuario los carga la CLI con `include_once` → idem.
- `src/Config.php` lo lee el CLI en proyectos v1 (`newConfig()`) → idem.

## Opciones
- A) Guard en clases lazy-loaded (Controllers/Models/Services/Widgets/
  core `Api/Install/Request/…`), excluyendo `helpers.php`, `Helpers/`,
  `Commands/`, `Config.php` — la CLI nunca las toca en runtime plugin.
- B) Guard condicional con la CLI definiendo `ANTONELLA_CLI` — cubre todo
  pero añade contrato entre repos.
- C) Documentar "no guard" como decisión consciente — archivos de clase
  sin side-effects no ejecutan nada si se piden directo.

Recomendación: A. Verificación: `php tests/smoke.php` (define ABSPATH) +
`php antonella list` en proyecto (no debe morir).

**Implementación (opción A):** guard `defined('ABSPATH') or exit;` añadido tras
el `namespace` en los 24 archivos lazy-loaded de `src/` (Api, Install, Request,
Security, Hooks, PostTypes, Shortcodes, Widgets, Gutenberg, Admin, MenuIcon,
ConfigRepository, CallbackResolver, Init, Start, Desactivate, Uninstall, Language,
Users, Models/Services/Controllers de ejemplo). Excluidos por contrato CLI:
`helpers.php` (composer files autoload), `Helpers/*`, `Config.php` y los
`index.php` "silence is golden" (ya son side-effect free). Nota técnica: en
archivos con namespace el guard debe ir DESPUÉS de la declaración `namespace` —
PHP exige que sea la primera sentencia del archivo.
```

---

## Estado de bloqueo respecto a la v2

El boilerplate (este repo) está **funcionalmente completo** para v2 salvo
estos puntos — ninguno bloquea empezar el trabajo del CLI:

- La extracción a `core` es **empaquetado/versionado, no funcional**: el CLI
  ya funciona hoy como `require-dev` con el runtime embebido en `src/`.
- La doc multi-plugin es **solo documentación**.
- El agent-pack es **tooling de IA externo** al producto.

Lo que queda para la v2 completa son los **5 issues del repo CLI**
(`antonella-framework/antonella`), que se ejecutan en ese repositorio.

---

## Tarea pendiente inmediata (16 dic)

**Lanzar SOLO el fix del icono de admin a la rama `dev`** (el PR anterior lo
borró el jefe y hay que re-subirlo a una rama nueva llamada `dev`):

- Rama `dev` ya creada y pusheada a `origin` (este fork):
  `upstream/master` + cherry-pick del commit `f25911a`
  (`Fix admin menu icon resolution for WordPress 7.2`, 3 ficheros).
- **PR #37 lanzada**: `realdaveblanch:dev` → `cehojac:1.9.x`
  (upstream no tenía `dev`; la base correcta según el jefe era `1.9.x`).
  El PR muestra 10 commits = 9 de historia de master pendiente en 1.9.x + el fix.
- El fix del icono también está portado a `v2` (`f5e99b4`, con
  `src/MenuIcon.php` integrado en `Admin`/`PostTypes` v2).
- **NADA del trabajo v2 debe entrar en PRs de fixes** — `dev` parte de
  `master`.

## Hallazgos del E2E en WordPress real (producción)

- ~~Fatal multi-plugin `ANTONELLA_PLUGIN_FILE`~~ → **FIXED** (sin commitear
  aún): la constante era **global** — con 2+ plugins Antonella activos, el
  primero en cargar (orden alfabético de `active_plugins`) la "ganaba" y los
  `register_activation/deactivation/uninstall_hook` del segundo se
  registraban sobre el archivo del primero. Síntomas observados:
  warning `Constant already defined`, tablas no creadas al activar,
  `Fatal: class "Antonella\GUITARS\Uninstall" not found` al borrar
  (el callback de uninstall quedó almacenado bajo el basename del otro
  plugin → autoloader equivocado). Fix: constante namespaced
  `define(__NAMESPACE__ . '\\ANTONELLA_PLUGIN_FILE', __FILE__)` en
  `antonella-framework.php` + `Config::plugin_file()` resuelve la
  namespaced primero con fallback global. Test de regresión en
  `RuntimeTest::test_plugin_file_prefers_namespaced_constant`.
- ~~dbDelta `ALTER COLUMN id SET DEFAULT ''` en re-activación~~ → **FIXED**
  (sin commitear aún): al reactivar sobre una tabla existente, dbDelta
  generaba un ALTER inválido sobre la columna AUTO_INCREMENT (MySQL 8).
  `Install::create_tables` ahora hace `SHOW TABLES LIKE` y omite dbDelta si
  la tabla ya existe; la evolución de esquema sigue vía config `updates` →
  `update_table_columns`/`add_column_if_not_exists`.
- Runtime `src/` re-sincronizado a ambos proyectos E2E (guitars estaba
  desactualizado: le faltaban `MenuIcon.php`, validación de identificadores
  y el hardening). Zips reconstruidos 2026-12-16.
- ~~Comportamiento actual al desinstalar: solo se borran opciones~~ →
  **DECIDIDO e IMPLEMENTADO (21 dic 2026)**: retención por defecto +
  opt-in de borrado total. Nueva clave `drop_tables_on_uninstall` en
  `config/database.php` (default `false`); cuando es `true`,
  `Uninstall::index()` hace `DROP TABLE IF EXISTS` de las tablas de
  `database.tables` con la misma validación de identificadores que
  `Install` (regex `/^[A-Za-z_]\w*$/`, prefijo `$wpdb->prefix`).
  Tests en `RuntimeTest::test_uninstall_drops_tables_when_enabled` y
  `test_uninstall_retains_tables_by_default`.
- Pendiente de verificación real: activación crea tablas (`dbDelta`),
  desinstalación limpia por plugin, `doctor --plugin-check` en Docker.

## Hallazgos del E2E antonella-bookings (pendientes)

- **`add model` / `make:model --eloquent` rotos**: el paquete
  `antonella-framework/wordpress-eloquent-models` NO está publicado en
  Packagist (el repo existe en GitHub). `composer require` se queda
  resolviendo indefinidamente → hay que publicar el paquete o cambiar el
  comando a un `vcs` repo / mensaje de error claro con timeout.
  (CLI: `src/Commands/Add.php::AddModel`, `MakeModel::eloquentInstalled`.)
- ~~`remove dd` fallaba~~ → **FIXED** (sesión E2E bookings): faltaba
  `--dev` (add instala en require-dev) y `--no-interaction` en todos los
  `exec('composer …')` del CLI; además los fallos ahora muestran las
  últimas líneas del output de composer.
  Roundtrip `add dd` → `remove dd` verificado OK.
- ~~**Faltan generadores**: `make:taxonomy` y `make:option`~~ → **IMPLEMENTADO**
  en la consola (PR abierta en `antonella-framework/antonella`, rama
  `feature/make-taxonomy-option`): ambos escriben en `config/*.php` (v2)
  o en propiedades legacy (v1) con dedupe; 13/13 tests en verde.
- Zip de producción: `src/`+`vendor/` en el zip son correctos (el plugin +
  autoloader `--no-dev`); lo excluido es tooling dev — verificado 0 fugas.
- Multi-plugin: Antonella = un boilerplate por plugin (no hay modo "una
  instalación, N plugins"); la convivencia es en el mismo WordPress con
  namespaces únicos — `antonella-guitars` + `antonella-bookings` coexisten
  bien tras el fix del rewriter a `tests/`.

## Propuestas nuevas (test de uso real, diciembre 2026)

### A. Runtime self-check de guards (candidato v2.1)

El framework podría incluir un mini-scanner en runtime que, en activación o
`admin_init`, recorra su propio `src/` detectando PHP ejecutables sin guard
(misma lógica que `security-check.php`) y muestre un admin notice si aparecen
archivos no protegidos **añadidos tras la instalación** (otro plugin
comprometido, copias manuales al servidor…). Es el patrón de file-integrity
monitoring de Wordfence a pequeña escala, con coste pequeño porque la lógica
de detección ya existe y está probada.

**Límite conocido**: no protege contra un zip manipulado *antes* de instalar
(quien manipula el zip controla también el checker). Ese vector solo se cubre
con verificación externa (checksums/firma de releases o distribución por
canales oficiales).

### B. Limpieza de dependencias de `wordpress-eloquent-models`

Medido sobre instalación real: el paquete instala ~13 MB, de los cuales hay
tres dependencias muertas o redundantes con WordPress:

- `illuminate/filesystem` — cero usos en todo el código (dependencia muerta)
- `thunderer/shortcode` — cero usos; WordPress tiene shortcodes nativos
- `bordoni/phpass` — solo se usa en `PasswordService`; WordPress incluye
  `wp_hash_password()`/`wp_check_password()` nativos (es literalmente la
  misma librería que WP empaqueta en `wp-includes/class-phpass.php`)

Recortarlas ahorra ~2 MB, varios paquetes transitivos y superficie de
vulnerabilidades. `PasswordService` se reescribe en ~10 líneas sobre la API
nativa. Detalle completo en el comentario de la PR #44.

### C. Falsos positivos aceptados de plugin-check (documentados en código)

Tras el análisis con plugin-check 2.2.0 oficial quedan 2-3 falsos positivos
conscientes y justificados en el propio código (comentarios `NOTE FOR
REVIEWERS` para la revisión humana de wp.org):

- `config/*.php` llevan guard dual (`ABSPATH or ANTONELLA_CLI`) — el sniff
  solo reconoce el patrón simple, pero el dual es el correcto porque la
  consola lee esos archivos fuera de WordPress
- `src/helpers.php` no puede llevar guard de ningún tipo: Composer lo carga
  vía files-autoload y cualquier herramienta PHP que cargue el autoloader
  del proyecto (phpunit, phpstan, phpcs…) moriría. Es inerte (solo define
  funciones)
