<?php
/**
 * Plugin Name: KathWare Site Core
 * Description: Integración de catálogos públicos JSON de KathWare. Uso propio; versión experimental.
 * Version: 0.1.0-alpha.1
 * Author: Katherine Vargas
 * License: GPL-3.0
 * Text Domain: kathware-site-core
 */
defined('ABSPATH') || exit;

// KWComment Migración incremental: no registrar los mismos shortcodes dos veces.
require_once __DIR__ . '/includes/catalogs.php';
add_action('init', static function () {
    $catalogs = [
        'kathware_apps' => 'apps',
        'kathware_ads' => 'anuncios',
        'kathware_support' => 'colaboraciones',
    ];
    foreach ($catalogs as $shortcode => $catalog) {
        if (!shortcode_exists($shortcode)) {
            add_shortcode($shortcode, static function () use ($catalog) {
                return kwj_catalog($catalog);
            });
        }
    }
});
