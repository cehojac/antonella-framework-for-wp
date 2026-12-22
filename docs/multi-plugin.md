# Convivencia multi-plugin — varios plugins Antonella en el mismo WordPress

Esta guía explica cómo coexisten dos o más plugins generados con Antonella
Framework v2 dentro de un mismo WordPress, y las reglas que hay que respetar
para que no se interfieran entre sí.

## Resumen ejecutivo

La convivencia funciona por diseño **si cada plugin tiene un namespace único**.
El comando `php antonella namespace` (ejecutado al crear el proyecto o en
cualquier momento posterior) reescribe el namespace base `CH` por uno propio
del plugin, y con eso cada plugin lleva su propia copia aislada del runtime.

```bash
php antonella namespace MYPLUGIN   # MYPLUGIN\Hooks, MYPLUGIN\Security, ...
```

## Por qué el namespace único es obligatorio

El runtime de Antonella vive embebido en `src/` dentro de cada plugin (es la
decisión de arquitectura de v2: no hay paquete `core` en `vendor/`). PHP solo
puede declarar una clase con el mismo nombre **una vez por request**:

- Si dos plugins activos comparten el namespace `CH`, el primero en cargar
  (orden alfabético en `active_plugins`) "gana" y el segundo usaría las clases
  del primero — con versiones posiblemente distintas, produciendo errores
  sutiles o fatales.
- Con namespaces únicos (`GUITARS\Hooks`, `BOOKINGS\Hooks`) cada plugin carga
  exactamente su copia, y ambas pueden incluso estar en versiones distintas
  del runtime sin interferirse.

**Regla 1: nunca publiques dos plugins con el namespace por defecto `CH`.**
El generador ya asigna un namespace aleatorio al crear el proyecto; si creas
el plugin a mano o clonas otro plugin como base, ejecuta `php antonella
namespace` antes de activarlo.

## Mecanismos de aislamiento que ya trae la v2

Verificados en el código del runtime:

1. **Constante de plugin namespaced** — `antonella-framework.php` define
   `define(__NAMESPACE__ . '\ANTONELLA_PLUGIN_FILE', __FILE__)`, así los
   hooks de activación/desinstalación de cada plugin apuntan a su propio
   archivo aunque haya varios activos. `Config::plugin_file()` resuelve la
   constante namespaced primero y solo cae a la global legacy si existe
   (compatibilidad v1).
2. **Guards en funciones globales** — los helpers globales (`config()` en
   `src/helpers.php`, `view()` en `src/Helpers/blade.php`) se declaran con
   `function_exists`/`class_exists`, así dos plugins pueden cargar sus
   helpers sin redeclarar funciones.
3. **Autoloader propio por plugin** — cada plugin compila su `vendor/` con
   `composer install --no-dev` en el build, sin dependencias externas del
   runtime, así que no hay autoloaders compartidos que puedan colisionar.

**Regla 2: si añades funciones globales propias en `src/helpers.php` o en
`src/Helpers/`, envuélvelas siempre en `if (!function_exists('...'))`.**
Mismo criterio para constantes globales: prefiere constantes namespaced
(`__NAMESPACE__ . '\MICONSTANTE'`).

## Qué NO comparten los plugins

- **Tablas y opciones:** cada plugin define las suyas en `config/database.php`
  y `config/options.php` con sus propios nombres/prefijos — no hay estado
  compartido salvo que lo implementes expresamente.
- **El runtime:** cada plugin tiene su copia. Si corriges o actualizas el
  runtime en uno, los demás **no** se actualizan solos. Usa el comando de
  sincronización del CLI (`update:runtime`) para llevar el runtime canónico a
  plugins existentes.

## Checklist de verificación rápida

Antes de activar dos plugins Antonella en el mismo sitio:

- [ ] Cada plugin tiene namespace distinto (revisa la primera línea de
      `src/Config.php` o `composer.json` → `autoload.psr-4`)
- [ ] Los slugs de tablas/opciones no colisionan entre plugins
- [ ] Ambos activos a la vez: no aparece el warning `Constant already defined`
      ni fatales de clases no encontradas al activar/desinstalar
- [ ] Las tablas de cada plugin se crean al activar **el suyo** (bug histórico
      resuelto en v2: antes los hooks de activación se registraban sobre el
      archivo del plugin que cargaba primero)

## Referencias

- `PENDING.md` — decisión de no extraer el runtime a un paquete `core` y su
  justificación (es la base de este documento).
- Issue upstream #32 — conflicto histórico de autoloaders en producción que
  motiva el aislamiento por namespace.
