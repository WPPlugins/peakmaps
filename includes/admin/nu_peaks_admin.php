<?php
/**
 * PeakMaps — admin-side for topp-database.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class PeakMaps_Peaks_Admin {

    public function __construct() {
        add_action( 'admin_menu',                     array( $this, 'add_menu' ) );
        add_filter( 'screen_settings',                array( $this, 'render_column_screen_options' ), 10, 2 );
        add_action( 'admin_enqueue_scripts',          array( $this, 'enqueue' ) );
        add_action( 'admin_init',                     array( $this, 'register_settings' ) );
        // Tøm sidecachen når de globale kart-innstillingene endrer seg,
        // slik at allerede cachede sider får de nye verdiene (zoom, høyde, osv.).
        add_action( 'update_option_peakmaps_kart_defaults', array( $this, 'purge_caches' ) );
        add_action( 'add_option_peakmaps_kart_defaults',    array( $this, 'purge_caches' ) );
        add_action( 'update_option_peakmaps_ex_labels',     array( $this, 'purge_caches' ) );
        add_action( 'wp_ajax_peakmaps_admin_list_peaks',    array( $this, 'ajax_admin_list' ) );
        add_action( 'wp_ajax_peakmaps_toggle_synlig',       array( $this, 'ajax_toggle_synlig' ) );
        add_action( 'wp_ajax_peakmaps_get_peak',            array( $this, 'ajax_get_peak' ) );
        add_action( 'wp_ajax_peakmaps_save_peak',           array( $this, 'ajax_save_peak' ) );
        add_action( 'wp_ajax_peakmaps_delete_peak',         array( $this, 'ajax_delete_peak' ) );
        add_action( 'wp_ajax_peakmaps_bulk_action',          array( $this, 'ajax_bulk_action' ) );
        add_action( 'wp_ajax_peakmaps_gpx_stats_batch',      array( $this, 'ajax_gpx_stats_batch' ) );
    }

    /** Valgfrie kolonner (nøkkel => etikett) som kan vises/skjules i tabellen. */
    private function all_columns() {
        return apply_filters( 'peakmaps_admin_columns', array(
            'hoyde'=>__('Height','peakmaps'),'lengde'=>__('Length','peakmaps'),'stigning'=>__('Ascent','peakmaps'),
            'fylke'=>__('County','peakmaps'),'kommune'=>__('Municipality','peakmaps'),
            'besokt'=>__('Visited','peakmaps'),'slug'=>'ID','position'=>__('Position','peakmaps'),'gpx_url'=>'GPX',
        ) );
    }

    /**
     * Legg kolonnevalget i det native «Visningsalternativer» (Screen Options)-panelet oppe
     * til høyre, slik WordPress gjør for standard lister — i stedet for en egen knapp på siden.
     * JS-en (nuApplyCols) leser fremdeles de samme .nu-col-check-boksene.
     */
    public function render_column_screen_options( $settings, $screen ) {
        if ( ! isset( $screen->id ) || $screen->id !== 'toplevel_page_peakmaps-db' ) {
            return $settings;
        }
        ob_start();
        ?>
        <fieldset class="metabox-prefs nu-col-prefs">
            <legend><?php esc_html_e( 'Columns', 'peakmaps' ); ?></legend>
            <?php foreach ( $this->all_columns() as $ckey => $clabel ) : ?>
            <label>
                <input type="checkbox" class="nu-col-check" data-col="<?php echo esc_attr( $ckey ); ?>" checked>
                <?php echo esc_html( $clabel ); ?>
            </label>
            <?php endforeach; ?>
        </fieldset>
        <?php
        return $settings . ob_get_clean();
    }

    public function add_menu() {
        add_menu_page(
            'PeakMaps', 'PeakMaps', 'manage_options', 'peakmaps-db',
            array( $this, 'render_page' ), 'dashicons-location-alt', 30
        );
        add_submenu_page( 'peakmaps-db', __('Peak database', 'peakmaps'), __('Peak database', 'peakmaps'),
            'manage_options', 'peakmaps-db', array( $this, 'render_page' ) );
        add_submenu_page( 'peakmaps-db', __('Settings', 'peakmaps'), __('Settings', 'peakmaps'),
            'manage_options', 'nu-kart-settings', array( $this, 'render_settings_page' ) );
        add_submenu_page( 'peakmaps-db', __('Shortcode help', 'peakmaps'), __('Shortcode help', 'peakmaps'),
            'manage_options', 'nu-shortcode-help', array( $this, 'render_help_page' ) );
    }

    public function enqueue( $hook ) {
        $pages = array( 'peakmaps-db', 'nu-kart-settings', 'nu-shortcode-help' );
        $load  = false;
        foreach ( $pages as $p ) {
            if ( strpos( $hook, $p ) !== false ) { $load = true; break; }
        }
        if ( ! $load ) { return; }
        wp_enqueue_media();
        wp_enqueue_script( 'jquery' );
        if ( false !== strpos( $hook, 'nu-kart-settings' ) ) { self::enqueue_settings_tabs(); }
        wp_register_style( 'peakmaps-admin-inline', false, array(), PEAKMAPS_VERSION );
        wp_enqueue_style( 'peakmaps-admin-inline' );
        // Must be attached here (during admin_enqueue_scripts), not later inside a render_*
        // callback — by the time the page body renders, WordPress has already printed
        // the <head> section, so any inline CSS added after that point never reaches the page.
        wp_add_inline_style( 'peakmaps-admin-inline', '
        .nu-admin-pag { margin-top:12px; display:flex; flex-wrap:wrap; gap:3px; align-items:center; }
        .nu-pag-perpage { margin-left:auto; }
        .nu-pag-btn {
            display:inline-flex; align-items:center; justify-content:center;
            min-width:34px; height:32px; padding:0 8px;
            border:1px solid #c3c4c7 !important; border-radius:4px;
            font-size:13px; font-weight:500; cursor:pointer;
            background:#fff; color:#1d2327 !important;
            text-decoration:none !important; box-sizing:border-box;
        }
        .nu-pag-btn:hover { background:#f6f7f7; border-color:#8c8f94 !important; }
        .nu-pag-btn.nu-pag-current { background:#2d6a4f; border-color:#2d6a4f !important; color:#fff !important; cursor:default; }
        .nu-pag-btn.nu-pag-dis { color:#a7aaad !important; border-color:#dcdcde !important; cursor:default; pointer-events:none; background:#f6f7f7; }
        .nu-pag-btn.nu-pag-arrow { font-size:18px; font-weight:300; padding-bottom:1px; }
        .nu-pag-ellipsis { padding:0 4px; color:#a7aaad; line-height:32px; }
        .nu-pag-info { margin-left:8px; font-size:12px; color:#646970; }
        /* Per-kolonne filter */
        .nu-colfilter { cursor:pointer; color:#a7aaad; padding:0 2px; user-select:none;
            vertical-align:middle; display:inline-block; line-height:1; text-decoration:none; }
        .nu-colfilter:hover { color:#2d6a4f; }
        .nu-colfilter-active { color:#2d6a4f; }
        .nu-sort { cursor:pointer; user-select:none; }
        #nu-peaks-table thead th:hover .nu-sort { color:#2271b1; }
        .nu-sort:hover { color:#2271b1; }
        .nu-sort-active { font-weight:600; color:#2d6a4f; }
        .nu-sort-arrow { font-size:10px; color:#2d6a4f; }
        .nu-colfilter.dashicons { font-size:14px; width:14px; height:14px; }
        #nu-peaks-table th { white-space:nowrap; }
        /* Short codes (the ID/slug, the position) stay on one line. WordPress lets <code> break
           between any two letters on small screens, so on a phone the ID column shrank to the
           width of one letter and every row grew tall with the slug stacked letter by letter. */
        #nu-peaks-table td[data-col="slug"], #nu-peaks-table td code { white-space:nowrap; word-break:normal; overflow-wrap:normal; }
        .nu-filter-pop {
            position:absolute; z-index:9999; background:#fff; border:1px solid #c3c4c7;
            border-radius:6px; box-shadow:0 4px 16px rgba(0,0,0,.15); padding:12px; min-width:200px;
        }
        .nu-filter-pop label { display:block; font-size:11px; color:#646970; margin-bottom:3px; font-weight:600; }
        .nu-filter-pop input, .nu-filter-pop select { width:100%; box-sizing:border-box; height:30px; margin-bottom:8px; }
        .nu-filter-pop .nu-pop-row { display:flex; gap:6px; }
        .nu-filter-pop .nu-pop-btns { display:flex; gap:6px; justify-content:space-between; margin-top:4px; }
        #nu-help { max-width:900px; }
        #nu-help h2 { margin-top:28px; padding-bottom:6px; border-bottom:2px solid #2d6a4f; color:#1b4332; }
        #nu-help h3 { color:#2d6a4f; margin-top:20px; }
        #nu-help .nu-sc { background:#1b4332; color:#a3d9b1; padding:10px 16px; border-radius:6px;
                          font-family:monospace; font-size:13px; display:block; margin:6px 0 14px; white-space:pre-wrap; }
        #nu-help table.nr { width:100%; border-collapse:collapse; margin:6px 0 18px; font-size:13px; }
        #nu-help table.nr th { background:#f0f7f3; padding:7px 10px; text-align:left; border-bottom:2px solid #2d6a4f; }
        #nu-help table.nr td { padding:6px 10px; border-bottom:1px solid #eee; vertical-align:top; }
        #nu-help table.nr td code { background:#f6f7f7; padding:1px 5px; border-radius:3px; font-size:12px; }
        #nu-help .note { background:#fff8e1; border-left:4px solid #ffc107; padding:10px 14px; font-size:13px; margin:10px 0; }
        #nu-peaks-table .nu-edit-peak { font-weight:600; text-decoration:none; }
        #nu-peaks-table .nu-edit-peak:hover, #nu-peaks-table .nu-edit-peak:focus { text-decoration:underline; }
        #nu-peaks-table .nu-open-post { color:#8c8f94; text-decoration:none; }
        #nu-peaks-table .nu-open-post:hover, #nu-peaks-table .nu-open-post:focus { color:#2271b1; }
        #nu-peaks-table .nu-open-post .dashicons { font-size:15px; width:15px; height:15px; vertical-align:text-bottom; }
        #nu-peaks-table .nu-gpx-warn { color:#d63638; font-size:16px; width:16px; height:16px; vertical-align:text-bottom; cursor:help; }
        #nu-gpx-progress { font-size:12px; color:#646970; margin:0 0 8px; }
        /* Many columns (add-on columns too) scroll sideways instead of running off the page. */
        #nu-list-wrap { overflow-x:auto; }
        #nu-gpx-notice { margin:0 0 12px; }
        #nu-f-gpx-warn { margin:4px 0 0; color:#b32d2e; font-size:12px; }
        ' );
        wp_enqueue_script( 'peakmaps-combobox', PEAKMAPS_URL . 'assets/js/nu-combobox.js',
            array( 'wp-i18n' ), PEAKMAPS_VERSION, true );
        wp_enqueue_script( 'peakmaps-admin', PEAKMAPS_URL . 'assets/js/nu-admin.js',
            array( 'jquery', 'wp-i18n', 'peakmaps-combobox' ), PEAKMAPS_VERSION, true );
        wp_set_script_translations( 'peakmaps-admin', 'peakmaps', PEAKMAPS_PATH . 'languages' );
        if ( function_exists('peakmaps_add_js_translations') ) peakmaps_add_js_translations( 'peakmaps-admin' );
        wp_localize_script( 'peakmaps-admin', 'peakmaps_admin', array(
            'nonce'    => wp_create_nonce( 'peakmaps_admin' ),
            'ajaxurl'  => admin_url( 'admin-ajax.php' ),
        ) );
    }

    // ── Hovudsida: toppeliste ───────────────────────────────────────────────

    public function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        // GPX files replaced under the same name since last time: their peaks are marked out
        // of date, so the background recalculation below picks them up.
        if ( class_exists( 'PeakMaps_Gpx_Stats' ) ) { PeakMaps_Gpx_Stats::check_files(); }
        $total    = PeakMaps_Database::count( array( 'synlig' => 'all' ) );
        $kommuner = PeakMaps_Database::get_kommuner();
        $fylker   = PeakMaps_Database::get_fylker();
        $all_cols = $this->all_columns();
        ?>
        <div class="wrap">
        <h1>🗺 <?php esc_html_e('PeakMaps — Peaks','peakmaps'); ?></h1>
        <p>
            <strong><?php echo esc_html( $total ); ?></strong> <?php esc_html_e('peaks in the database.','peakmaps'); ?>
        </p>

        <!-- Kolonnevalet ligg no i det native «Visningsalternativer»-panelet (Screen Options) oppe til høgre. -->

        <!-- Kompakt verktøylinje — filter ligger nå som ikon i hver kolonne-header -->
        <?php
            // Bygg kommune/fylke-val (med tom-sentinel) for JS-popover
            $kom_opts = array();
            foreach ( (array) $kommuner as $k ) {
                $is_empty = ( $k === null || trim($k) === '' || $k === '0' );
                $kom_opts[] = array( 'value' => $is_empty ? '__empty__' : $k,
                                     'label' => $is_empty ? __('— No municipality —','peakmaps') : $k );
            }
            $fyl_opts = array();
            foreach ( (array) $fylker as $f ) {
                $is_empty = ( $f === null || trim($f) === '' || $f === '0' );
                $fyl_opts[] = array( 'value' => $is_empty ? '__empty__' : $f,
                                     'label' => $is_empty ? __('— No county —','peakmaps') : $f );
            }
        wp_add_inline_script( 'peakmaps-admin',
            'window.nuKomOpts = ' . wp_json_encode( $kom_opts ) . ';' .
            'window.nuFylOpts = ' . wp_json_encode( $fyl_opts ) . ';'
        );
        ?>
        <div style="margin-bottom:10px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <span style="position:relative;display:inline-flex;align-items:center">
                <span class="dashicons dashicons-search" style="position:absolute;left:8px;color:#a7aaad;font-size:18px"></span>
                <input type="search" id="nu-quick-search" placeholder="<?php echo esc_attr__('Search peak (name, municipality, county, ID)…','peakmaps'); ?>"
                    style="width:320px;height:32px;padding:0 10px 0 32px;border:1px solid #c3c4c7;border-radius:6px;font-size:13px">
            </span>
            <span style="font-size:12px;color:#888"><?php esc_html_e('or click','peakmaps'); ?> <span class="dashicons dashicons-filter" style="font-size:14px;width:14px;height:14px;vertical-align:text-bottom"></span> <?php esc_html_e('in a column','peakmaps'); ?></span>
            <button type="button" class="button" id="nu-active-filters" style="display:none">✕ <?php esc_html_e('Clear all filters','peakmaps'); ?> (<span id="nu-active-count">0</span>)</button>
            <button type="button" class="button button-primary" id="nu-new-peak" style="margin-left:auto">+ <?php esc_html_e('New peak','peakmaps'); ?></button>
        </div>

        <div id="nu-gpx-notice" class="notice notice-warning" style="display:none"><p></p></div>
        <p id="nu-gpx-progress" style="display:none"></p>
        <div id="nu-list-wrap" style="min-height:60px"><p style="color:#888"><?php esc_html_e('Loading…','peakmaps'); ?></p></div>

        </div><!-- .wrap -->

        <!-- Modal -->
        <div id="nu-peak-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:99999;align-items:center;justify-content:center">
        <div style="background:#fff;border-radius:6px;width:min(600px,95vw);max-height:90vh;overflow-y:auto;box-shadow:0 8px 32px rgba(0,0,0,.3)">
            <div style="padding:16px 20px;border-bottom:1px solid #ddd;display:flex;align-items:center;justify-content:space-between">
                <strong id="nu-modal-title" style="font-size:16px"><?php esc_html_e('Add new peak','peakmaps'); ?></strong>
                <button type="button" class="nu-modal-close" aria-label="<?php echo esc_attr__('Cancel','peakmaps'); ?>" style="background:none;border:none;font-size:20px;cursor:pointer;color:#666">✕</button>
            </div>
            <form id="nu-peak-form" style="padding:20px">
                <input type="hidden" id="nu-peak-id" value="0">
                <table class="form-table" style="margin:0">
                <tr><th style="width:130px"><label for="nu-f-name"><?php esc_html_e('Name','peakmaps'); ?> *</label></th>
                    <td><input type="text" id="nu-f-name" class="regular-text" required></td></tr>
                <tr><th><label for="nu-f-slug"><?php esc_html_e('Slug (ID)','peakmaps'); ?> *</label></th>
                    <td><input type="text" id="nu-f-slug" class="regular-text" required pattern="[a-z0-9æøå\-]+" placeholder="<?php echo esc_attr__('e.g. gaustatoppen','peakmaps'); ?>">
                        <p class="description"><?php echo wp_kses_post( __('Unique. Used as the <code>loc</code> parameter.','peakmaps') ); ?></p></td></tr>
                <tr><th><label for="nu-f-hoyde"><?php esc_html_e('Height','peakmaps'); ?></label></th>
                    <td><input type="text" id="nu-f-hoyde" placeholder="<?php echo esc_attr__('e.g. 1022 m','peakmaps'); ?>" style="width:180px"></td></tr>
                <tr><th><label for="nu-f-kommune"><?php esc_html_e('Municipality','peakmaps'); ?></label></th>
                    <td><input type="text" id="nu-f-kommune" class="regular-text"></td></tr>
                <tr><th><label for="nu-f-fylke"><?php esc_html_e('County','peakmaps'); ?></label></th>
                    <td><input type="text" id="nu-f-fylke" class="regular-text"></td></tr>
                <tr><th><label for="nu-f-pos"><?php esc_html_e('Position','peakmaps'); ?> (UTM: <strong><?php esc_html_e('East, North','peakmaps'); ?></strong>)</label></th>
                    <td><input type="text" id="nu-f-pos" placeholder="423456, 6732886" class="regular-text">
                        <p style="margin:3px 0 0;font-size:11px;color:#888"><?php esc_html_e('Order: East (E) first, then North (N), e.g. «423456, 6732886» — in the global default UTM zone. Override per peak with a zone prefix, e.g. «32V 355200 6631132».','peakmaps'); ?> <?php esc_html_e('Latitude and longitude in decimal degrees, as copied from a map app (e.g. «59.59036, 5.77685»), are converted to UTM when saved.','peakmaps'); ?></p></td></tr>
                <tr><th><label for="nu-f-link"><?php esc_html_e('Link (URL)','peakmaps'); ?></label></th>
                    <td><input type="url" id="nu-f-link" class="regular-text" placeholder="https://"></td></tr>
                <tr><th><label for="nu-f-gpx"><?php esc_html_e('GPX file (URL)','peakmaps'); ?></label></th>
                    <td><input type="url" id="nu-f-gpx" class="regular-text">
                        <p id="nu-f-gpx-warn" style="display:none"></p></td></tr>
                <tr><th><label for="nu-f-besokt"><?php esc_html_e('Visited','peakmaps'); ?></label></th>
                    <td><input type="text" id="nu-f-besokt" placeholder="<?php echo esc_attr__('Yes / date','peakmaps'); ?>" style="width:180px"></td></tr>
                <?php do_action( 'peakmaps_peak_form_fields' ); ?>
                <tr><th><?php esc_html_e('Visible','peakmaps'); ?></th>
                    <td><label><input type="checkbox" id="nu-f-synlig" value="1" checked> <?php esc_html_e('Show on front end','peakmaps'); ?></label></td></tr>
                <tr><th><?php esc_html_e('Marker','peakmaps'); ?></th>
                    <td><label><input type="checkbox" id="nu-f-vis-markor" value="1" checked> <?php esc_html_e('Show a marker where the track is drawn','peakmaps'); ?></label>
                    <p class="description"><?php esc_html_e('On by default. Turn off for tracks that aren\'t really a peak, to draw the route without a pin.','peakmaps'); ?></p></td></tr>
                </table>
                <div style="margin-top:20px;display:flex;gap:10px;align-items:center;border-top:1px solid #eee;padding-top:16px">
                    <button type="submit" class="button button-primary" id="nu-save-btn"><?php esc_html_e('Save','peakmaps'); ?></button>
                    <button type="button" class="button nu-modal-close"><?php esc_html_e('Cancel','peakmaps'); ?></button>
                    <span id="nu-save-status" style="color:#555;font-size:13px"></span>
                    <button type="button" class="button button-link-delete" id="nu-delete-btn"
                            style="margin-left:auto;display:none"><?php esc_html_e('Delete peak','peakmaps'); ?></button>
                </div>
            </form>
        </div>
        </div>
        <?php
    }

    // ── Toppetabell (AJAX) ───────────────────────────────────────────────────

    private function render_peak_table( $filters = array() ) {
        global $wpdb;
        if ( ! isset( $filters['synlig'] ) ) { $filters['synlig'] = 'all'; }
        $rows  = PeakMaps_Database::query( $filters );
        $total = PeakMaps_Database::count( $filters );
        if ( empty( $rows ) ) {
            $err = $wpdb->last_error ? ' <small style="color:#c00">DB: ' . esc_html( $wpdb->last_error ) . '</small>' : '';
            /* translators: %d: total number of peaks matching the current filter */
            return '<p>' . sprintf( esc_html__('No peaks found (total: %d).','peakmaps'), $total ) . $err . '</p>';
        }
        $nonce = wp_create_nonce( 'peakmaps_admin' );
        $cols  = apply_filters( 'peakmaps_admin_columns', array(
            'hoyde'    => __('Height','peakmaps'),
            'lengde'   => __('Length','peakmaps'),
            'stigning' => __('Ascent','peakmaps'),
            'fylke'    => __('County','peakmaps'),
            'kommune'  => __('Municipality','peakmaps'),
            'besokt'   => __('Visited','peakmaps'),
            'slug'     => 'ID',
            'position' => __('Position','peakmaps'),
            'gpx_url'  => 'GPX',
        ) );

        /* translators: %1$d: number of peaks shown, %2$d: total number of peaks */
        $html  = '<p style="color:#555;font-size:13px">' . sprintf( esc_html__('Showing %1$d of %2$d peaks.','peakmaps'), count($rows), $total ) . '</p>';

        $html .= '<div id="nu-bulk-bar" style="display:none;margin-bottom:10px;padding:10px 14px;background:#f0f7f3;border:1px solid #d0e8d8;border-radius:6px;align-items:center;flex-wrap:wrap;gap:8px">'
               /* translators: %d: number of peaks currently selected in the bulk-action bar */
               . '<strong style="font-size:13px;color:#1b4332" id="nu-bulk-count">' . esc_html( sprintf( __('%d selected','peakmaps'), 0 ) ) . '</strong>'
               . '<select id="nu-bulk-action" style="height:30px;margin-left:10px">'
               . '<option value="">' . esc_html__('– Choose action –','peakmaps') . '</option>'
               . '<option value="delete">🗑 ' . esc_html__('Delete selected','peakmaps') . '</option>'
               . '<option value="copy">📋 ' . esc_html__('Copy selected','peakmaps') . '</option>'
               . '<option value="recalc">📏 ' . esc_html__('Recalculate length and ascent','peakmaps') . '</option>'
               . '<option value="set_kommune">🏘 ' . esc_html__('Set municipality','peakmaps') . '</option>'
               . '<option value="set_fylke">🗺 ' . esc_html__('Set county','peakmaps') . '</option>'
               . apply_filters( 'peakmaps_bulk_action_options', '' );
        $html .= '</select>'
               . '<input type="text" id="nu-bulk-value" placeholder="' . esc_attr__('Municipality or county name','peakmaps') . '" style="height:28px;width:220px;display:none">'
               . '<button type="button" class="button button-primary" id="nu-bulk-apply">' . esc_html__('Apply','peakmaps') . '</button>'
               . '<button type="button" class="button" id="nu-bulk-clear">' . esc_html__('Cancel','peakmaps') . '</button>'
               . '</div>';
        // Kva kolonner er filtrerbare, og hva filter-type
        $filterable = apply_filters( 'peakmaps_filterable_columns', array(
            'name'    => 'text',   'hoyde'   => 'range',
            'kommune' => 'select', 'fylke'   => 'select',
            'besokt'  => 'besokt', 'synlig'  => 'synlig',
        ) );
        // Aktiv-status per filter (for å utheve ikon)
        $active = apply_filters( 'peakmaps_active_column_filters', array(
            'name'    => $filters['sok']       ?? '',
            'hoyde'   => ( ($filters['min_hoyde'] ?? '') !== '' || ($filters['max_hoyde'] ?? '') !== '' ) ? '1' : '',
            'kommune' => $filters['kommune']    ?? '',
            'fylke'   => $filters['fylke']      ?? '',
            'besokt'  => $filters['besokt']     ?? '',
            'synlig'  => $filters['synlig_ui']  ?? '',
        ), $filters );
        // Sorterbare kolonner: kolonnenøkkel => DB-sorteringskolonne. Posisjon/GPX/lenke er utelatt.
        $sort_keys = apply_filters( 'peakmaps_sortable_columns', array(
            'name'=>'name', 'hoyde'=>'hoyde_m', 'lengde'=>'lengde_m', 'stigning'=>'stigning_m', 'kommune'=>'kommune', 'fylke'=>'fylke',
            'besokt'=>'besokt', 'slug'=>'slug', 'downloads'=>'downloads', 'synlig'=>'synlig',
        ) );
        $cur_sort = $filters['sorter']  ?? 'hoyde_m';
        $cur_dir  = ( isset($filters['retning']) && strtolower($filters['retning']) === 'asc' ) ? 'asc' : 'desc';

        $th_filter = function( $ckey, $clabel ) use ( $filterable, $active, $sort_keys, $cur_sort, $cur_dir ) {
            if ( isset( $sort_keys[ $ckey ] ) ) {
                $sk      = $sort_keys[ $ckey ];
                $is_sort = ( $cur_sort === $sk );
                $arrow   = $is_sort ? ' <span class="nu-sort-arrow">' . ( $cur_dir === 'asc' ? '&#9650;' : '&#9660;' ) . '</span>' : '';
                $scls    = 'nu-sort' . ( $is_sort ? ' nu-sort-active' : '' );
                $out     = '<span class="' . $scls . '" data-sort="' . esc_attr( $sk )
                         . '" role="button" tabindex="0" title="' . esc_attr__( 'Sort by this column', 'peakmaps' ) . '">'
                         . esc_html( $clabel ) . $arrow . '</span>';
            } else {
                $out = esc_html( $clabel );
            }
            if ( isset( $filterable[ $ckey ] ) ) {
                $is_active = ! empty( $active[ $ckey ] );
                $cls = 'nu-colfilter dashicons dashicons-filter' . ( $is_active ? ' nu-colfilter-active' : '' );
                $out .= ' <span class="' . $cls . '" data-filter-col="' . esc_attr($ckey)
                      . '" data-filter-type="' . esc_attr($filterable[$ckey])
                      /* translators: %s: column label being filtered (e.g. "Municipality") */
                      . '" title="' . esc_attr( sprintf( __('Filter %s','peakmaps'), $clabel ) ) . '"></span>';
            }
            return $out;
        };

        $html .= '<table class="widefat" id="nu-peaks-table"><thead><tr>';
        $html .= '<th style="width:32px"><input type="checkbox" id="nu-chk-all" title="' . esc_attr__('Select all','peakmaps') . '"></th>';
        $html .= '<th data-col="name">' . $th_filter( 'name', __('Name','peakmaps') ) . '</th>';
        foreach ( $cols as $ckey => $clabel ) {
            $html .= '<th data-col="' . esc_attr($ckey) . '">' . $th_filter( $ckey, $clabel ) . '</th>';
        }
        $html .= '<th data-col="downloads" style="width:90px;text-align:center" title="' . esc_attr__('GPX downloads','peakmaps') . '">' . $th_filter('downloads', __('Downloads','peakmaps')) . '</th>';
        $html .= '<th data-col="synlig" style="width:130px">' . $th_filter( 'synlig', __('Visible','peakmaps') ) . '</th></tr></thead><tbody>';

        foreach ( $rows as $r ) {
            $is_synlig = (bool) ( $r['synlig'] ?? 1 );
            $style     = $is_synlig ? '' : ' style="opacity:.5;background:#fff8f8"';
            // The name opens the edit form (the usual admin-list behaviour). The peak's own
            // post, when it has one, opens from the small icon after the name, in a new tab.
            $name      = '<a href="#" class="nu-edit-peak" data-id="' . intval( $r['id'] ) . '" title="' . esc_attr__( 'Edit', 'peakmaps' ) . '">' . esc_html( $r['name'] ) . '</a>';
            if ( $r['link_url'] ) {
                $name .= ' <a href="' . esc_url( $r['link_url'] ) . '" target="_blank" rel="noopener noreferrer" class="nu-open-post"'
                       . ' title="' . esc_attr__( 'Open the post in a new tab', 'peakmaps' ) . '"'
                       . ' aria-label="' . esc_attr__( 'Open the post in a new tab', 'peakmaps' ) . '">'
                       . '<span class="dashicons dashicons-external" aria-hidden="true"></span></a>';
            }
            $warn = self::gpx_warning( $r );
            if ( $warn ) {
                $name .= ' <span class="dashicons dashicons-warning nu-gpx-warn" role="img" aria-label="' . esc_attr( $warn ) . '" title="' . esc_attr( $warn ) . '"></span>';
            }
            $html .= '<tr' . $style . '>';
            $html .= '<td style="width:32px;text-align:center"><input type="checkbox" class="nu-chk-row" value="' . intval($r['id']) . '"></td>';
            $html .= '<td data-col="name">' . $name . '</td>';
            $html .= '<td data-col="hoyde">' . esc_html( $r['hoyde_tekst'] ?: ($r['hoyde_m'] ? $r['hoyde_m'].' m' : '–') ) . '</td>';
            $html .= '<td data-col="lengde" style="white-space:nowrap">' . esc_html( PeakMaps_Gpx_Stats::fmt_length( $r['lengde_m'] ?? null ) ) . '</td>';
            $html .= '<td data-col="stigning" style="white-space:nowrap">' . esc_html( PeakMaps_Gpx_Stats::fmt_ascent( $r['stigning_m'] ?? null ) ) . '</td>';
            $html .= '<td data-col="fylke">'   . esc_html( $r['fylke']    ?: '–' ) . '</td>';
            $html .= '<td data-col="kommune">' . esc_html( $r['kommune']  ?: '–' ) . '</td>';
            $html .= '<td data-col="besokt">'  . esc_html( $r['besokt'] ? PeakMaps_Database::format_besokt($r['besokt']) : '–' ) . '</td>';
            $html .= '<td data-col="slug"><code style="font-size:11px">' . esc_html($r['slug'] ?: '–') . '</code></td>';
            $html .= '<td data-col="position" style="font-size:11px;color:#888">' . esc_html($r['position'] ?: '–') . '</td>';
            $html .= '<td data-col="gpx_url">' . ($r['gpx_url'] ? '<a href="' . esc_url($r['gpx_url']) . '" target="_blank" title="GPX">↓</a>' : '–') . '</td>';
            /**
             * Utvidelsespunkt for PeakMaps Pro: skriv ut <td>-celler for ekstra kolonner
             * (f.eks. ex1–ex5) her, rett før nedlastingstallet — samme rekkefølge som
             * eventuelle ekstra oppføringer lagt til $cols via 'peakmaps_admin_columns'.
             */
            ob_start();
            do_action( 'peakmaps_admin_row_extra_cells', $r );
            $html .= ob_get_clean();
            $html .= '<td data-col="downloads" style="text-align:center;font-variant-numeric:tabular-nums">' . intval($r['downloads'] ?? 0) . '</td>';
            $html .= '<td data-col="synlig" style="white-space:nowrap">'
                  . '<button type="button" class="button button-small nu-toggle-synlig"'
                  . ' data-id="' . esc_attr($r['id']) . '"'
                  . ' style="color:' . ($is_synlig ? '#2d7d4f' : '#b32d2e') . '">'
                  . ($is_synlig ? '✓ ' . esc_html__('Visible','peakmaps') : '✕ ' . esc_html__('Hidden','peakmaps')) . '</button>'
                  . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        $offset       = intval( $filters['offset'] ?? 0 );
        $grense       = intval( $filters['grense'] ?? 50 );
        if ( $total > $grense ) {
            $current_page = (int) floor( $offset / $grense ) + 1;
            $total_pages  = (int) ceil( $total / $grense );

            // Bygg side-rekke med ellipsis
            $pages = array();
            for ( $p = 1; $p <= $total_pages; $p++ ) {
                if ( $p === 1 || $p === $total_pages
                  || ( $p >= $current_page - 2 && $p <= $current_page + 2 ) ) {
                    $pages[] = $p;
                }
            }
            $with_ellipsis = array();
            $prev = 0;
            foreach ( $pages as $p ) {
                if ( $prev && $p - $prev > 1 ) { $with_ellipsis[] = '…'; }
                $with_ellipsis[] = $p;
                $prev = $p;
            }

            $html .= '<div class="nu-admin-pag">';

            // Forrige
            if ( $current_page > 1 ) {
                $html .= '<a href="#" class="nu-pag-btn nu-pag-arrow nu-pag-link" data-offset="' . ( ($current_page-2)*$grense ) . '">&#8249;</a>';
            } else {
                $html .= '<span class="nu-pag-btn nu-pag-arrow nu-pag-dis">&#8249;</span>';
            }

            // Sidenummer + ellipsis
            foreach ( $with_ellipsis as $item ) {
                if ( $item === '…' ) {
                    $html .= '<span class="nu-pag-ellipsis">…</span>';
                } elseif ( $item === $current_page ) {
                    $html .= '<span class="nu-pag-btn nu-pag-current">' . $item . '</span>';
                } else {
                    $off = ( $item - 1 ) * $grense;
                    $html .= '<a href="#" class="nu-pag-btn nu-pag-link" data-offset="' . $off . '">' . $item . '</a>';
                }
            }

            // Neste
            if ( $current_page < $total_pages ) {
                $html .= '<a href="#" class="nu-pag-btn nu-pag-arrow nu-pag-link" data-offset="' . ($current_page * $grense) . '">&#8250;</a>';
            } else {
                $html .= '<span class="nu-pag-btn nu-pag-arrow nu-pag-dis">&#8250;</span>';
            }

            /* translators: %1$d: current page number, %2$d: total number of pages */
            $html .= '<span class="nu-pag-info">' . sprintf( esc_html__('Page %1$d of %2$d','peakmaps'), $current_page, $total_pages ) . '</span>';
            $html .= '<div class="nu-pag-perpage">';
            $html .= '<label style="font-size:12px;color:#646970">' . esc_html__('Show','peakmaps') . '&nbsp;'
                   . '<select class="nu-grense-sel" style="height:28px;font-size:13px;border:1px solid #c3c4c7;border-radius:4px;padding:0 26px 0 8px;cursor:pointer">';
            foreach ( array( 25, 50, 100, 200, 500, 9999 ) as $opt ) {
                $label = $opt === 9999 ? esc_html__('all','peakmaps') : $opt;
                $sel   = $opt === $grense ? ' selected' : '';
                $html .= '<option value="' . $opt . '"' . $sel . '>' . $label . '</option>';
            }
            $html .= '</select>&nbsp;' . esc_html__('peaks','peakmaps') . '</label>';
            $html .= '</div>';
            $html .= '</div>';
        }
        // Vis alltid per-page-velger, også når alt passer på én side
        if ( $total <= $grense || $total === 0 ) {
            $html .= '<div class="nu-admin-pag">';
            $html .= '<span class="nu-pag-info">' . esc_html( $total ) . ' ' . esc_html__('peaks','peakmaps') . '</span>';
        }
        // Per-side-velgeren vises alltid.
        {
            if ( $total <= $grense || $total === 0 ) {
                $html .= '<div class="nu-pag-perpage">';
                $html .= '<label style="font-size:12px;color:#646970">' . esc_html__('Show','peakmaps') . '&nbsp;'
                       . '<select class="nu-grense-sel" style="height:28px;font-size:13px;border:1px solid #c3c4c7;border-radius:4px;padding:0 26px 0 8px;cursor:pointer">';
                foreach ( array( 25, 50, 100, 200, 500, 9999 ) as $opt ) {
                    $label = $opt === 9999 ? esc_html__('all','peakmaps') : $opt;
                    $sel   = $opt === $grense ? ' selected' : '';
                    $html .= '<option value="' . $opt . '"' . $sel . '>' . $label . '</option>';
                }
                $html .= '</select>&nbsp;' . esc_html__('peaks','peakmaps') . '</label>';
                $html .= '</div>';
                $html .= '</div>';
            }
        }
        return $html;
    }

    // ── Innstillinger ────────────────────────────────────────────────────────

    public function register_settings() {
        register_setting( 'peakmaps_kart_settings', 'peakmaps_kart_defaults', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'sanitize_settings' ),
            'default'           => self::default_map_settings(),
        ) );
    }

    /**
     * Be vanlige side-cache-plugins tømme cachen når de globale kart-innstillingene
     * endrer seg. Allerede cachede sider får da de nye verdiene (zoom, høyde osv.) uten
     * at brukeren må tømme cachen manuelt. Kjører bare for plugins som faktisk er aktive.
     */
    public function purge_caches() {
        // One list of cache plugins for every purge (settings saved, peaks changed): see
        // PeakMaps_Database::purge_page_cache().
        PeakMaps_Database::purge_page_cache();
    }

    public static function default_map_settings() {
        return array(
            'width'=>'100%','height'=>'500px','zoom'=>'7','utm_zone'=>'33','line_color'=>'#d93025','line_width'=>'3','graph_color'=>'#d93025',
            'cluster_mode'=>'yes','cluster_radius'=>'0','show_cluster_btn'=>'yes','show_ruter'=>'yes',
            'show_punkter'=>'yes',
            'graph'=>'no','fullscreen'=>'yes','hires_gpx'=>'no',
            'show_start_end'=>'yes','graph_time'=>'no','graph_slope'=>'no','graph_peaks'=>'yes','line_slope'=>'no',
            'stat_min'=>'yes','stat_max'=>'yes','stat_up'=>'yes','stat_down'=>'yes','stat_len'=>'yes',
            'show_hidden_map'=>'yes','show_hidden_table'=>'no',
            'show_branding'=>'no',
            'scale_unit'=>'metric','date_format'=>'dd.mm.yyyy',
            'plugin_lang'=>'auto',
        );
    }

    public static function get_map_settings() {
        return wp_parse_args( get_option('peakmaps_kart_defaults', array()), self::default_map_settings() );
    }

    public function sanitize_settings( $input ) {
        $c = self::default_map_settings();
        if ( ! is_array($input) ) return $c;
        if ( isset($input['width']) )      $c['width']        = sanitize_text_field($input['width']);
        if ( isset($input['height']) )     $c['height']       = sanitize_text_field($input['height']);
        if ( isset($input['zoom']) )       $c['zoom']         = absint($input['zoom']);
        if ( isset($input['utm_zone']) )   { $z = absint($input['utm_zone']); $c['utm_zone'] = ( $z >= 1 && $z <= 60 ) ? (string) $z : '33'; }
        if ( isset($input['cluster_radius']) ) { $cr = absint($input['cluster_radius']); $c['cluster_radius'] = $cr ? (string) min( 400, max( 20, $cr ) ) : '0'; }
        if ( isset($input['line_color']) ) $c['line_color']   = sanitize_hex_color($input['line_color']) ?: '#d93025';
        if ( isset($input['graph_color']) ) $c['graph_color']  = sanitize_hex_color($input['graph_color']) ?: '#d93025';
        if ( isset($input['line_width']) )  $c['line_width']   = (string) min(12, max(1, absint($input['line_width']) ?: 3));
        foreach ( array('cluster_mode','show_cluster_btn','show_ruter','show_punkter','graph','fullscreen','hires_gpx','show_hidden_map','show_hidden_table','show_branding','show_start_end','graph_time','graph_slope','graph_peaks','line_slope','stat_min','stat_max','stat_up','stat_down','stat_len') as $k ) {
            $c[$k] = isset($input[$k]) ? 'yes' : 'no';
        }
        $allowed_su = array('hide','metric','imperial','both');
        $c['scale_unit'] = ( isset($input['scale_unit']) && in_array($input['scale_unit'], $allowed_su, true) ) ? $input['scale_unit'] : 'metric';
        $allowed_df = array('dd.mm.yyyy','dd.mm.yy','dd/mm/yyyy','mm/dd/yyyy','yyyy-mm-dd');
        $c['date_format'] = ( isset($input['date_format']) && in_array($input['date_format'], $allowed_df, true) ) ? $input['date_format'] : 'dd.mm.yyyy';
        $lang = $input['plugin_lang'] ?? 'auto';
        $c['plugin_lang'] = in_array($lang, array('auto','nb_NO','es_ES','en_US'), true) ? $lang : 'auto';
        // Utvidelsespunkt for PeakMaps Pro: rens og legg til ekstra innstillingsfelt
        // (markørstil, egen markør, bakgrunnskart, GPX-nedlasting o.l.).
        $c = apply_filters( 'peakmaps_sanitize_settings', $c, $input );
        return $c;
    }

    /**
     * The settings page's tabs: id => label. Add-ons add their own through the
     * peakmaps_settings_tabs filter and fill them (and add to the built-in ones) through the
     * peakmaps_settings_tab_{id} action.
     */
    public static function settings_tabs() {
        $tabs = array(
            'general' => __('General','peakmaps'),
            'map'     => __('Map','peakmaps'),
            'layers'  => __('Background maps','peakmaps'),
            'below'   => __('Below the map','peakmaps'),
        );
        $extra = apply_filters( 'peakmaps_settings_tabs', array() );
        foreach ( (array) $extra as $id => $label ) {
            $id = sanitize_key( $id );
            if ( '' !== $id && ! isset( $tabs[ $id ] ) ) { $tabs[ $id ] = wp_strip_all_tags( (string) $label ); }
        }
        // Add-ons written before the tabs put their sections at the end of the page.
        if ( has_action( 'peakmaps_settings_page_extra' ) ) { $tabs['more'] = __('More','peakmaps'); }
        return $tabs;
    }

    /**
     * Tabs on the settings page. Every tab is part of the one form, so saving always sends the
     * settings of all tabs; switching tabs only shows and hides them. The tab in use goes into
     * the address (…&tab=map) and into the form's return address, so after saving the page
     * comes back on the same tab. A field the browser refuses (e.g. a number out of range) on
     * a hidden tab opens that tab, so the save isn't silently blocked.
     */
    private static function enqueue_settings_tabs() {
        wp_add_inline_style( 'peakmaps-admin-inline', '
        .nu-set-tabs { margin-bottom: 0; }
        .nu-set-panel { padding-top: 8px; }
        .nu-set-panel[hidden] { display: none; }
        .nu-set-panel > h2 { margin-top: 24px; }
        .nu-set-panel > h2:first-child { margin-top: 16px; }
        ' );
        wp_register_script( 'peakmaps-settings-tabs', false, array(), PEAKMAPS_VERSION, true );
        wp_enqueue_script( 'peakmaps-settings-tabs' );
        wp_add_inline_script( 'peakmaps-settings-tabs', '(function () {
    var nav = document.querySelector(".nu-set-tabs"), form = document.getElementById("nu-settings-form");
    if (!nav || !form) { return; }
    var links = [].slice.call(nav.querySelectorAll("a[data-tab]"));
    var panels = [].slice.call(form.querySelectorAll(".nu-set-panel"));
    var ref = form.querySelector("input[name=_wp_http_referer]");
    function show(id, push) {
        if (!panels.some(function (p) { return p.getAttribute("data-tab") === id; })) { return; }
        panels.forEach(function (p) { p.hidden = p.getAttribute("data-tab") !== id; });
        links.forEach(function (a) {
            var on = a.getAttribute("data-tab") === id;
            a.classList.toggle("nav-tab-active", on);
            if (on) { a.setAttribute("aria-current", "page"); } else { a.removeAttribute("aria-current"); }
        });
        try {
            var u = new URL(location.href);
            u.searchParams.set("tab", id);
            u.searchParams.delete("settings-updated");
            if (push) { history.replaceState(null, "", u.pathname + u.search); }
            if (ref) {
                var r = new URL(ref.value, location.href);
                r.searchParams.set("tab", id);
                r.searchParams.delete("settings-updated");
                ref.value = r.pathname + r.search;
            }
        } catch (e) {}
    }
    links.forEach(function (a) {
        a.addEventListener("click", function (e) { e.preventDefault(); show(a.getAttribute("data-tab"), true); });
    });
    form.addEventListener("invalid", function (e) {
        var p = e.target.closest && e.target.closest(".nu-set-panel");
        if (p && p.hidden) { show(p.getAttribute("data-tab"), true); }
    }, true);
    var cur = links.filter(function (a) { return a.classList.contains("nav-tab-active"); })[0];
    if (cur) { show(cur.getAttribute("data-tab"), false); }
})();' );
    }

    public function render_settings_page() {
        if ( ! current_user_can('manage_options') ) return;
        $s    = self::get_map_settings();
        $tabs = self::settings_tabs();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks which tab is shown first; nothing is changed.
        $cur  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
        if ( ! isset( $tabs[ $cur ] ) ) { $cur = 'general'; }
        $panel = function( $id ) use ( $cur ) {
            echo '<div class="nu-set-panel" id="nu-set-' . esc_attr( $id ) . '" data-tab="' . esc_attr( $id ) . '"' . ( $id === $cur ? '' : ' hidden' ) . '>';
        };
        ?>
        <div class="wrap">
        <h1>🗺 <?php esc_html_e('PeakMaps — Map settings', 'peakmaps'); ?></h1>
        <?php settings_errors(); // "Settings saved." (pages outside Settings don't get it by themselves) ?>
        <p><?php esc_html_e('Default values for shortcodes in older posts. Gutenberg blocks have their own settings.', 'peakmaps'); ?></p>
        <nav class="nav-tab-wrapper nu-set-tabs" aria-label="<?php esc_attr_e('Settings sections','peakmaps'); ?>">
            <?php foreach ( $tabs as $id => $label ) : ?>
            <a href="<?php echo esc_url( add_query_arg( array( 'page' => 'nu-kart-settings', 'tab' => $id ), admin_url( 'admin.php' ) ) ); ?>"
               class="nav-tab<?php echo $id === $cur ? ' nav-tab-active' : ''; ?>" data-tab="<?php echo esc_attr( $id ); ?>"<?php echo $id === $cur ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="options.php" id="nu-settings-form">
        <?php settings_fields('peakmaps_kart_settings'); ?>

        <?php $panel( 'general' ); ?>
        <table class="form-table" role="presentation">
        <tr><th><label for="nu-s-lang"><?php esc_html_e('Language', 'peakmaps'); ?></label></th>
            <td><?php $pl = $s['plugin_lang'] ?? 'auto'; ?>
                <select id="nu-s-lang" name="peakmaps_kart_defaults[plugin_lang]">
                    <option value="auto"  <?php selected($pl,'auto');  ?>><?php esc_html_e('Automatic (follow WordPress)', 'peakmaps'); ?></option>
                    <option value="nb_NO" <?php selected($pl,'nb_NO'); ?>><?php esc_html_e('Norwegian (Bokmål)', 'peakmaps'); ?></option>
                    <option value="es_ES" <?php selected($pl,'es_ES'); ?>><?php esc_html_e('Spanish (Español)', 'peakmaps'); ?></option>
                    <option value="en_US" <?php selected($pl,'en_US'); ?>><?php esc_html_e('English', 'peakmaps'); ?></option>
                </select>
                <p class="description"><?php esc_html_e('Language for this plugin. «Automatic» uses the WordPress site language.', 'peakmaps'); ?></p></td></tr>
        <tr><th><label for="nu-s-utmzone"><?php esc_html_e('Default UTM zone', 'peakmaps'); ?></label></th>
            <td><input type="number" id="nu-s-utmzone" name="peakmaps_kart_defaults[utm_zone]" value="<?php echo esc_attr($s['utm_zone'] ?? '33'); ?>" min="1" max="60" style="width:70px"> N
                <p class="description"><?php esc_html_e('Zone for positions stored as «East, North» (Norway: 32–35; the rest of the country uses 33). Individual peaks can override this by prefixing the position with a zone, e.g. «32V 355200 6631132».','peakmaps'); ?></p></td></tr>
        <tr><th><?php esc_html_e('Date format (Visited field)','peakmaps'); ?></th><td>
            <select name="peakmaps_kart_defaults[date_format]">
                <option value="dd.mm.yyyy" <?php selected($s['date_format'] ?? 'dd.mm.yyyy', 'dd.mm.yyyy'); ?>><?php esc_html_e('Day first — dd.mm.yyyy','peakmaps'); ?></option>
                <option value="dd.mm.yy"   <?php selected($s['date_format'] ?? 'dd.mm.yyyy', 'dd.mm.yy'); ?>><?php esc_html_e('Day first, 2-digit year — dd.mm.yy','peakmaps'); ?></option>
                <option value="dd/mm/yyyy" <?php selected($s['date_format'] ?? 'dd.mm.yyyy', 'dd/mm/yyyy'); ?>><?php esc_html_e('Day first, slash — dd/mm/yyyy','peakmaps'); ?></option>
                <option value="mm/dd/yyyy" <?php selected($s['date_format'] ?? 'dd.mm.yyyy', 'mm/dd/yyyy'); ?>><?php esc_html_e('Month first — mm/dd/yyyy','peakmaps'); ?></option>
                <option value="yyyy-mm-dd" <?php selected($s['date_format'] ?? 'dd.mm.yyyy', 'yyyy-mm-dd'); ?>><?php esc_html_e('ISO — yyyy-mm-dd','peakmaps'); ?></option>
            </select>
            <p class="description"><?php esc_html_e('Controls how the Visited field is sorted by date. Use one consistent format in all fields. The field may also contain other text — then date sorting is not meaningful, which is fine.','peakmaps'); ?></p>
        </td></tr>
        <tr><th><?php esc_html_e('Hidden peaks','peakmaps'); ?></th><td><label>
            <input type="checkbox" name="peakmaps_kart_defaults[show_hidden_map]" value="yes" <?php checked($s['show_hidden_map'] ?? 'yes', 'yes'); ?>>
            <?php esc_html_e('Show hidden peaks on maps (default: on)','peakmaps'); ?>
        </label><br>
        <label>
            <input type="checkbox" name="peakmaps_kart_defaults[show_hidden_table]" value="yes" <?php checked($s['show_hidden_table'] ?? 'no', 'yes'); ?>>
            <?php esc_html_e('Show hidden peaks in tables (default: off)','peakmaps'); ?>
        </label></td></tr>
        <tr><th><?php esc_html_e('Branding','peakmaps'); ?></th><td><label>
            <input type="checkbox" name="peakmaps_kart_defaults[show_branding]" value="yes" <?php checked($s['show_branding'] ?? 'no', 'yes'); ?>>
            <?php esc_html_e('Show a small «Powered by PeakMaps» credit link below maps and peak tables (off by default)','peakmaps'); ?>
        </label>
        </td></tr>
        </table>
        <?php do_action( 'peakmaps_settings_tab_general', $s ); ?>
        </div>

        <?php $panel( 'map' ); ?>
        <h2><?php esc_html_e('Size and start view','peakmaps'); ?></h2>
        <table class="form-table" role="presentation">
        <tr><th><label for="nu-s-width"><?php esc_html_e('Map width', 'peakmaps'); ?></label></th>
            <td><input type="text" id="nu-s-width" name="peakmaps_kart_defaults[width]" value="<?php echo esc_attr($s['width']); ?>" style="width:120px">
                <p class="description"><?php
                    /* translators: %1$s and %2$s: example width values, e.g. "100%" or "800px" */
                    echo wp_kses_post( sprintf( __('e.g. %1$s or %2$s','peakmaps'), '<code>100%</code>', '<code>800px</code>') ); ?></p></td></tr>
        <tr><th><label for="nu-s-height"><?php esc_html_e('Map height', 'peakmaps'); ?></label></th>
            <td><input type="text" id="nu-s-height" name="peakmaps_kart_defaults[height]" value="<?php echo esc_attr($s['height']); ?>" style="width:120px">
                <p class="description"><?php
                    /* translators: %1$s and %2$s: example height values, e.g. "500px" or "60vh" */
                    echo wp_kses_post( sprintf( __('e.g. %1$s or %2$s','peakmaps'), '<code>500px</code>', '<code>60vh</code>') ); ?></p></td></tr>
        <tr><th><label for="nu-s-zoom"><?php esc_html_e('Default zoom', 'peakmaps'); ?></label></th>
            <td><input type="number" id="nu-s-zoom" name="peakmaps_kart_defaults[zoom]" value="<?php echo esc_attr($s['zoom']); ?>" min="1" max="18" style="width:70px">
                <p class="description"><?php esc_html_e('1–18. Recommended 7–10.','peakmaps'); ?></p></td></tr>
        <tr><th><label for="nu-s-clusterradius"><?php esc_html_e('Cluster radius (px)', 'peakmaps'); ?></label></th>
            <td><input type="number" id="nu-s-clusterradius" name="peakmaps_kart_defaults[cluster_radius]" value="<?php echo esc_attr($s['cluster_radius'] ?? '0'); ?>" min="0" max="400" style="width:70px">
                <p class="description"><?php esc_html_e('How close markers must be (in screen pixels) to be grouped into a cluster. Higher = peaks cluster together from farther apart, so fewer end up as lone markers. 0 = automatic (adapts to zoom level). Try 80–120 if single markers appear next to clusters.','peakmaps'); ?></p></td></tr>
        </table>
        <h2><?php esc_html_e('Track and markers','peakmaps'); ?></h2>
        <table class="form-table" role="presentation">
        <tr><th><label for="nu-s-color"><?php esc_html_e('Track colour', 'peakmaps'); ?></label></th>
            <td><input type="color" id="nu-s-color" name="peakmaps_kart_defaults[line_color]" value="<?php echo esc_attr($s['line_color']); ?>"></td></tr>
        <tr><th><label for="nu-s-linewidth"><?php esc_html_e('Line width', 'peakmaps'); ?></label></th>
            <td><input type="number" id="nu-s-linewidth" name="peakmaps_kart_defaults[line_width]" value="<?php echo esc_attr($s['line_width'] ?? '3'); ?>" min="1" max="12" style="width:70px"> px
                <p class="description"><?php esc_html_e('Thickness of the GPX track line (1–12). Default: 3.','peakmaps'); ?></p></td></tr>
        <?php if ( ! has_action( 'peakmaps_marker_settings_row' ) ) : ?>
        <tr><th><?php esc_html_e('Marker', 'peakmaps'); ?></th>
            <td><p class="description"><?php esc_html_e('The free version uses a single standard marker (green pin). Choosing a marker style, colour, or custom image is a Pro feature.','peakmaps'); ?></p></td></tr>
        <?php endif; ?>
        <?php do_action( 'peakmaps_marker_settings_row', $s ); ?>
        </table>
        <h2><?php esc_html_e('Show / hide','peakmaps'); ?></h2>
        <table class="form-table" role="presentation">
        <?php
        $toggles = array(
            'cluster_mode'     => __('Cluster mode — group nearby markers','peakmaps'),
            'show_cluster_btn' => __('Cluster button — show «Show all/Cluster» button','peakmaps'),
            'show_ruter'       => __('GPX tracks — show routes on the map','peakmaps'),
            'show_punkter'     => __('Markers — show place markers','peakmaps'),
            'show_start_end'   => __('Start and finish — mark where the track starts and ends (maps with a single track)','peakmaps'),
            'line_slope'       => __('Steepness button — a button on the map that colours the track by gradient, with a small legend (the map\'s own track)','peakmaps'),
            'fullscreen'       => __('Fullscreen button','peakmaps'),
            'hires_gpx'        => __('High-resolution GPX — use the «F» variant (e.g. trackF.gpx) on single-track maps','peakmaps'),
        );
        ?>
        <tr><th><?php esc_html_e('On the map','peakmaps'); ?></th><td>
        <?php foreach ( $toggles as $key => $label ) : ?>
            <label style="display:block;margin-bottom:6px">
                <input type="checkbox" name="peakmaps_kart_defaults[<?php echo esc_attr($key); ?>]" value="yes" <?php checked($s[$key] ?? 'no', 'yes'); ?>>
                <?php echo esc_html($label); ?>
            </label>
        <?php endforeach; ?>
        </td></tr>
        <tr><th><?php esc_html_e('Scale units','peakmaps'); ?></th><td>
            <select name="peakmaps_kart_defaults[scale_unit]">
                <option value="metric"   <?php selected($s['scale_unit'] ?? 'metric', 'metric'); ?>><?php esc_html_e('Metric (m / km)','peakmaps'); ?></option>
                <option value="imperial" <?php selected($s['scale_unit'] ?? 'metric', 'imperial'); ?>><?php esc_html_e('Imperial (ft / mi)','peakmaps'); ?></option>
                <option value="both"     <?php selected($s['scale_unit'] ?? 'metric', 'both'); ?>><?php esc_html_e('Both','peakmaps'); ?></option>
                <option value="hide"     <?php selected($s['scale_unit'] ?? 'metric', 'hide'); ?>><?php esc_html_e('Hide','peakmaps'); ?></option>
            </select>
            <p class="description"><?php esc_html_e('Unit shown on the scale bar at the bottom-left of the map.','peakmaps'); ?></p>
        </td></tr>
        </table>
        <?php do_action( 'peakmaps_settings_tab_map', $s ); ?>
        </div>

        <?php $panel( 'layers' ); ?>
        <p><?php esc_html_e('The free version always offers OpenTopoMap and OpenStreetMap, with a layer switcher in the top-right of the map. Norwegian Kartverket maps are a Pro feature.','peakmaps'); ?></p>
        <?php do_action( 'peakmaps_background_maps_settings', $s ); ?>
        <?php do_action( 'peakmaps_settings_tab_layers', $s ); ?>
        </div>

        <?php $panel( 'below' ); ?>
        <h2><?php esc_html_e('Elevation profile and figures','peakmaps'); ?></h2>
        <p><?php esc_html_e('What a map with a GPX track shows underneath: the elevation profile, and the figures on the line above it.','peakmaps'); ?></p>
        <table class="form-table" role="presentation">
        <?php
        $below = array(
            'graph'       => __('Elevation profile — show below the map','peakmaps'),
            'graph_slope' => __('Steepness — colour the elevation profile by gradient','peakmaps'),
            'graph_peaks' => __('Peaks — mark the peaks the track passes in the elevation profile','peakmaps'),
        );
        ?>
        <tr><th><?php esc_html_e('Elevation profile','peakmaps'); ?></th><td>
        <?php foreach ( $below as $key => $label ) : ?>
            <label style="display:block;margin-bottom:6px">
                <input type="checkbox" name="peakmaps_kart_defaults[<?php echo esc_attr($key); ?>]" value="yes" <?php checked($s[$key] ?? ( 'graph_peaks' === $key ? 'yes' : 'no' ), 'yes'); ?>>
                <?php echo esc_html($label); ?>
            </label>
        <?php endforeach; ?>
        </td></tr>
        <tr><th><label for="nu-s-graphcolor"><?php esc_html_e('Elevation graph colour', 'peakmaps'); ?></label></th>
            <td><input type="color" id="nu-s-graphcolor" name="peakmaps_kart_defaults[graph_color]" value="<?php echo esc_attr($s['graph_color'] ?? '#d93025'); ?>">
                <p class="description"><?php esc_html_e('Main colour of the elevation profile — the line and the gradient area under it.','peakmaps'); ?></p></td></tr>
        <tr><th><?php esc_html_e('Figures above the profile','peakmaps'); ?></th><td>
            <?php
            $figures = array(
                'stat_min'   => '▼ ' . __('Lowest point','peakmaps'),
                'stat_max'   => '▲ ' . __('Highest point','peakmaps'),
                'stat_up'    => '↑ ' . __('Total ascent','peakmaps'),
                'stat_down'  => '↓ ' . __('Total descent','peakmaps'),
                'stat_len'   => '📏 ' . __('Length','peakmaps'),
                'graph_time' => '⏱ ' . __('Walking time (estimated: 5 km/h plus 1 hour per 600 m of ascent)','peakmaps'),
            );
            foreach ( $figures as $key => $label ) :
            ?>
            <label style="display:block;margin-bottom:6px">
                <input type="checkbox" name="peakmaps_kart_defaults[<?php echo esc_attr($key); ?>]" value="yes" <?php checked($s[$key] ?? ( 'graph_time' === $key ? 'no' : 'yes' ), 'yes'); ?>>
                <?php echo esc_html($label); ?>
            </label>
            <?php endforeach; ?>
            <?php
            /**
             * Add-ons add their own items here (PeakMaps Pro: the GPX download link, which
             * sits on the same line as the figures).
             */
            do_action( 'peakmaps_below_map_settings', $s );
            if ( ! has_action( 'peakmaps_below_map_settings' ) ) :
            ?>
            <p class="description" style="margin:0 0 6px">⬇ <?php esc_html_e('A GPX download link on this line is available with the PeakMaps Pro add-on.','peakmaps'); ?></p>
            <?php endif; ?>
            <p class="description"><?php esc_html_e('With everything switched off, the line above the profile is not shown at all.','peakmaps'); ?></p>
        </td></tr>
        </table>
        <?php do_action( 'peakmaps_settings_tab_below', $s ); ?>
        </div>

        <?php
        foreach ( array_keys( $tabs ) as $id ) {
            if ( in_array( $id, array( 'general', 'map', 'layers', 'below' ), true ) ) { continue; }
            $panel( $id );
            if ( 'more' === $id ) {
                do_action( 'peakmaps_settings_page_extra', $s );
            } else {
                do_action( 'peakmaps_settings_tab_' . $id, $s );
            }
            echo '</div>';
        }
        ?>

        <?php submit_button(__('Save settings','peakmaps')); ?>
        </form>
        </div>
        <?php
    }

    // ── Shortcode-hjelp ─────────────────────────────────────────────────────

    public function render_help_page() {
        if ( ! current_user_can('manage_options') ) return;
        ?>
        <div class="wrap" id="nu-help">
        <h1>🗺 <?php esc_html_e('PeakMaps — Shortcode help','peakmaps'); ?></h1>

        <h2><?php esc_html_e('[peakmaps_map] — Map display','peakmaps'); ?></h2>
        <table class="nr">
        <tr><th><?php esc_html_e('Parameter','peakmaps'); ?></th><th><?php esc_html_e('Default','peakmaps'); ?></th><th><?php esc_html_e('Description','peakmaps'); ?></th></tr>
        <tr><td><code>loc</code></td><td><em><?php esc_html_e('empty','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Slug or name of the center peak. Only its GPX is loaded automatically.','peakmaps') ); ?></td></tr>
        <tr><td><code>view</code></td><td><em><?php esc_html_e('empty = all','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Comma-separated list of markers to show. Each can be a slug or a name.','peakmaps') ); ?></td></tr>
        <tr><td><code>graph</code></td><td><em><?php esc_html_e('from settings','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('<code>"yes"</code> or <code>"no"</code> — overrides the elevation profile setting.','peakmaps') ); ?></td></tr>
        <tr><td><code>zoom</code></td><td><em><?php esc_html_e('from settings','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('The start zoom (1–18).','peakmaps') ); ?></td></tr>
        <tr><td><code>line</code></td><td><em><?php esc_html_e('from settings (3)','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Line width of the GPX track in pixels (1–12).','peakmaps') ); ?></td></tr>
        <tr><td><code>fit</code></td><td><em><?php esc_html_e('auto','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('On a map with a single GPX track, the map zooms to show the whole track once it has loaded (unless the visitor has already moved the map). On a map with several tracks the start zoom is kept. <code>"no"</code> never zooms to the track; <code>"yes"</code> also zooms to the track of the peak in <code>loc</code> on a map with several tracks.','peakmaps') ); ?></td></tr>
        <tr><td><code>markers</code></td><td><em><?php esc_html_e('from settings','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('<code>"no"</code> hides the peak markers while still drawing the GPX track — use it to show just the route, with no pin. <code>"yes"</code> forces markers on.','peakmaps') ); ?></td></tr>
        </table>
        <div class="nu-sc">[peakmaps_map loc="gaustatoppen"]
[peakmaps_map loc="Freiåsen" view="Freiåsen,Varden,Søre Seter" graph="yes"]
[peakmaps_map loc="Svarttjørnhølet" zoom="10"]
[peakmaps_map loc="gaustatoppen" markers="no"]</div>

        <h3><?php esc_html_e('How peaks are matched: slug vs. name','peakmaps'); ?></h3>
        <p class="description"><?php echo wp_kses_post( __('Both <code>loc</code> and <code>view</code> look a peak up by either its <strong>slug</strong> or its <strong>name</strong> (case is ignored). The lookup follows a fixed order:','peakmaps') ); ?></p>
        <ol style="font-size:13px;margin:6px 0 12px 22px">
            <li><?php echo wp_kses_post( __('An exact <strong>slug</strong> match always wins. A slug is unique, so it points to exactly one peak.','peakmaps') ); ?></li>
            <li><?php echo wp_kses_post( __('Otherwise an exact <strong>name</strong> match is used.','peakmaps') ); ?></li>
        </ol>
        <div class="note"><?php echo wp_kses_post( __('<strong>When several peaks share the same name:</strong> a name on its own is ambiguous. If the value matches no slug, the oldest peak (the lowest internal ID) with that name is chosen. In a <code>view</code> list the same name repeated picks the next not-yet-used peak with that name — but you cannot choose <em>which</em> one by name. To target a specific peak reliably, use its <strong>slug</strong>, shown on the peak\'s edit page. It is unique and is exactly what the <code>loc</code> parameter expects.','peakmaps') ); ?></div>

        <h2><?php esc_html_e('[peakmaps_table] — Peak overview','peakmaps'); ?></h2>
        <h3><?php esc_html_e('Filters','peakmaps'); ?></h3>
        <table class="nr">
        <tr><th><?php esc_html_e('Parameter','peakmaps'); ?></th><th><?php esc_html_e('Default','peakmaps'); ?></th><th><?php esc_html_e('Description','peakmaps'); ?></th></tr>
        <tr><td><code>municipality</code></td><td><em><?php esc_html_e('all','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Comma-separate for several: <code>municipality="Bergen,Voss"</code>. Prefix with <code>!</code> to exclude: <code>municipality="!Bergen"</code>.','peakmaps') ); ?></td></tr>
        <tr><td><code>county</code></td><td><em><?php esc_html_e('all','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Comma-separate for several; prefix with <code>!</code> to exclude: <code>county="!Vestland"</code>.','peakmaps') ); ?></td></tr>
        <tr><td><code>min_elevation</code></td><td><em><?php esc_html_e('empty','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Only peaks above X metres','peakmaps') ); ?></td></tr>
        <tr><td><code>max_elevation</code></td><td><em><?php esc_html_e('empty','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Only peaks below X metres','peakmaps') ); ?></td></tr>
        <tr><td><code>min_length</code></td><td><em><?php esc_html_e('empty','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Only tracks at least X km long (decimals allowed: <code>min_length="7.5"</code>). Peaks without a GPX track are left out.','peakmaps') ); ?></td></tr>
        <tr><td><code>max_length</code></td><td><em><?php esc_html_e('empty','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Only tracks at most X km long, e.g. <code>max_length="10"</code> for hikes under 10 km.','peakmaps') ); ?></td></tr>
        <tr><td><code>visited</code></td><td><em><?php esc_html_e('all','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('<code>visited="yes"</code> visited only, <code>visited="no"</code> not visited only','peakmaps') ); ?></td></tr>
        <tr><td><code>search</code></td><td><em><?php esc_html_e('empty','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Free-text search in name','peakmaps') ); ?></td></tr>
        </table>
        <h3><?php esc_html_e('Display','peakmaps'); ?></h3>
        <table class="nr">
        <tr><th><?php esc_html_e('Parameter','peakmaps'); ?></th><th><?php esc_html_e('Default','peakmaps'); ?></th><th><?php esc_html_e('Description','peakmaps'); ?></th></tr>
        <tr><td><code>columns</code></td><td>name,elevation,municipality,county,visited,gpx</td><td><?php echo wp_kses_post( __('Possible: name, elevation, length, ascent, municipality, county, visited, id, position, gpx, link. Length and ascent are worked out from each peak\'s GPX file when it is saved. The name column already links to the peak, so <code>link</code> (a separate "Read more" column) is off by default — add it explicitly if you want it.','peakmaps') ); ?></td></tr>
        <tr><td><code>sort</code></td><td>elevation</td><td>name | elevation | length | ascent | municipality | county | visited</td></tr>
        <tr><td><code>order</code></td><td>desc</td><td>asc | desc</td></tr>
        <tr><td><code>limit</code></td><td>100</td><td><?php echo wp_kses_post( __('Max rows per page (1–1000)','peakmaps') ); ?></td></tr>
        <tr><td><code>class</code></td><td><em><?php esc_html_e('empty','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Extra CSS class added to the table wrapper, for custom styling.','peakmaps') ); ?></td></tr>
        <tr><td><code>filters</code></td><td><em><?php esc_html_e('empty','peakmaps'); ?></em></td><td><?php echo wp_kses_post( __('Which individual fields show in the filter row — comma-separated, any subset of: search, municipality, county, height, length. The filter row itself only appears when at least one is set.','peakmaps') ); ?></td></tr>
        <tr><td><code>row_numbers</code></td><td>no</td><td><?php echo wp_kses_post( __('<code>"yes"</code> shows a column of continuous row numbers on the far left, independent of sorting','peakmaps') ); ?></td></tr>
        </table>
        <div class="nu-sc">[peakmaps_table]
[peakmaps_table municipality="Bergen,Voss" min_elevation="1000"]
[peakmaps_table county="Vestland" columns="name,elevation,municipality,visited" sort="name" order="asc"]
[peakmaps_table visited="yes" sort="visited" order="desc"]</div>

        <div class="note">🏘 <?php echo wp_kses_post( __('Combine several municipalities with a comma in a single value: <code>municipality="Vindafjord,Etne"</code> shows peaks from both. Repeating the attribute does not work (the last one wins). This works the same way in the map block and the map shortcode. Prefix a value with <code>!</code> to exclude, e.g. <code>municipality="!Bergen"</code>. <code>county</code> works the same way.','peakmaps') ); ?></div>

        <div class="note">💡 <?php esc_html_e('Click a column heading in the table to sort. The filter row lets visitors filter further.','peakmaps'); ?></div>

        <h2 style="margin-top:30px"><?php esc_html_e('Settings (PeakMaps → Settings)','peakmaps'); ?></h2>
        <p><?php esc_html_e('These options set defaults for all maps. The map block can override most of them per map.','peakmaps'); ?></p>
        <p><?php esc_html_e('The settings page is divided into tabs:','peakmaps'); ?></p>
        <table class="nr">
        <tr><th><?php esc_html_e('Tab','peakmaps'); ?></th><th><?php esc_html_e('What is there','peakmaps'); ?></th></tr>
        <tr><td><code><?php esc_html_e('General','peakmaps'); ?></code></td><td><?php echo wp_kses_post( __('Language, UTM zone for positions, date format of the Visited field, whether hidden peaks show on maps and in tables, and the small «Powered by PeakMaps» credit.','peakmaps') ); ?></td></tr>
        <tr><td><code><?php esc_html_e('Map','peakmaps'); ?></code></td><td><?php echo wp_kses_post( __('Size, start zoom and cluster radius; track colour, line width (overridden per map in the block, or in a shortcode with <code>line="5"</code>) and marker; and what the map shows: clusters, GPX tracks, markers, start and finish, the fullscreen button, high-resolution «F» files and the scale bar.','peakmaps') ); ?></td></tr>
        <tr><td><code><?php esc_html_e('Background maps','peakmaps'); ?></code></td><td><?php echo wp_kses_post( __('The free version always offers OpenTopoMap and OpenStreetMap, with a layer switcher in the top-right of the map. Norwegian Kartverket maps are a Pro feature.','peakmaps') ); ?></td></tr>
        <tr><td><code><?php esc_html_e('Below the map','peakmaps'); ?></code></td><td><?php echo wp_kses_post( __('The elevation profile, its colour and steepness colours, and which figures show on the line above it: lowest and highest point, ascent, descent, length and estimated walking time.','peakmaps') ); ?></td></tr>
        </table>
        <div class="note">🌍 <?php esc_html_e('International background maps are free and require no API key. Choose several layers to let visitors switch between them.','peakmaps'); ?></div>
        <?php do_action( 'peakmaps_help_page_extra' ); ?>
        </div>
        <?php
    }

    // ── AJAX ────────────────────────────────────────────────────────────────

    public function ajax_admin_list() {
        check_ajax_referer( 'peakmaps_admin', '_wpnonce' );
        if ( ! current_user_can('manage_options') ) { wp_send_json_error(__('No access','peakmaps')); }

        try {
            // Sanitize the whole request array once, up front, and read only from this copy
            // below — nothing here (nor any add-on hooked into peakmaps_admin_list_filters)
            // ever touches the raw superglobal. Each value is still additionally cast to its
            // expected type (float/int/key/whitelist) where that applies.
            $get = map_deep( wp_unslash( $_GET ), 'sanitize_text_field' );

            // Kept in separate variables only so an empty submission can be distinguished
            // from a literal 0 before floatval() collapses both to 0.0.
            $min_hoyde_raw = isset( $get['min_hoyde'] ) ? $get['min_hoyde'] : '';
            $max_hoyde_raw = isset( $get['max_hoyde'] ) ? $get['max_hoyde'] : '';
            $f = array(
                'kommune'   => sanitize_text_field( $get['kommune']   ?? '' ),
                'fylke'     => sanitize_text_field( $get['fylke']     ?? '' ),
                'min_hoyde' => $min_hoyde_raw !== '' ? floatval( $min_hoyde_raw ) : '',
                'max_hoyde' => $max_hoyde_raw !== '' ? floatval( $max_hoyde_raw ) : '',
                'sok'       => sanitize_text_field( $get['sok']       ?? '' ),
                'q'         => sanitize_text_field( $get['q']         ?? '' ),
                'besokt'    => sanitize_text_field( $get['besokt']    ?? '' ),
                'grense'    => isset( $get['grense'] ) ? min( 9999, max( 10, intval( $get['grense'] ) ) ) : 50,
                'offset'    => max( 0, intval( $get['offset'] ?? 0 ) ),
            );
            // Utvidelsespunkt for PeakMaps Pro: legg til ekstra GET-filtre (ex1–ex5 o.l.).
            // $get is already fully sanitized (see above), so a consuming add-on never
            // receives raw request data here. It may still apply its own type-specific
            // handling (e.g. absint() for a numeric field) on top of that baseline.
            $f = apply_filters( 'peakmaps_admin_list_filters', $f, $get );
            // Sortering: orderby er DB-kolonnen (kvitelista i PeakMaps_Database::query), order = asc/desc.
            // The allow-list is filterable, so — as in PeakMaps_Database::query() — scrub it
            // down to plain identifiers before it can decide what reaches ORDER BY.
            $allowed_orderby = apply_filters( 'peakmaps_admin_sortable_keys', array( 'name','hoyde_m','lengde_m','stigning_m','kommune','fylke','besokt','slug','downloads','synlig' ) );
            $allowed_orderby = array_filter( (array) $allowed_orderby, static function( $col ) {
                return is_string( $col ) && preg_match( '/^[A-Za-z0-9_]+$/', $col );
            } );
            $ob = sanitize_key( $get['orderby'] ?? 'hoyde_m' );
            $f['sorter']  = in_array( $ob, $allowed_orderby, true ) ? $ob : 'hoyde_m';
            $f['retning'] = ( strtolower( sanitize_key( $get['order'] ?? 'desc' ) ) === 'asc' ) ? 'asc' : 'desc';
            // Synlig-filter: ja = bare synlige (1), nei = bare skjulte (0), tom = alle
            $syn_ui = sanitize_text_field( $get['synlig'] ?? '' );
            $f['synlig_ui'] = $syn_ui;
            $f['synlig']    = ( $syn_ui === 'ja' ) ? 1 : ( ( $syn_ui === 'nei' ) ? 0 : 'all' );
            global $wpdb;
            $html = $this->render_peak_table( $f );
            if ( $wpdb->last_error ) {
                $html .= '<p style="color:#c00;font-size:12px">DB: ' . esc_html( $wpdb->last_error ) . '</p>';
            }
            wp_send_json_success( $html );
        } catch ( \Throwable $e ) {
            wp_send_json_error( $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' );
        }
    }

    public function ajax_toggle_synlig() {
        check_ajax_referer( 'peakmaps_admin', '_wpnonce' );
        if ( ! current_user_can('manage_options') ) { wp_send_json_error(__('No access','peakmaps')); }
        $id = absint( wp_unslash( $_POST['id'] ?? 0 ) );
        if ( ! $id ) { wp_send_json_error(__('Invalid ID','peakmaps')); }
        wp_send_json_success( array('synlig' => PeakMaps_Database::toggle_synlig($id)) );
    }

    public function ajax_get_peak() {
        check_ajax_referer( 'peakmaps_admin', '_wpnonce' );
        if ( ! current_user_can('manage_options') ) { wp_send_json_error(__('No access','peakmaps')); }
        $peak = PeakMaps_Database::get_peak( absint( wp_unslash( $_GET['id'] ?? 0 ) ) );
        if ( $peak ) { $peak['gpx_warning'] = self::gpx_warning( $peak ); }
        $peak ? wp_send_json_success($peak) : wp_send_json_error(__('Peak not found','peakmaps'));
    }

    public function ajax_save_peak() {
        check_ajax_referer( 'peakmaps_admin', '_wpnonce' );
        if ( ! current_user_can('manage_options') ) { wp_send_json_error(__('No access','peakmaps')); }
        // Sanitize the whole request array once, up front, and read only from this copy
        // below — nothing here (nor any add-on hooked into peakmaps_peak_save_data) ever
        // touches the raw superglobal. Each value is still additionally passed through the
        // sanitizer appropriate to its own context (URLs via esc_url_raw, IDs via absint,
        // the slug via our own slug sanitizer, etc.) on top of that baseline.
        $post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );

        $id   = absint( $post['id'] ?? 0 );
        $name = sanitize_text_field( $post['name'] ?? '' );
        $slug = PeakMaps_Database::sanitize_slug( $post['slug'] ?? '' );
        if ( ! $name ) { wp_send_json_error(__('Name is required','peakmaps')); }
        if ( ! $slug ) { wp_send_json_error(__('Slug is required','peakmaps')); }

        global $wpdb;
        // Deliberately not cached, since it must reflect the current, live set of slugs.
        // The table name is bound through the %i identifier placeholder.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API to query it through.
        if ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE slug = %s AND id != %d LIMIT 1', PeakMaps_Database::table(), $slug, $id ) ) ) {
            wp_send_json_error('Slugen «' . esc_html($slug) . '» er allerede i bruk.');
        }
        $data = array(
            'name'=>$name, 'slug'=>$slug,
            'link_url'    => esc_url_raw(          $post['link_url']    ?? ''),
            'position'    => sanitize_text_field(  $post['position']    ?? ''),
            'gpx_url'     => esc_url_raw(          $post['gpx_url']     ?? ''),
            'hoyde_tekst' => sanitize_text_field(  $post['hoyde_tekst'] ?? ''),
            'kommune'     => sanitize_text_field(  $post['kommune']     ?? ''),
            'fylke'       => sanitize_text_field(  $post['fylke']       ?? ''),
            'besokt'      => sanitize_text_field(  $post['besokt']      ?? ''),
            'synlig'      => absint(               $post['synlig']      ?? 1),
            // Vis markør når sporet tegnes. Umerket avkrysningsboks sender ingenting, så
            // fraværet av feltet betyr «av». Standard på (1) ved innsending uten feltet håndteres
            // i skjemaet, som alltid sender verdien når skjemaet er i bruk.
            'vis_markor'  => ! empty( $post['vis_markor'] ) ? 1 : 0,
        );
        // Utvidelsespunkt for PeakMaps Pro: legg til ekstra felt (ex1–ex5 o.l.) i lagringsdataene.
        // $post is already fully sanitized (see above), so a consuming add-on never receives
        // raw request data here. Nonce for this whole save action is verified at the top of
        // this method before any of this runs.
        $data = apply_filters( 'peakmaps_peak_save_data', $data, $post, $id );
        if ( $id ) {
            PeakMaps_Database::update_peak( $id, $data );
            if ( $wpdb->last_error ) {
                wp_send_json_error( __('DB error: ','peakmaps') . $wpdb->last_error );
            }
        } else {
            $id = PeakMaps_Database::insert_peak( $data );
            if ( ! $id ) {
                wp_send_json_error( __('Could not save','peakmaps') . ( $wpdb->last_error ? ': ' . $wpdb->last_error : '' ) );
            }
        }
        // Length, ascent and how close the track comes to the peak — worked out from the GPX
        // file now (only if the GPX link or position changed since last time).
        PeakMaps_Gpx_Stats::update_peak( $id );
        $row  = PeakMaps_Database::get_peak( $id );
        $warn = $row ? self::gpx_warning( $row ) : '';
        wp_send_json_success( array(
            'id'      => $id,
            /* translators: 1: peak name, 2: the warning about its GPX file */
            'warning' => $warn ? sprintf( __( '%1$s: %2$s', 'peakmaps' ), $name, $warn ) : '',
        ) );
    }

    public function ajax_delete_peak() {
        check_ajax_referer( 'peakmaps_admin', '_wpnonce' );
        if ( ! current_user_can('manage_options') ) { wp_send_json_error(__('No access','peakmaps')); }
        PeakMaps_Database::delete_peak( absint( wp_unslash( $_POST['id'] ?? 0 ) ) );
        wp_send_json_success();
    }
    /** Masseoppdatering — slett, set kommune eller set fylke for flere topper. */
    public function ajax_bulk_action() {
        check_ajax_referer( 'peakmaps_admin', '_wpnonce' );
        if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( __('No access','peakmaps') ); }

        $action   = sanitize_key( wp_unslash( $_POST['bulk_action'] ?? '' ) );

        // This payload is a JSON array of peak IDs. json_decode() parses JSON syntax but
        // does NOT sanitize anything, so it is never given raw request data here:
        //   1. The string is sanitized with sanitize_text_field() BEFORE being decoded.
        //   2. It must then decode to an array (anything else is discarded outright).
        //   3. Every element is finally cast with absint(), so only positive integers
        //      survive — which is all this handler ever uses.
        $ids_json = sanitize_text_field( wp_unslash( $_POST['ids_json'] ?? '[]' ) );
        $ids_raw  = json_decode( $ids_json, true );
        $ids      = is_array( $ids_raw ) ? array_values( array_filter( array_map( 'absint', $ids_raw ) ) ) : array();
        $value    = sanitize_text_field( wp_unslash( $_POST['value'] ?? '' ) );

        if ( empty( $ids ) ) { wp_send_json_error( __('No peaks selected', 'peakmaps') ); }

        global $wpdb;
        $t    = PeakMaps_Database::table();
        $done = 0;

        if ( $action === 'delete' ) {
            foreach ( $ids as $id ) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->delete() is the WP-core-recommended way to delete from our own custom table; there is no WP API for a table outside WordPress's own schema, and deletes are never cached.
                $done += (int) $wpdb->delete( $t, array( 'id' => $id ), array( '%d' ) );
            }

        } elseif ( $action === 'set_kommune' ) {
            foreach ( $ids as $id ) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->update() is the WP-core-recommended way to update our own custom table; there is no WP API for a table outside WordPress's own schema, and updates are never cached.
                $done += (int) $wpdb->update( $t, array( 'kommune' => $value ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
            }

        } elseif ( $action === 'set_fylke' ) {
            foreach ( $ids as $id ) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->update() is the WP-core-recommended way to update our own custom table; there is no WP API for a table outside WordPress's own schema, and updates are never cached.
                $done += (int) $wpdb->update( $t, array( 'fylke' => $value ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
            }

        } elseif ( $action === 'copy' ) {
            $done = PeakMaps_Database::duplicate_peaks( $ids );

        } elseif ( $action === 'recalc' ) {
            // Clear the fingerprint; the list page then recomputes these in the background.
            foreach ( $ids as $id ) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->update() is the WP-core-recommended way to update our own custom table; there is no WP API for it, and updates are never cached.
                $done += (int) $wpdb->update( $t, array( 'gpx_stats_key' => '' ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
            }

        } else {
            // Utvidelsespunkt for PeakMaps Pro: håndter ekstra bulk-handlinger (f.eks. set_ex1..set_ex5).
            // Returner noe annet enn null for å markere at handlingen ble håndtert.
            $pro_done = apply_filters( 'peakmaps_bulk_action_handle', null, $action, $ids, $value );
            if ( null === $pro_done ) {
                wp_send_json_error( __('Unknown action: ','peakmaps') . $action );
            }
            $done = $pro_done;
        }

        if ( $wpdb->last_error ) {
            wp_send_json_error( __('DB error: ','peakmaps') . $wpdb->last_error );
        }
        if ( method_exists( 'PeakMaps_Database', 'clear_caches' ) ) { PeakMaps_Database::clear_caches(); }
        wp_send_json_success( array( 'done' => $done, 'action' => $action ) );
    }


    /**
     * What the server actually got when it tried to read a GPX file (stored by
     * PeakMaps_Gpx_Stats as a short machine-readable note), as a sentence for the warning.
     */
    private static function gpx_note_text( $note ) {
        if ( '' === $note ) { return ''; }
        $parts = explode( '|', $note, 2 );
        $how   = $parts[0];
        $head  = isset( $parts[1] ) ? $parts[1] : '';
        $what  = '';
        if ( 'disk' === $how ) {
            $what = __( 'The file was read from this site\'s own folder.', 'peakmaps' );
        } elseif ( 'disk-missing' === $how ) {
            $what = __( 'The file is not in the uploads folder.', 'peakmaps' );
        } elseif ( 0 === strpos( $how, 'http-error:' ) ) {
            /* translators: %s: error message from the HTTP request */
            $what = sprintf( __( 'The server could not reach it: %s', 'peakmaps' ), substr( $how, 11 ) );
        } elseif ( preg_match( '/^http:(\d+):(.*)$/', $how, $m ) ) {
            /* translators: 1: HTTP status code, 2: content type, e.g. "text/html" */
            $what = sprintf( __( 'The server got HTTP %1$s (%2$s).', 'peakmaps' ), $m[1], '' !== $m[2] ? $m[2] : '?' );
            if ( false !== stripos( $m[2], 'html' ) ) {
                $what .= ' ' . __( 'That is a web page, not the file — often a security check or bot protection at the web host.', 'peakmaps' );
            }
        }
        if ( '' !== $head ) {
            /* translators: %s: the first characters of what was received */
            $what .= ' ' . sprintf( __( 'It begins: “%s”', 'peakmaps' ), $head );
        }
        return trim( $what );
    }

    /**
     * Works through peaks whose stored length/ascent are missing or out of date (new
     * peaks, CSV imports, edited GPX links), a few at a time. Called repeatedly by the
     * peaks list page until nothing is left.
     */
    public function ajax_gpx_stats_batch() {
        check_ajax_referer( 'peakmaps_admin', '_wpnonce' );
        if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( __('No access','peakmaps') ); }
        $start = microtime( true );
        $done  = 0;
        foreach ( PeakMaps_Gpx_Stats::pending_ids( 5 ) as $id ) {
            PeakMaps_Gpx_Stats::update_peak( $id, true );
            $done++;
            if ( microtime( true ) - $start > 8 ) { break; } // keep each request short
        }
        if ( $done ) { PeakMaps_Database::clear_caches(); }
        $left = PeakMaps_Gpx_Stats::pending_count();
        wp_send_json_success( array(
            'done'      => $done,
            'remaining' => $left,
            'message'   => $left
                /* translators: %d: number of peaks still waiting */
                ? sprintf( __( 'Working out length and ascent from the GPX files… (%d left)', 'peakmaps' ), $left )
                : '',
        ) );
    }

    /**
     * A short warning about a peak's GPX file, or '' when there is nothing to warn about:
     * the file couldn't be read, or the track never comes near the peak (usually the wrong
     * file, or a wrong position). Peaks whose marker is switched off are tracks that aren't
     * really a summit, so the distance isn't checked for them.
     */
    public static function gpx_warning( $row ) {
        if ( empty( $row['gpx_url'] ) || empty( $row['gpx_stats_key'] ) ) { return ''; }
        $status = (int) ( $row['gpx_status'] ?? 0 );
        $detail = self::gpx_note_text( (string) ( $row['gpx_stats_note'] ?? '' ) );
        if ( PeakMaps_Gpx_Stats::FETCH_FAIL === $status ) {
            return trim( __( 'The GPX file could not be downloaded. Check the link.', 'peakmaps' ) . ' ' . $detail );
        }
        if ( PeakMaps_Gpx_Stats::NOT_GPX === $status ) {
            return trim( __( 'The link does not point to a readable GPX file.', 'peakmaps' ) . ' ' . $detail );
        }
        $far = isset( $row['spor_avstand_m'] ) && null !== $row['spor_avstand_m'] ? (float) $row['spor_avstand_m'] : null;
        $marker = ! isset( $row['vis_markor'] ) || (int) $row['vis_markor'];
        if ( $marker && null !== $far && $far > PeakMaps_Gpx_Stats::far_threshold() ) {
            /* translators: %s: distance, e.g. "1.3 km" or "420 m" */
            return sprintf( __( 'The track never comes closer to the peak than %s. Check that the right GPX file and position are set.', 'peakmaps' ), PeakMaps_Gpx_Stats::fmt_distance( $far ) );
        }
        return '';
    }
}

new PeakMaps_Peaks_Admin();
