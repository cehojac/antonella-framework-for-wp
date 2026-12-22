<?php

namespace CH;

defined('ABSPATH') or exit;

/**
 * Resolves config callback specifications into real callables.
 *
 * Supported formats (backwards compatible with v1):
 * - 'function_name'                   (native function)
 * - 'Vendor\\Class::method'           (v1 string syntax)
 * - [SomeClass::class, 'method']      (v2 navigable syntax)
 * - [$instance, 'method']             (object method)
 * - Closure                           (anonymous function)
 *
 * Non-static methods referenced by class name are resolved by
 * instantiating the class (controllers are plain classes, no DI).
 */
class CallbackResolver
{
    /**
     * Resolve a callback specification into a callable.
     *
     * @param mixed $spec
     * @return callable|null
     */
    public static function resolve($spec)
    {
        if (is_callable($spec)) {
            return $spec;
        }

        // 'Vendor\\Class::method' -> [class, method]
        if (is_string($spec) && str_contains($spec, '::')) {
            $spec = explode('::', $spec, 2);
        }

        // [Class::class, 'method'] with a non-static method -> instantiate.
        // Instantiation is restricted to the plugin's own namespace —
        // config-declared callbacks must be plugin classes, never an
        // arbitrary autoloadable class with constructor side-effects.
        if (is_array($spec)
            && isset($spec[0], $spec[1])
            && is_string($spec[0]) && is_string($spec[1])
            && class_exists($spec[0])
            && method_exists($spec[0], $spec[1])
        ) {
            $class = ltrim($spec[0], '\\');
            if (str_starts_with($class, __NAMESPACE__ . '\\')) {
                return [new $class(), $spec[1]];
            }
        }

        return null;
    }

    /**
     * Whether the specification resolves to a callable.
     *
     * @param mixed $spec
     * @return bool
     */
    public static function is_resolvable($spec): bool
    {
        return self::resolve($spec) !== null;
    }
}
