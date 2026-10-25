<?php
/**
 * Asset-registrering og innlasting for PeakMaps.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Enqueue frontend-assets.
 * Assets blir registrerte her, men bare enqueuede av shortcode-klassen
 * slik at ingenting lastes på sider uten kart.
 */
function peakmaps_register_frontend_assets() {
    if ( is_admin() ) { return; }
    // Runs once. The shortcodes call this themselves before enqueuing: in a block theme the
    // page content (and so the shortcode) is rendered BEFORE 'wp_enqueue_scripts' fires,
    // and wp_add_inline_script() on a not-yet-registered handle is silently dropped — which
    // left block-theme sites without the map's GPX loader settings (nu_lazy, so tracks never
    // drew) and without the peaks table's script (filters, sorting and paging did nothing).
    static $done = false;
    if ( $done ) { return; }
    $done = true;

    wp_register_script( 'peakmaps-leaflet',       PEAKMAPS_URL . 'assets/js/leaflet.js',               array(),                                          PEAKMAPS_VERSION, true );
    wp_register_script( 'peakmaps-markercluster', PEAKMAPS_URL . 'assets/js/leaflet.markercluster.js',  array( 'peakmaps-leaflet' ),                            PEAKMAPS_VERSION, true );
    wp_register_script( 'peakmaps-latlng-utm',    PEAKMAPS_URL . 'assets/js/L.LatLng.UTM.js',           array( 'peakmaps-leaflet' ),                            PEAKMAPS_VERSION, true );
    wp_register_script( 'peakmaps-utm',           PEAKMAPS_URL . 'assets/js/nu-utm.js',                  array( 'peakmaps-leaflet', 'peakmaps-latlng-utm' ),           PEAKMAPS_VERSION, true );
    $nu_def      = get_option( 'peakmaps_kart_defaults', array() );
    $nu_utm_zone = isset( $nu_def['utm_zone'] ) ? absint( $nu_def['utm_zone'] ) : 33;
    if ( $nu_utm_zone < 1 || $nu_utm_zone > 60 ) { $nu_utm_zone = 33; }
    wp_localize_script( 'peakmaps-utm', 'peakmapsUtm', array(
        'utmZone' => $nu_utm_zone,
    ) );
    wp_register_script( 'peakmaps-fullscreen',    PEAKMAPS_URL . 'assets/js/Control.FullScreen.js',      array( 'peakmaps-leaflet' ),                            PEAKMAPS_VERSION, true );
    wp_register_script( 'peakmaps-main',          PEAKMAPS_URL . 'assets/js/nu_script.js',               array( 'jquery', 'wp-i18n', 'peakmaps-leaflet', 'peakmaps-markercluster', 'peakmaps-latlng-utm', 'peakmaps-utm', 'peakmaps-fullscreen' ), PEAKMAPS_VERSION, true );
    wp_register_script( 'peakmaps-combobox',      PEAKMAPS_URL . 'assets/js/nu-combobox.js',             array( 'wp-i18n' ),                               PEAKMAPS_VERSION, true );
    wp_register_script( 'peakmaps-topper-inline', false, array( 'jquery' ), PEAKMAPS_VERSION, true );
    if ( function_exists( 'peakmaps_add_js_translations' ) ) { peakmaps_add_js_translations( 'peakmaps-main' ); peakmaps_add_js_translations( 'peakmaps-combobox' ); }

    wp_register_style( 'peakmaps-leaflet',             PEAKMAPS_URL . 'assets/css/leaflet.css',                array(),                   PEAKMAPS_VERSION );
    wp_register_style( 'peakmaps-markercluster',       PEAKMAPS_URL . 'assets/css/MarkerCluster.css',          array( 'peakmaps-leaflet' ),     PEAKMAPS_VERSION );
    wp_register_style( 'peakmaps-markercluster-default', PEAKMAPS_URL . 'assets/css/MarkerCluster.Default.css', array( 'peakmaps-markercluster' ), PEAKMAPS_VERSION );
    wp_register_style( 'peakmaps-main',                PEAKMAPS_URL . 'assets/css/nu_main_css.css',            array(),                   PEAKMAPS_VERSION );
    wp_register_style( 'peakmaps-topper',              PEAKMAPS_URL . 'assets/css/nu-topper.css',              array(),                   PEAKMAPS_VERSION );
}
add_action( 'wp_enqueue_scripts', 'peakmaps_register_frontend_assets' );
