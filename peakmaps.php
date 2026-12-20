<?php
/**
 * Plugin Name: PeakMaps
 * Plugin URI:  https://consigno.no/peakmaps
 * Description: Map plugin with GPX tracks, markers, elevation profile, and its own peak database.
 * Author:      consigno
 * Author URI:  https://consigno.no
 * Version:     2.13.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: peakmaps
 * Domain Path: /languages
 *
 * License:     GNU General Public License v3.0
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'PEAKMAPS_VERSION',    '2.13.0' );
define( 'PEAKMAPS_URL',        plugin_dir_url( __FILE__ ) );
define( 'PEAKMAPS_PATH',       plugin_dir_path( __FILE__ ) );
define( 'PEAKMAPS_ASSETS_URL', PEAKMAPS_URL . 'assets/' );
// The settings page has tabs (2.9.90+): add-ons hook into peakmaps_settings_tab_{id} and the
// peakmaps_settings_tabs filter instead of peakmaps_settings_page_extra.
define( 'PEAKMAPS_SETTINGS_TABS', 1 );

/**
 * Forced plugin language from the settings page ('auto' | 'nb_NO' | 'es_ES' | 'en_US').
 * 'auto' follows the WordPress site/user locale as normal.
 */
function peakmaps_plugin_lang() {
    $opts = get_option( 'peakmaps_kart_defaults', array() );
    $lang = isset( $opts['plugin_lang'] ) ? $opts['plugin_lang'] : 'auto';
    return in_array( $lang, array( 'nb_NO', 'es_ES', 'en_US' ), true ) ? $lang : 'auto';
}

/**
 * The language PeakMaps actually runs in: 'nb' (Norwegian Bokmål), 'es' (Spanish), 'en'
 * (English, the source language) or 'other' (automatic, and a site language PeakMaps has no
 * bundled translation for — WordPress's own language packs apply there, if any).
 */
function peakmaps_active_lang() {
    $forced = peakmaps_plugin_lang();
    if ( 'nb_NO' === $forced ) { return 'nb'; }
    if ( 'es_ES' === $forced ) { return 'es'; }
    if ( 'en_US' === $forced ) { return 'en'; }
    // auto: follow the site (or, in the admin, the user's) language.
    $loc = determine_locale();
    if ( 0 === strpos( $loc, 'nb' ) || 0 === strpos( $loc, 'nn' ) || 0 === strpos( $loc, 'no' ) ) { return 'nb'; }
    if ( 0 === strpos( $loc, 'es' ) ) { return 'es'; }
    return ( 0 === strpos( $loc, 'en' ) ) ? 'en' : 'other';
}

/**
 * True when the bundled Spanish translation should be loaded although the language is only
 * followed automatically: the site runs in a Spanish locale (es_ES, es_MX …) and WordPress has
 * no language pack of its own for PeakMaps in that locale.
 */
function peakmaps_auto_uses_bundled_es( $domain = 'peakmaps' ) {
    if ( 'auto' !== peakmaps_plugin_lang() || 'es' !== peakmaps_active_lang() ) { return false; }
    return ! file_exists( WP_LANG_DIR . '/plugins/' . $domain . '-' . determine_locale() . '.mo' );
}

// Override the locale for our text domain when a specific language is chosen.
add_filter( 'plugin_locale', function( $locale, $domain ) {
    if ( 'peakmaps' === $domain ) {
        $forced = peakmaps_plugin_lang();
        if ( 'auto' !== $forced ) { return $forced; }
    }
    return $locale;
}, 10, 2 );

/**
 * Decisive language control: force which .mo file is loaded for our text domain.
 * This filter runs in every load path — including WordPress 6.5+ "just-in-time"
 * translation loading, which determines the locale from the site language and
 * would otherwise load the Bokmål .mo regardless of the plugin_locale filter.
 *   - en_US (English is the source language): return '' so no .mo loads → source strings.
 *   - nb_NO / es_ES: force the bundled Bokmål / Spanish .mo.
 *   - auto: leave WordPress's normal resolution untouched (except for a Spanish site
 *     without a WordPress language pack, which gets the bundled Spanish .mo).
 */
add_filter( 'load_textdomain_mofile', function( $mofile, $domain ) {
    if ( 'peakmaps' === $domain ) {
        $forced = peakmaps_plugin_lang();
        if ( 'en_US' === $forced ) { return ''; }
        if ( 'nb_NO' === $forced ) { return PEAKMAPS_PATH . 'languages/peakmaps-nb_NO.mo'; }
        if ( 'es_ES' === $forced || peakmaps_auto_uses_bundled_es() ) { return PEAKMAPS_PATH . 'languages/peakmaps-es_ES.mo'; }
    }
    return $mofile;
}, 10, 2 );

function peakmaps_load_textdomain() {
    // WordPress loads plugin translations automatically since 4.6 for plugins hosted
    // on wordpress.org (our minimum supported version is 5.8), so load_plugin_textdomain()
    // is not needed for the normal case. The plugin_locale and load_textdomain_mofile filters
    // above do the actual work of forcing the right .mo file (or none, for English) regardless
    // of what triggers the load. We just need to clear a stale translation if English is forced,
    // and to load the bundled file ourselves when a language is forced (or Spanish is followed
    // without a language pack): WordPress would not look for it by itself, e.g. on a site whose
    // own language is English.
    if ( 'en_US' === peakmaps_plugin_lang() ) {
        unload_textdomain( 'peakmaps' );
        return;
    }
    $file = '';
    if ( 'es_ES' === peakmaps_plugin_lang() || peakmaps_auto_uses_bundled_es() ) {
        $file = PEAKMAPS_PATH . 'languages/peakmaps-es_ES.mo';
    } elseif ( 'nb_NO' === peakmaps_plugin_lang() ) {
        $file = PEAKMAPS_PATH . 'languages/peakmaps-nb_NO.mo';
    }
    if ( '' !== $file && is_readable( $file ) ) {
        unload_textdomain( 'peakmaps' );
        load_textdomain( 'peakmaps', $file );
    }
}
add_action( 'init', 'peakmaps_load_textdomain' );

/**
 * Keep the public table AJAX render in the FRONTEND language.
 *
 * The frontend peaks table re-renders its rows + the "Showing … of … peaks"
 * count via admin-ajax.php (action=peakmaps_list_peaks). Inside admin-ajax.php,
 * is_admin() is true, so WordPress's determine_locale() returns the logged-in
 * user's *profile* locale instead of the *site* locale used on the page. With
 * the site in English but a user profile in Norwegian, the initial page render
 * is English while the AJAX-rendered count shows up in Norwegian ("Viser …").
 *
 * Pin the locale to the frontend language for this one action. Because this
 * filter is active throughout the request, the just-in-time / plugins_loaded
 * text-domain load also resolves to the correct language. Scoped to our public
 * action only, so the admin list AJAX (peakmaps_admin_list_peaks) keeps the admin
 * user's locale as expected.
 */
add_filter( 'determine_locale', function( $locale ) {
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only comparison of the request's action name, used only to pick which locale to force for this request; no form data is processed or saved here. The actual AJAX handler (PeakMaps_Peaks_Shortcode::ajax_list()) performs its own check_ajax_referer() before doing anything with the request.
    if ( wp_doing_ajax()
        && isset( $_REQUEST['action'] )
        && 'peakmaps_list_peaks' === sanitize_key( wp_unslash( $_REQUEST['action'] ) ) ) {
        $forced = peakmaps_plugin_lang();
        return ( 'auto' !== $forced ) ? $forced : get_locale();
    }
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    return $locale;
} );

/**
 * Which bundled JavaScript translation to use: 'nb_NO', 'es_ES' or '' (English / none).
 */
function peakmaps_js_lang() {
    $active = peakmaps_active_lang();
    if ( 'nb' === $active ) { return 'nb_NO'; }
    if ( 'es' === $active ) { return 'es_ES'; }
    return '';
}

/**
 * Backward compatible: true when PeakMaps runs in Norwegian (also used by PeakMaps Pro).
 */
function peakmaps_js_locale_is_no() {
    return 'nb' === peakmaps_active_lang();
}

/**
 * Keep the version on PeakMaps' own script and style links. Some speed plugins and hosts
 * («Remove query strings from static resources») strip ?ver= from every link; a browser or
 * CDN then keeps serving the old nu_script.js after an update, and new map features don't
 * show until its cache runs out. Only files with a handle starting with "peakmaps" (this
 * plugin's own, and its add-ons') get it back — as the very last filter, after the stripping.
 *
 * @param string $src    The file's URL.
 * @param string $handle Its script or style handle.
 * @return string
 */
function peakmaps_keep_asset_version( $src, $handle ) {
    if ( ! is_string( $src ) || '' === $src || 0 !== strpos( (string) $handle, 'peakmaps' ) || false !== strpos( $src, 'ver=' ) ) {
        return $src;
    }
    $deps = 'style_loader_src' === current_filter() ? wp_styles() : wp_scripts();
    $ver  = isset( $deps->registered[ $handle ] ) && is_string( $deps->registered[ $handle ]->ver ) && '' !== $deps->registered[ $handle ]->ver
        ? $deps->registered[ $handle ]->ver
        : PEAKMAPS_VERSION;
    return add_query_arg( 'ver', rawurlencode( $ver ), $src );
}
add_filter( 'script_loader_src', 'peakmaps_keep_asset_version', PHP_INT_MAX, 2 );
add_filter( 'style_loader_src', 'peakmaps_keep_asset_version', PHP_INT_MAX, 2 );

/**
 * Inject Norwegian Bokmål / Spanish translations for JavaScript strings (block editors + admin
 * + the map) via wp.i18n.setLocaleData. More robust than md5-named .json files.
 */
function peakmaps_add_js_translations( $handle ) {
    $jslang = peakmaps_js_lang();
    if ( '' === $jslang ) { return; }
    $file = PEAKMAPS_PATH . 'languages/nu-jed-' . $jslang . '.json';
    if ( ! is_readable( $file ) ) {
        // Don't fail silently: an unreadable translation file (wrong file permissions after
        // an upload, for instance) would otherwise just leave the whole frontend in English
        // with nothing to explain why.
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions
            trigger_error( 'PeakMaps: JS translation file is missing or not readable: ' . esc_html( $file ), E_USER_WARNING );
        }
        return;
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a small JSON file bundled inside this plugin's own directory (never a user upload or remote resource); WP_Filesystem would need credentials and is meant for writing to arbitrary paths.
    $json = file_get_contents( $file );
    if ( ! $json || null === json_decode( $json, true ) ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions
            trigger_error( 'PeakMaps: JS translation file could not be read or is not valid JSON: ' . esc_html( $file ), E_USER_WARNING );
        }
        return;
    }
    wp_add_inline_script(
        $handle,
        '( function( d, t ) {'
        . ' var l = t && t.locale_data && ( t.locale_data[ d ] || t.locale_data.messages );'
        . ' if ( l && window.wp && wp.i18n ) { l[""] = l[""] || {}; l[""].domain = d; wp.i18n.setLocaleData( l, d ); }'
        . ' } )( "peakmaps", ' . $json . ' );',
        'before'
    );
}


function peakmaps_utvidelse_include( $file_name ) {
    if ( empty( $file_name ) ) { return; }
    $path = PEAKMAPS_PATH . $file_name;
    if ( file_exists( $path ) ) {
        require_once $path;
    } elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions
        trigger_error( 'PeakMaps: fil ikke funnet: ' . esc_html( $path ), E_USER_WARNING );
    }
}

/**
 * Builds a safe HTML attribute string from a name => value array.
 *
 * Used for the extension points that let an add-on add its own attributes to an
 * element this plugin renders (peakmaps_table_data_attrs, peakmaps_map_container_attrs).
 * Those filters take and return an ARRAY, never a markup string: every name is reduced
 * to a safe [a-z0-9_-] key and every value is run through esc_attr() here, at the point
 * of output. That means a hooked callback cannot inject attributes or markup of its own
 * — even a malicious or buggy one can only ever contribute a properly-escaped attribute
 * value — rather than this plugin trusting each callback to escape correctly itself.
 *
 * @param mixed $attrs Expected: array of attribute name => value. Anything else is ignored.
 * @return string Escaped attribute string, with a leading space, or '' if there's nothing.
 */
function peakmaps_build_attrs( $attrs ) {
    if ( ! is_array( $attrs ) || ! $attrs ) { return ''; }
    $out = '';
    foreach ( $attrs as $name => $value ) {
        // Reduce the attribute name to a conservative whitelist: letters, digits, hyphen,
        // underscore. This makes it impossible to break out of the attribute name position
        // (no spaces, quotes, '>' or '=' can survive), so no new attributes or tags can be
        // smuggled in via the key.
        $name = strtolower( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $name ) );
        if ( $name === '' ) { continue; }
        if ( is_array( $value ) || is_object( $value ) ) { continue; }
        $out .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
    }
    return $out;
}

// Last inn database-klasse tidleg (trengst av andre klasser)
peakmaps_utvidelse_include( 'includes/database/nu_database.php' );
peakmaps_utvidelse_include( 'includes/database/nu_gpx_stats.php' );

// Installer / oppgrader database ved behov
function peakmaps_maybe_install_db() {
    if ( PeakMaps_Database::needs_install() ) {
        PeakMaps_Database::install();
    }
}
add_action( 'plugins_loaded', 'peakmaps_maybe_install_db', 5 );

// Aktiveringskrok: installer databasen ved første aktivering
register_activation_hook( __FILE__, array( 'PeakMaps_Database', 'install' ) );

// REST API for Gutenberg-blokka (kommuner/fylke til dropdown)
add_action( 'rest_api_init', function() {
    register_rest_route( 'peakmaps/v1', '/filter-options', array(
        'methods'             => 'GET',
        'callback'            => array( 'PeakMaps_Database', 'rest_filter_options' ),
        'permission_callback' => function() { return current_user_can( 'edit_posts' ); },
    ) );

    // Returnerer topper som matcher et filter (for loc-dropdown i Gutenberg-blokka)
    register_rest_route( 'peakmaps/v1', '/peaks', array(
        'methods'             => 'GET',
        'callback'            => function( $req ) {
            if ( ! class_exists( 'PeakMaps_Database' ) ) {
                return new WP_REST_Response( array(), 200 );
            }
            // Bruk null-sjekk, ikke !=='' (get_param returnerer null, ikke '' for manglande param)
            $kommune   = $req->get_param( 'kommune' );
            $fylke     = $req->get_param( 'fylke' );
            $min_hoyde = $req->get_param( 'min_hoyde' );
            $max_hoyde = $req->get_param( 'max_hoyde' );
            $besokt    = $req->get_param( 'besokt' );

            $filter = array(
                'kommune'   => $kommune   !== null ? sanitize_text_field( $kommune )   : '',
                'fylke'     => $fylke     !== null ? sanitize_text_field( $fylke )     : '',
                'min_hoyde' => $min_hoyde !== null ? floatval( $min_hoyde )            : '',
                'max_hoyde' => $max_hoyde !== null ? floatval( $max_hoyde )            : '',
                'besokt'    => $besokt    !== null ? sanitize_text_field( $besokt )    : '',
                'sorter'    => 'name',
                'retning'   => 'asc',
                'grense'    => 3000, // tak for sentrerings-nedtrekket i blokk-editoren
                'synlig'    => 'all',
            );
            // Lets an add-on (e.g. PeakMaps Pro, for its own custom fields) read and
            // sanitize its own extra REST params from $req and add them here, without
            // this free plugin knowing their names.
            $filter = apply_filters( 'peakmaps_rest_peaks_filter', $filter, $req );
            $peaks = PeakMaps_Database::query( $filter );
            return rest_ensure_response( array_map( function( $p ) {
                return array(
                    'slug'        => $p['slug'],
                    'name'        => $p['name'],
                    'hoyde_tekst' => $p['hoyde_tekst'],
                );
            }, $peaks ) );
        },
        'permission_callback' => function() { return current_user_can( 'edit_posts' ); },
    ) );

    // Server-side GPX proxy: lets GPX live on any domain (avoids browser CORS) and lets
    // mobile browsers download same-origin. This is a read-only GET endpoint serving public
    // map data (a track already shown on the public map) — no user or site data is written,
    // read, or exposed beyond what the endpoint returns by design, so __return_true is the
    // correct permission_callback here (see the "valid use cases for public endpoints" note
    // in the WordPress.org plugin review guidelines). Abuse is bounded by an SSRF guard: the
    // requested `url` is only ever proxied if it exactly matches a gpx_url already stored on
    // a peak in our own database (see peakmaps_rest_gpx_proxy() below) — arbitrary URLs are
    // rejected with a 403, so this cannot be used to fetch attacker-chosen internal resources.
    register_rest_route( 'peakmaps/v1', '/gpx', array(
        'methods'             => 'GET',
        'callback'            => 'peakmaps_rest_gpx_proxy',
        'permission_callback' => '__return_true',
    ) );
} );

/**
 * Proxy a remote GPX file through this site so the browser fetches it same-origin.
 * Only URLs registered as a peak's gpx_url are allowed.
 */
function peakmaps_rest_gpx_proxy( $req ) {
    $url = esc_url_raw( (string) $req->get_param( 'url' ) );
    if ( ! $url || ! preg_match( '#^https?://#i', $url ) ) {
        return new WP_REST_Response( array( 'error' => 'invalid url' ), 400 );
    }
    if ( ! class_exists( 'PeakMaps_Database' ) ) {
        return new WP_REST_Response( array( 'error' => 'unavailable' ), 500 );
    }
    global $wpdb;
    // Tillat også den høyoppløselige «F»-varianten (sporF.gpx) av en lagret gpx_url.
    $stripped = preg_replace( '/F(\.gpx)(\?.*)?$/i', '$1$2', $url );
    // Deliberately not cached, since this is a security check (SSRF guard) that must always
    // reflect the current, live set of allowed GPX URLs. The table name is bound through the
    // %i identifier placeholder.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API; a security check that must reflect the live allow-list, so not cached.
    $allowed  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE gpx_url = %s OR gpx_url = %s', PeakMaps_Database::table(), $url, $stripped ) );
    if ( ! $allowed ) {
        return new WP_REST_Response( array( 'error' => 'not allowed' ), 403 );
    }
    $cache_key = 'peakmaps_gpx_' . md5( $url );
    $body      = get_transient( $cache_key );
    if ( false === $body ) {
        // wp_safe_remote_get(): refuses addresses on the server's own network (localhost,
        // private ranges), so the proxy can never be pointed at an internal service. Capped at
        // the same size as the track statistics read (PeakMaps_Gpx_Stats::MAX_BYTES).
        $resp = wp_safe_remote_get( $url, array( 'timeout' => 15, 'redirection' => 3, 'limit_response_size' => PeakMaps_Gpx_Stats::MAX_BYTES ) );
        if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
            return new WP_REST_Response( array( 'error' => 'fetch failed' ), 502 );
        }
        $body = wp_remote_retrieve_body( $resp );
        // VALIDATE before this ever leaves the server. A GPX file is XML, not HTML, so it
        // cannot be escaped without corrupting it — validation is what applies here instead.
        // Parse it and require a <gpx> root element, so only something that genuinely is a
        // GPX track can be served through this proxy: a fetched file that turned out to be
        // HTML, script, or any other non-GPX payload is rejected outright rather than
        // passed through to the browser. Entity loading is disabled first, so a hostile
        // file cannot use an XXE/entity-expansion payload against the parse itself.
        if ( ! peakmaps_is_valid_gpx( $body ) ) {
            return new WP_REST_Response( array( 'error' => 'not a gpx file' ), 502 );
        }
        set_transient( $cache_key, $body, HOUR_IN_SECONDS );
    }
    if ( ! headers_sent() ) {
        header( 'Content-Type: application/gpx+xml; charset=utf-8' );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Robots-Tag: noindex' );
        if ( $req->get_param( 'dl' ) ) {
            // Tving nedlasting. Nødvendig på mobil: <a download> blir ignorert for
            // kryss-origin-filer, så same-origin-proxyen + denne headeren lar alle
            // nettlesere (også iOS Safari) laste ned i stedet for å vise rå XML.
            $base  = (string) basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
            $fname = preg_replace( '/[^A-Za-z0-9._-]+/', '_', $base );
            $fname = ltrim( (string) $fname, '._' );
            if ( $fname === '' ) {
                $fname = 'track.gpx';
            } elseif ( ! preg_match( '/\.gpx$/i', $fname ) ) {
                $fname .= '.gpx';
            }
            header( 'Content-Disposition: attachment; filename="' . $fname . '"' );
        }
    }
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- this is an XML file body, not HTML: escaping it would corrupt the file, so it is VALIDATED instead (peakmaps_is_valid_gpx() above rejects anything that isn't well-formed XML with a <gpx> root, so an HTML/script payload can never reach this line). Defence in depth: the source URL is checked against a stored, admin-set gpx_url earlier in this function, and the response is served as application/gpx+xml with X-Content-Type-Options: nosniff, so a browser will not interpret it as HTML.
    echo $body; // Validated GPX/XML passthrough.
    exit;
}

/**
 * Validates that a fetched file really is a GPX track: well-formed XML with a <gpx>
 * root element. Used by the GPX proxy above before any bytes are sent to the browser.
 *
 * Parsed with LIBXML_NONET (no network access during the parse) and *without*
 * LIBXML_NOENT, so entities are never substituted — that closes both XXE and
 * entity-expansion ("billion laughs") attacks by a hostile file against this check
 * itself. External entity loading is off by default in libxml 2.9+/PHP 8 anyway; the
 * deprecated libxml_disable_entity_loader() is therefore not needed and not used.
 *
 * @param string $body Raw file contents.
 * @return bool True only if this parses as XML whose root element is <gpx>.
 */
function peakmaps_is_valid_gpx( $body ) {
    $body = (string) $body;
    if ( trim( $body ) === '' || ! function_exists( 'simplexml_load_string' ) ) {
        return false;
    }
    $prev_errors = libxml_use_internal_errors( true );

    $xml = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET );

    libxml_clear_errors();
    libxml_use_internal_errors( $prev_errors );

    if ( false === $xml ) {
        return false;
    }
    // Root element must be <gpx> (namespace-independent, so both GPX 1.0 and 1.1 pass).
    return strtolower( $xml->getName() ) === 'gpx';
}

/**
 * Increment the download counter on the peak(s) that own a GPX file.
 * Accepts the stored gpx_url (or its high-res «F» variant). Backend-only stat.
 */
// Last inn alle delar
peakmaps_utvidelse_include( 'enqueues.php' );
peakmaps_utvidelse_include( 'includes/shortcodes/nu_item_shortcode.php' );
peakmaps_utvidelse_include( 'includes/shortcodes/nu_peaks_shortcode.php' );
peakmaps_utvidelse_include( 'includes/blocks/nu_topper_block.php' );
peakmaps_utvidelse_include( 'includes/blocks/nu_kart_block.php' );

// Lisenssystemet er fjernet — PeakMaps er nå fullt funksjonelt og gratis i sin helhet.

if ( is_admin() ) {
    peakmaps_utvidelse_include( 'includes/admin/nu_peaks_admin.php' );
}
