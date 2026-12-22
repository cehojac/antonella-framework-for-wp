<?php

namespace CH;

defined('ABSPATH') or exit;

class MenuIcon
{
    const FALLBACK_ICON = 'antonella-icon.png';

    /**
     * Resolve a configured menu icon into a value accepted by WordPress.
     *
     * File names are resolved inside assets/img. WordPress-native icon values
     * (Dashicons, data URI SVGs, URLs, none/div and namespaced icons) are
     * passed through unchanged when the running WordPress version supports them.
     *
     * @param string|null $icon Configured icon value.
     * @return string Icon value ready for add_menu_page() or register_post_type().
     */
    public static function resolve($icon)
    {
        $icon = is_string($icon) ? trim($icon) : '';
        $assets_url = trailingslashit(plugins_url('assets/img', dirname(__FILE__)));
        $fallback_url = $assets_url . self::FALLBACK_ICON;

        if ($icon === '') {
            return $fallback_url;
        }

        if (self::isWordPressIconValue($icon)) {
            return $icon;
        }

        if (self::isNamespacedIcon($icon)) {
            if (function_exists('wp_is_valid_icon_name') && wp_is_valid_icon_name($icon)) {
                return $icon;
            }

            return $fallback_url;
        }

        return $assets_url . ltrim($icon, '/');
    }

    /**
     * Check whether the value is already a WordPress-native menu icon value.
     *
     * @param string $icon Icon value.
     * @return bool
     */
    private static function isWordPressIconValue($icon)
    {
        return in_array($icon, ['none', 'div'], true)
            || str_starts_with($icon, 'dashicons-')
            || str_starts_with($icon, 'data:image/svg+xml;base64,')
            || str_starts_with($icon, '//')
            || preg_match('#^https?://#i', $icon) === 1;
    }

    /**
     * Check whether the value has the namespaced icon format used since WordPress 7.2.
     *
     * @param string $icon Icon value.
     * @return bool
     */
    private static function isNamespacedIcon($icon)
    {
        return preg_match(
            '#^[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?/[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?$#D',
            $icon
        ) === 1;
    }
}
