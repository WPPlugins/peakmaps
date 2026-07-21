<?php
/**
 * PeakMaps — registrerer Gutenberg-blokka «nu/topper».
 * Blokka gir et grafisk grensesnitt for [peakmaps_table]-shortcoden.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Registrer blokk-script og blokk-type.
 */
function peakmaps_register_topper_block() {

    wp_register_script(
        'nu-topper-block',
        PEAKMAPS_URL . 'assets/js/nu-topper-block.js',
        array(
            'wp-blocks',
            'wp-element',
            'wp-block-editor',
            'wp-components',
            'wp-i18n',
            'wp-api-fetch',
            'wp-server-side-render',
        ),
        PEAKMAPS_VERSION,
        false
    );

    wp_register_style(
        'nu-topper-block-editor',
        PEAKMAPS_URL . 'assets/css/nu-topper-block.css',
        array( 'wp-edit-blocks' ),
        PEAKMAPS_VERSION
    );

    wp_set_script_translations( 'nu-topper-block', 'peakmaps', PEAKMAPS_PATH . 'languages' );
    if ( function_exists('peakmaps_add_js_translations') ) peakmaps_add_js_translations( 'nu-topper-block' );

    $attributes = array(
        'kommune'    => array( 'type' => 'string',  'default' => '' ),
        'fylke'      => array( 'type' => 'string',  'default' => '' ),
        'min_hoyde'  => array( 'type' => 'string',  'default' => '' ),
        'max_hoyde'  => array( 'type' => 'string',  'default' => '' ),
        // MÅ være identisk med defaulten i assets/js/nu-topper-block.js — Gutenberg krever at
        // PHP- og JS-siden registrerer samme standardverdi, ellers rendres blokken med andre
        // kolonner enn editoren viser (det var slik en uvalgt "Les mer"-kolonne dukket opp).
        'kolonner'   => array( 'type' => 'string',  'default' => 'name,hoyde,kommune,fylke,besokt,gpx' ),
        'sorter'     => array( 'type' => 'string',  'default' => 'hoyde_m' ),
        'retning'    => array( 'type' => 'string',  'default' => 'desc' ),
        'grense'     => array( 'type' => 'integer', 'default' => 100 ),
        'filtre'     => array( 'type' => 'string',  'default' => '' ),
        'row_numbers' => array( 'type' => 'boolean', 'default' => false ),
    );
    // Lets an add-on (e.g. PeakMaps Pro, for its ex1–ex5 extra-field filters) register its
    // own block attributes without this file needing to know about it.
    $filtered = apply_filters( 'peakmaps_topper_block_attributes', $attributes );
    if ( is_array( $filtered ) ) {
        $attributes = $filtered;
    }

    register_block_type( 'nu/topper', array(
        'editor_script'   => 'nu-topper-block',
        'editor_style'    => 'nu-topper-block-editor',
        'render_callback' => 'peakmaps_topper_block_render',
        'attributes'      => $attributes,
    ) );
}
add_action( 'init', 'peakmaps_register_topper_block' );

/**
 * PHP render_callback: bygg og kjør [peakmaps_table]-shortcoden.
 * Kalles av Gutenberg (ServerSideRender) og på frontend.
 */
function peakmaps_topper_block_render( $attrs ) {
    // Se kommentar i peakmaps_kart_block_render: ikke kjør shortcode-rendringen (spørring + enqueue)
    // under REST, så lagrings-svarets JSON ikke ødelegges.
    if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_admin() ) {
        return '<div class="nu-peaks-table-wrap" data-nu-deferred="1"></div>';
    }

    $parts = array( '[peakmaps_table' );

    // Maps this block's own stored attribute names (Norwegian, unchanged since this block
    // was first built — renaming them would break already-published content that has this
    // block saved) to the shortcode's current public (English) attribute names. Only the
    // generated shortcode string uses the new names; the block's own attribute schema is untouched.
    $shortcode_attr = array(
        'kommune'  => 'municipality',
        'fylke'    => 'county',
        'kolonner' => 'columns',
        'sorter'   => 'sort',
        'retning'  => 'order',
        'filtre'   => 'filters',
    );

    // Add-ons can append their own string attribute keys here (e.g. ex1–ex5) via this filter,
    // matching whatever they added to peakmaps_topper_block_attributes above. A key an add-on
    // adds that isn't in $shortcode_attr above (e.g. 'ex1') is passed through unchanged.
    $str_atts = apply_filters(
        'peakmaps_topper_block_str_atts',
        array( 'kommune', 'fylke', 'kolonner', 'sorter', 'retning', 'filtre' )
    );
    if ( ! is_array( $str_atts ) ) {
        $str_atts = array( 'kommune', 'fylke', 'kolonner', 'sorter', 'retning', 'filtre' );
    }
    foreach ( $str_atts as $key ) {
        if ( isset( $attrs[ $key ] ) && $attrs[ $key ] !== '' ) {
            $shortcode_key = $shortcode_attr[ $key ] ?? $key;
            $parts[] = $shortcode_key . '="' . esc_attr( $attrs[ $key ] ) . '"';
        }
    }
    if ( isset( $attrs['min_hoyde'] ) && $attrs['min_hoyde'] !== '' ) {
        $parts[] = 'min_elevation="' . esc_attr( $attrs['min_hoyde'] ) . '"';
    }
    if ( isset( $attrs['max_hoyde'] ) && $attrs['max_hoyde'] !== '' ) {
        $parts[] = 'max_elevation="' . esc_attr( $attrs['max_hoyde'] ) . '"';
    }
    if ( isset( $attrs['grense'] ) && intval( $attrs['grense'] ) !== 100 ) {
        $parts[] = 'limit="' . intval( $attrs['grense'] ) . '"';
    }
    if ( ! empty( $attrs['row_numbers'] ) ) {
        $parts[] = 'row_numbers="yes"';
    }

    $shortcode = implode( ' ', $parts ) . ']';
    return do_shortcode( $shortcode );
}
