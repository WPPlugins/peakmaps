<?php
/**
 * PeakMaps — kart-shortcode.
 *
 *   [peakmaps_map loc="Freiåsen" view="Freiåsen,Varden" graph="yes"]
 *
 * - loc:     Sentertopp. Kartet zoomer hit og GPX-sporet til DENNE toppen blir lastet.
 * - view:    Kommaseparert liste over topper som vises som MARKØRER.
 *             Bare GPX-sporet til loc blir lastet, men alle view-markører vises.
 *             Hvis tom: vis alle topper fra filteret (eller bare loc).
 * - graph:   "yes"/"no" — høydeprofil for GPX-sporet til loc.
 * - zoom:    Valgfri zoom-overstyring.
 * - markers: "no" skjuler toppmarkørene, men GPX-sporet vises fortsatt. Nyttig når du
 *             bare vil vise selve ruta på kartet uten en nål på toppen.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class PeakMaps_Item_Shortcode {

    private static $assets_loaded = false;

    public function __construct() {
        add_shortcode( 'peakmaps_map', array( $this, 'display_nu_item_shortcode' ) );
    }

    /**
     * Trim toppene til bare de feltene kart-JS-en faktisk leser (markør, popup, GPX, loc/view-match),
     * slik at data-peaks-JSON-en i HTML-en ikke bærer på interne DB-felt som id, hoyde_m, kommune,
     * fylke, besokt, synlig, ex1–ex5, import_hash, opprettet (og downloads).
     */
    public static function slim_peaks( $peaks ) {
        $keep = array( 'name', 'position', 'gpx_url', 'link_url', 'hoyde_tekst', 'hoyde_m', 'slug', 'vis_markor' );
        return array_values( array_map( function( $p ) use ( $keep ) {
            if ( ! is_array( $p ) ) { return $p; }
            $out = array();
            foreach ( $keep as $k ) {
                if ( isset( $p[ $k ] ) ) { $out[ $k ] = $p[ $k ]; }
            }
            return $out;
        }, $peaks ) );
    }

    /**
     * «Powered by»-kreditering — delt mellom kart og topptabell. Av som standard;
     * vises kun hvis nettstedadministratoren aktivt har krysset av for det under
     * Innstillinger → Branding. Ingen unntak — heller ikke uten gyldig lisens.
     */
    public static function render_branding_credit() {
        $branding_opt = get_option( 'peakmaps_kart_defaults', array() );
        $branding_on  = isset( $branding_opt['show_branding'] ) && 'yes' === $branding_opt['show_branding'];
        if ( ! $branding_on ) { return ''; }
        return '<p class="nu-branding">' . sprintf(
            /* translators: %s: linked plugin name */
            esc_html__( 'Powered by %s.', 'peakmaps' ),
            '<a href="https://consigno.no" target="_blank" rel="noopener noreferrer">' . esc_html__( 'PeakMaps WordPress plugin', 'peakmaps' ) . '</a>'
        ) . '</p>';
    }

    public static function enqueue_assets() {
        if ( self::$assets_loaded ) { return; }
        // Ikke enqueue under REST-forespørsler (f.eks. content.rendered ved lagring/autolagring).
        // Skriptene er uansett ikke med i REST-svaret, og enqueue der kan bidra til varsler som
        // ødelegger JSON-svaret. På den ekte frontend-visningen (ikke REST) kjører dette normalt.
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { return; }
        self::$assets_loaded = true;

        // Register now if this runs before 'wp_enqueue_scripts' (block themes), so the
        // inline script below isn't dropped. See peakmaps_register_frontend_assets().
        peakmaps_register_frontend_assets();
        wp_enqueue_script( 'peakmaps-leaflet' );
        wp_enqueue_script( 'peakmaps-markercluster' );
        wp_enqueue_script( 'peakmaps-latlng-utm' );
        wp_enqueue_script( 'peakmaps-fullscreen' );
        wp_enqueue_script( 'peakmaps-main' );

        wp_add_inline_script(
            'peakmaps-main',
            'var nu_ajaxurl = '   . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';' .
            'var nu_cache_ver = ' . wp_json_encode( PEAKMAPS_VERSION ) . ';' .
            'var nu_lazy = '      . wp_json_encode( apply_filters( 'peakmaps_lazy_scripts', array(
                'gpx'       => PEAKMAPS_URL . 'assets/js/gpx-parser.js',
            ) ) ) . ';',
            'before'
        );

        wp_enqueue_style( 'peakmaps-leaflet' );
        wp_enqueue_style( 'peakmaps-markercluster' );
        wp_enqueue_style( 'peakmaps-markercluster-default' );
        wp_enqueue_style( 'peakmaps-main' );
        wp_enqueue_style( 'peakmaps-topper' ); // «Powered by»-krediteringens stil (delt med topptabellen)
    }

    public function display_nu_item_shortcode( $atts ) {

        $atts = (array) $atts;

        $atts = shortcode_atts( array(
            'loc'     => '',
            'view'    => '',
            'graph'   => '',
            'zoom'    => '',
            'line'    => '',
            'markers' => '', // "no" = show the GPX track(s) but no peak markers
            'fit'     => '', // "no" = never zoom to the track; "yes" = also on maps with several tracks
        ), $atts, 'peakmaps' );

        $loc     = sanitize_text_field( $atts['loc'] );
        $view    = sanitize_text_field( $atts['view'] );

        // ── Standardinnstillinger fra Innstillinger-sida ────────────────────
        // Bruk get_option() direkte — PeakMaps_Peaks_Admin er ikke lastet på frontend
        $filter           = array( 'grense' => 100000, 'synlig' => ( PeakMaps_Database::setting( 'show_hidden_map', 'yes' ) === 'yes' ) ? 'all' : 1 );
        $hardcoded_defaults = array(
            'width'        => '100%',
            'height'       => '500px',
            'zoom'         => '7',
            'line_color'   => '#d93025',
            'line_width'   => '3',
            'cluster_mode' => 'yes',
            'cluster_radius' => '0',
            'show_ruter'   => 'yes',
            'show_punkter' => 'yes',
            'graph'        => 'no',
            'fullscreen'   => 'yes',
            'hires_gpx'    => 'no',
            'show_start_end' => 'yes',
            'graph_time'   => 'no',
            'graph_slope'  => 'no',
            'graph_peaks'  => 'yes',
            'line_slope'   => 'no',
            'stat_min'     => 'yes',
            'stat_max'     => 'yes',
            'stat_up'      => 'yes',
            'stat_down'    => 'yes',
            'stat_len'     => 'yes',
            'scale_unit'   => 'metric',
            'graph_color'  => '#d93025',
        );
        $saved    = get_option( 'peakmaps_kart_defaults', array() );
        $settings = wp_parse_args( is_array( $saved ) ? $saved : array(), $hardcoded_defaults );
        // Internasjonale bakgrunnskart — Kartverkets kartlag er en Pro-funksjon.
        $settings['base_layers']   = array( 'opentopo', 'osm' );
        $settings['default_layer'] = 'opentopo';

        // ── Shortcode-parameter overstyrer lagra innstilling ─────────────────
        if ( $atts['graph'] === 'yes' ) { $settings['graph'] = 'yes'; }
        if ( $atts['graph'] === 'no'  ) { $settings['graph'] = 'no';  }
        if ( $atts['zoom']  !== ''    ) { $settings['zoom']  = absint( $atts['zoom'] ); }
        // markers="no" hides the peak markers while still drawing the GPX track(s). The map
        // JS reads show_punkter to decide whether to add the marker layer at all, so this is
        // the same switch as the global "show markers" setting, scoped to this one map.
        if ( $atts['markers'] === 'no'  ) { $settings['show_punkter'] = 'no';  }
        if ( $atts['markers'] === 'yes' ) { $settings['show_punkter'] = 'yes'; }
        // By default a peak's map zooms to show its whole track once the GPX file has
        // loaded. fit="no" keeps the map at the configured zoom, centred on the peak.
        if ( $atts['fit'] === 'no' )  { $settings['fit_track'] = 'no'; }
        if ( $atts['fit'] === 'yes' ) { $settings['fit_track'] = 'yes'; }
        if ( $atts['line']  !== ''   ) { $settings['line_width'] = min(12, max(1, absint($atts['line']) ?: 3)); }

        // Utvidelsespunkt for PeakMaps Pro: legg til/overstyr kartlag, markørstil, m.m.
        $filter   = apply_filters( 'peakmaps_map_query_filter', $filter, $atts, 'shortcode' );
        $settings = apply_filters( 'peakmaps_map_settings', $settings, $atts, 'shortcode' );

        if ( ! class_exists( 'PeakMaps_Database' ) ) { return ''; }

        global $wpdb;
        $t = PeakMaps_Database::table();

        // ── Hjelper: finn topp fra DB etter slug eller navn ──────────────────
        $lookup = function( $query, $exclude = array() ) use ( $wpdb, $t ) {
            $query = trim( $query );
            if ( $query === '' ) { return null; }
            // Exact slug match wins over a name match. The query template is a literal — the
            // table name is bound through the %i placeholder and every value through %s — so
            // nothing is interpolated into the SQL. Already-used peaks are filtered out in PHP
            // below (an exact slug is unique and name-matches are few, so the candidate set is
            // tiny); this keeps the SQL free of a variable-length NOT IN (...) list.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API; result depends on the requested slug/name per render.
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT * FROM %i WHERE (LOWER(slug) = LOWER(%s) OR LOWER(name) = LOWER(%s))'
                    . ' ORDER BY (LOWER(slug) = LOWER(%s)) DESC, id ASC LIMIT 50',
                    $t, $query, $query, $query
                ),
                ARRAY_A
            );
            if ( ! $rows ) { return null; }
            $exclude = array_map( 'intval', (array) $exclude );
            foreach ( $rows as $row ) {
                if ( ! in_array( (int) $row['id'], $exclude, true ) ) {
                    return $row;
                }
            }
            return null;
        };

        // ── Finn loc-toppen (senter + GPX) ───────────────────────────────────
        $loc_peak = $loc ? $lookup( $loc ) : null;
        $center   = $loc_peak ? $loc_peak['position'] : '';
        $loc_slug = $loc_peak ? $loc_peak['slug']     : '';

        // ── Bestem hva markører som vises ────────────────────────────────────
        $peaks = array();

        if ( $view !== '' ) {
            // view-parameter: bare disse toppene som markører
            $view_names = array_filter( array_map( 'trim', explode( ',', $view ) ) );
            $used_ids   = array();
            foreach ( $view_names as $vname ) {
                $p = $lookup( $vname, $used_ids );
                if ( $p ) {
                    $peaks[]    = $p;
                    $used_ids[] = $p['id'];
                }
            }
            // Sørg for at loc-toppen alltid er med (trenger den for GPX)
            if ( $loc_peak ) {
                $already = false;
                foreach ( $peaks as $p ) {
                    if ( $p['id'] === $loc_peak['id'] ) { $already = true; break; }
                }
                if ( ! $already ) {
                    array_unshift( $peaks, $loc_peak );
                }
            }
        } else {
            // Ingen view-parameter: bruk filter (eller vis bare loc)
            $peaks = PeakMaps_Database::query( $filter );
            // Legg til loc-topp hvis den ikke er i resultatet
            if ( $loc_peak ) {
                $already = false;
                foreach ( $peaks as $p ) {
                    if ( $p['id'] === $loc_peak['id'] ) { $already = true; break; }
                }
                if ( ! $already ) { array_unshift( $peaks, $loc_peak ); }
            }
        }

        // Fallback-senter viss loc ikke ble funne
        if ( ! $center ) {
            foreach ( $peaks as $p ) {
                if ( ! empty( $p['position'] ) ) { $center = $p['position']; break; }
            }
        }

        self::enqueue_assets();

        static $map_count = 0;
        $map_count++;
        $map_id = 'nu-map-sc-' . $map_count;

        ob_start();
        ?>
        <div class="nu-map-container"
             id="<?php echo esc_attr( $map_id ); ?>"
             data-settings="<?php echo esc_attr( wp_json_encode( $settings ) ); ?>"
             data-zoom="<?php echo absint( $settings['zoom'] ?: 7 ); ?>"
             data-peaks="<?php echo esc_attr( wp_json_encode( self::slim_peaks( $peaks ) ) ); ?>"
             data-loc="<?php echo esc_attr( $loc_slug ?: $loc ); ?>"
             <?php if ( '' !== $view ) : // the peaks were chosen for this map: a hike, not an overview (see nu_script.js) ?>data-view="1"<?php endif; ?>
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
        <?php echo wp_kses_post( self::render_branding_credit() ); ?>
        <?php
        return ob_get_clean();
    }
}

new PeakMaps_Item_Shortcode();
