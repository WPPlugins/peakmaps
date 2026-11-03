<?php
/**
 * PeakMaps — «nu/kart» Gutenberg-blokk.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function peakmaps_register_kart_block() {

    wp_register_script(
        'nu-kart-block',
        PEAKMAPS_URL . 'assets/js/nu-kart-block.js',
        array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
        PEAKMAPS_VERSION,
        false
    );

    wp_register_style(
        'nu-kart-block-editor',
        PEAKMAPS_URL . 'assets/css/nu-topper-block.css',
        array( 'wp-edit-blocks' ),
        PEAKMAPS_VERSION
    );

    $attrs = array(
        // Filter
        'kommune'          => array( 'type' => 'string',  'default' => '' ),
        'fylke'            => array( 'type' => 'string',  'default' => '' ),
        'min_hoyde'        => array( 'type' => 'string',  'default' => '' ),
        'max_hoyde'        => array( 'type' => 'string',  'default' => '' ),
        'besokt'           => array( 'type' => 'string',  'default' => '' ),
        'loc'              => array( 'type' => 'string',  'default' => '' ),
        // Kartinnstillinger
        'width'            => array( 'type' => 'string',  'default' => '' ),
        'height'           => array( 'type' => 'string',  'default' => '' ),
        'zoom'             => array( 'type' => 'string',  'default' => '' ),
        'line_color'       => array( 'type' => 'string',  'default' => '#d93025' ),
        'line_width'       => array( 'type' => 'number',  'default' => 3 ),
        'cluster_mode'     => array( 'type' => 'boolean', 'default' => true ),
        'show_cluster_btn' => array( 'type' => 'boolean', 'default' => true ),
        'show_ruter'       => array( 'type' => 'boolean', 'default' => true ),
        'show_punkter'     => array( 'type' => 'boolean', 'default' => true ),
        'graph'            => array( 'type' => 'boolean', 'default' => false ),
        'fullscreen'       => array( 'type' => 'boolean', 'default' => true ),
    );
    // Lets an add-on (e.g. PeakMaps Pro, for its ex1–ex5 filter attributes) register
    // its own block attributes without this file needing to know about it — mirrors
    // peakmaps_topper_block_attributes for the "PeakMaps Peaks" table block.
    $filtered_attrs = apply_filters( 'peakmaps_map_block_attributes', $attrs );
    if ( is_array( $filtered_attrs ) ) {
        $attrs = $filtered_attrs;
    }

    wp_set_script_translations( 'nu-kart-block', 'peakmaps', PEAKMAPS_PATH . 'languages' );
    if ( function_exists('peakmaps_add_js_translations') ) peakmaps_add_js_translations( 'nu-kart-block' );
    register_block_type( 'nu/kart', array(
        'editor_script'   => 'nu-kart-block',
        'editor_style'    => 'nu-kart-block-editor',
        'render_callback' => 'peakmaps_kart_block_render',
        'attributes'      => $attrs,
    ) );
}
add_action( 'init', 'peakmaps_register_kart_block' );

function peakmaps_kart_block_inline_labels() {
    $nu_global = function_exists('get_option') ? get_option('peakmaps_kart_defaults', array()) : array();
    $map_defaults = array(
        'zoom'   => ( isset($nu_global['zoom']) && $nu_global['zoom'] !== '' ) ? absint($nu_global['zoom']) : 7,
        'width'  => ( isset($nu_global['width'])  && $nu_global['width']  !== '' ) ? $nu_global['width']  : '100%',
        'height' => ( isset($nu_global['height']) && $nu_global['height'] !== '' ) ? $nu_global['height'] : '500px',
    );
    wp_add_inline_script( 'nu-kart-block',
        'window.nuMapDefaults = ' . wp_json_encode($map_defaults) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'peakmaps_kart_block_inline_labels' );

function peakmaps_kart_block_render( $attrs ) {
    // Under REST-forespørsler (f.eks. når lagrings-svaret bygger content.rendered, eller ved
    // autolagring) skal vi ikke kjøre den tunge rendringen / enqueue av skript. Det kan ellers
    // sende ut et PHP-varsel eller feile på ugyldig UTF-8 i en topp, noe som ødelegger JSON-
    // svaret («Responsen var ikke en gyldig JSON-respons»). content.rendered brukes ikke av
    // blokk-editoren, og den ekte frontend-visningen er ikke en REST-forespørsel — der rendres
    // kartet som normalt.
    if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_admin() ) {
        return '<div class="nu-map-container" data-nu-deferred="1"></div>';
    }

    static $block_count = 0;
    $block_count++;

    $s = function( $key, $default = '' ) use ( $attrs ) {
        return sanitize_text_field( $attrs[ $key ] ?? $default );
    };
    $b = function( $key ) use ( $attrs ) {
        return ! empty( $attrs[ $key ] ) ? 'yes' : 'no';
    };

    $filter = array(
        'kommune'   => $s('kommune'),
        'fylke'     => $s('fylke'),
        'min_hoyde' => ( $attrs['min_hoyde'] ?? '' ) !== '' ? floatval( $attrs['min_hoyde'] ) : '',
        'max_hoyde' => ( $attrs['max_hoyde'] ?? '' ) !== '' ? floatval( $attrs['max_hoyde'] ) : '',
        'besokt'    => $s('besokt'),
        'synlig'    => ( PeakMaps_Database::setting( 'show_hidden_map', 'yes' ) === 'yes' ) ? 'all' : 1,   // standard: vis skjulte på kart
        'grense'    => 100000,
    );

    $nu_global = function_exists('get_option') ? get_option('peakmaps_kart_defaults', array()) : array();

    $settings = array(
        // Internasjonale bakgrunnskart — Kartverkets kartlag er en Pro-funksjon.
        'base_layers'      => array( 'opentopo', 'osm' ),
        'default_layer'    => 'opentopo',
        'width'            => ( ( $attrs['width']  ?? '' ) !== '' ) ? sanitize_text_field( $attrs['width'] )  : ( ( ( $nu_global['width']  ?? '' ) !== '' ) ? $nu_global['width']  : '100%' ),
        'height'           => ( ( $attrs['height'] ?? '' ) !== '' ) ? sanitize_text_field( $attrs['height'] ) : ( ( ( $nu_global['height'] ?? '' ) !== '' ) ? $nu_global['height'] : '500px' ),
        'zoom'             => absint( ( $attrs['zoom'] ?? '' ) !== '' ? $attrs['zoom'] : ( $nu_global['zoom'] ?? 7 ) ),
        'line_color'       => sanitize_hex_color( $attrs['line_color'] ?? '#d93025' ) ?: '#d93025',
        'line_width'       => min( 12, max( 1, absint( $attrs['line_width'] ?? 3 ) ?: 3 ) ),
        'cluster_mode'     => $b('cluster_mode'),
        'cluster_radius'   => absint( $nu_global['cluster_radius'] ?? 0 ),
        'show_cluster_btn' => $b('show_cluster_btn'),
        'show_ruter'       => $b('show_ruter'),
        'show_punkter'     => $b('show_punkter'),
        'graph'            => $b('graph'),
        'fullscreen'       => $b('fullscreen'),
        'hires_gpx'        => ( ( $nu_global['hires_gpx'] ?? 'no' ) === 'yes' ) ? 'yes' : 'no',
        'show_start_end'   => ( ( $nu_global['show_start_end'] ?? 'yes' ) === 'no' ) ? 'no' : 'yes',
        'graph_time'       => ( ( $nu_global['graph_time'] ?? 'no' ) === 'yes' ) ? 'yes' : 'no',
        'graph_slope'      => ( ( $nu_global['graph_slope'] ?? 'no' ) === 'yes' ) ? 'yes' : 'no',
        'graph_peaks'      => ( ( $nu_global['graph_peaks'] ?? 'yes' ) === 'no' ) ? 'no' : 'yes',
        'line_slope'       => ( ( $nu_global['line_slope'] ?? 'no' ) === 'yes' ) ? 'yes' : 'no',
        'stat_min'         => ( ( $nu_global['stat_min'] ?? 'yes' ) === 'no' ) ? 'no' : 'yes',
        'stat_max'         => ( ( $nu_global['stat_max'] ?? 'yes' ) === 'no' ) ? 'no' : 'yes',
        'stat_up'          => ( ( $nu_global['stat_up'] ?? 'yes' ) === 'no' ) ? 'no' : 'yes',
        'stat_down'        => ( ( $nu_global['stat_down'] ?? 'yes' ) === 'no' ) ? 'no' : 'yes',
        'stat_len'         => ( ( $nu_global['stat_len'] ?? 'yes' ) === 'no' ) ? 'no' : 'yes',
        'scale_unit'       => ( in_array( ( $nu_global['scale_unit'] ?? 'metric' ), array('metric','imperial','both'), true ) ? ( $nu_global['scale_unit'] ?? 'metric' ) : 'metric' ),
        'graph_color'      => ( sanitize_hex_color( $nu_global['graph_color'] ?? '' ) ?: '#d93025' ),
    );

    // Utvidelsespunkt for PeakMaps Pro: legg til/overstyr kartlag, markørstil, m.m.
    $filter   = apply_filters( 'peakmaps_map_query_filter', $filter, $attrs, 'block' );
    $settings = apply_filters( 'peakmaps_map_settings', $settings, $attrs, 'block' );

    $peaks = class_exists( 'PeakMaps_Database' ) ? PeakMaps_Database::query( $filter ) : array();
    $loc   = $s('loc');

    $center = '';
    foreach ( $peaks as $p ) {
        if ( $loc && ( $p['slug'] === $loc || strtolower( $p['name'] ) === strtolower( $loc ) ) ) {
            $center = $p['position'];
            break;
        }
        if ( ! $center && $p['position'] ) {
            $center = $p['position'];
        }
    }

    PeakMaps_Item_Shortcode::enqueue_assets();

    $block_id = 'nu-block-' . $block_count;

    ob_start();
    ?>
    <div class="nu-map-container"
         id="<?php echo esc_attr( $block_id ); ?>"
         data-settings="<?php echo esc_attr( wp_json_encode( $settings ) ); ?>"
         data-zoom="<?php echo absint( $settings['zoom'] ?: 7 ); ?>"
         data-peaks="<?php echo esc_attr( wp_json_encode( PeakMaps_Item_Shortcode::slim_peaks( $peaks ) ) ); ?>"
         data-loc="<?php echo esc_attr( $loc ); ?>"
         data-center="<?php echo esc_attr( $center ); ?>"
         data-proxy="<?php echo esc_url( rest_url( 'peakmaps/v1/gpx' ) ); ?>"
         <?php // The filter takes and returns an ARRAY of attribute name => value — never a markup string — and peakmaps_build_attrs() escapes every name and value at the point of output, so a callback cannot inject attributes or markup of its own.
         echo peakmaps_build_attrs( apply_filters( 'peakmaps_map_container_attrs', array(), $settings ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- peakmaps_build_attrs() escapes every attribute name (whitelist regex) and value (esc_attr) it returns; see its docblock in peakmaps.php. ?>>
        <div class="nu-map"></div>
        <?php if ( 'yes' === $settings['graph'] ) : ?>
        <div class="nu-graph">
            <div class="nu-elev-header">
                <div class="nu-elev-stats"></div>
            </div>
            <canvas class="nu-elev-canvas"></canvas>
        </div>
        <?php endif; ?>
        <?php do_action( 'peakmaps_map_container_markup', $settings ); ?>
    </div>
    <?php echo wp_kses_post( PeakMaps_Item_Shortcode::render_branding_credit() ); ?>
    <?php
    return ob_get_clean();
}
