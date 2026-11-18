<?php
/**
 * PeakMaps — [peakmaps_table]-shortcode.
 * Viser ei filtrert og sortert oversikt over topper fra plugin-databasen.
 *
 * Bruk:
 *   [peakmaps_table]
 *   [peakmaps_table municipality="Bergen"]
 *   [peakmaps_table municipality="Bergen,Voss" min_elevation="1000"]
 *   [peakmaps_table county="Vestland" sort="name" order="asc"]
 *   [peakmaps_table columns="name,elevation,municipality,gpx" limit="50"]
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class PeakMaps_Peaks_Shortcode {

    private static $instance_count = 0;

    public function __construct() {
        add_shortcode( 'peakmaps_table', array( $this, 'display' ) );
        add_action( 'wp_ajax_peakmaps_list_peaks',        array( $this, 'ajax_list' ) );
        add_action( 'wp_ajax_nopriv_peakmaps_list_peaks', array( $this, 'ajax_list' ) );
        add_action( 'rest_api_init', array( $this, 'register_rest_route' ) );
    }

    /**
     * Same as ajax_list(), but served through the REST API instead of admin-ajax.php.
     * admin-ajax.php runs the full 'admin_init' hook on every request — including
     * plain frontend visitors filtering/sorting this table — and on a site with many
     * active plugins, whatever ANY of them do on 'admin_init' (a remote license
     * check, analytics ping, etc.) adds that delay to every single filter/sort click,
     * even though none of it has anything to do with this table. The REST API has
     * its own, much lighter bootstrap that skips 'admin_init' entirely, which is why
     * this is the preferred path now — the admin-ajax handler above is kept only
     * as a fallback for any environment that blocks the REST API outright.
     */
    public function register_rest_route() {
        register_rest_route( 'peakmaps/v1', '/list-peaks', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'rest_list' ),
            'permission_callback' => '__return_true',
        ) );
        // A dedicated endpoint just for getting a fresh nonce, fetched by JS after the
        // page has loaded rather than baked into the page's own HTML. If a page cache
        // plugin caches this shortcode's markup, a nonce embedded directly in that HTML
        // goes stale the moment the cache is more than ~12–24h old (or was generated
        // under a different visitor's session) — since nonces are inherently tied to a
        // specific user/session/time window, not something a shared static cache can
        // represent correctly. This request itself is a REST call, not a full page
        // load, so it's naturally outside whatever the page cache covers.
        register_rest_route( 'peakmaps/v1', '/nonce', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'rest_nonce' ),
            'permission_callback' => '__return_true',
        ) );
    }

    public function rest_nonce() {
        return rest_ensure_response( array(
            'list_nonce' => wp_create_nonce( 'peakmaps_list_peaks' ),
            'rest_nonce' => wp_create_nonce( 'wp_rest' ),
        ) );
    }

    public function rest_list( $request ) {
        // Sent as "pm_nonce", not "_wpnonce": on a REST route WordPress core reads a
        // "_wpnonce" parameter as ITS OWN 'wp_rest' cookie nonce and rejects the whole
        // request ("Cookie check failed") before this callback ever runs — so this REST
        // path always failed and every table refresh fell back to admin-ajax.
        $nonce = (string) ( $request->get_param( 'pm_nonce' ) ?? '' );
        if ( ! wp_verify_nonce( $nonce, 'peakmaps_list_peaks' ) ) {
            return new WP_Error( 'invalid_nonce', __( 'Security check failed — please reload the page.', 'peakmaps' ), array( 'status' => 403 ) );
        }
        // Sanitize up front, exactly as ajax_list() does, so build_table_response() and any
        // add-on hooking peakmaps_table_filters inside it only ever see sanitized values.
        $html = $this->build_table_response(
            map_deep( $request->get_params(), 'sanitize_text_field' )
        );
        return rest_ensure_response( array( 'success' => true, 'data' => $html ) );
    }

    /**
     * Tilgjengelege kolonner og deira visningsnavn.
     */
    private function column_labels() {
        return apply_filters( 'peakmaps_table_column_labels', array(
            'name'       => __('Name','peakmaps'),
            'hoyde'      => __('Height','peakmaps'),
            'hoyde_m'    => __('Height (m)','peakmaps'),
            'lengde'     => __('Length','peakmaps'),
            'stigning'   => __('Ascent','peakmaps'),
            'kommune'    => __('Municipality','peakmaps'),
            'fylke'      => __('County','peakmaps'),
            'besokt'     => __('Visited','peakmaps'),
            'id'         => 'ID',
            'posisjon'   => __('Position','peakmaps'),
            'gpx'        => __('GPX track','peakmaps'),
            'lenke'      => __('Read more','peakmaps'),
        ) );
    }

    public function display( $atts ) {
        $atts = (array) $atts;

        // Lets an add-on (e.g. PeakMaps Pro, for its own custom-field attributes) rename
        // its own custom attribute names to whatever attribute keys it registers below,
        // before shortcode_atts() applies defaults.
        $atts = apply_filters( 'peakmaps_table_atts_raw', $atts );

        // Lets an add-on (e.g. PeakMaps Pro, for its own custom fields) register its own
        // shortcode attributes without this free plugin needing to know about them —
        // same pattern as peakmaps_topper_block_attributes for the Gutenberg block.
        $atts_defaults = apply_filters( 'peakmaps_table_atts_defaults', array(
            'municipality'  => '',          // filter: en eller flere, kommaseparert
            'county'        => '',          // filter: ett fylke
            'min_elevation' => '',          // filter: nedre høydegrense (m)
            'max_elevation' => '',          // filter: øvre høydegrense (m)
            'min_length'    => '',          // filter: korteste tur (km), fra lagret sporlengde
            'max_length'    => '',          // filter: lengste tur (km)
            'search'        => '',          // filter: søk i navn
            'visited'       => '',          // filter: 'ja' = bare besøkte, 'nei' = bare ikke-besøkte
            'columns'       => 'name,hoyde,kommune,fylke,besokt,gpx', // hvilke kolonner vises. 'lenke' ("Read more") er IKKE med som standard: navnekolonnen lenker allerede til samme URL, så den ville bare duplisert lenken. Legg den til eksplisitt om ønskelig.
            'sort'          => 'hoyde_m',   // name|hoyde_m|kommune|fylke
            'order'         => 'desc',      // asc|desc
            'limit'         => 100,         // maks rader
            'class'         => '',          // ekstra CSS-klasse på tabellen
            'filters'       => '', // hvilke enkeltfelt som vises i filterraden — tomt = ingen (må angis eksplisitt)
            'row_numbers'   => '',          // 'yes'/'ja' = vis fortløpende radnummer helt til venstre
        ) );
        $atts = shortcode_atts( $atts_defaults, $atts, 'peakmaps_table' );

        // Interne nøkler (brukt i resten av denne klassen, PeakMaps_Database o.l.) er
        // norske og matcher databasekolonnenavnene — oversett de offentlige engelske
        // attributtene til dem her, én gang.
        $atts['kommune']   = $atts['municipality'];
        $atts['fylke']     = $atts['county'];
        $atts['min_hoyde'] = $atts['min_elevation'];
        $atts['max_hoyde'] = $atts['max_elevation'];
        $atts['min_lengde'] = $atts['min_length'];
        $atts['max_lengde'] = $atts['max_length'];
        $atts['sok']       = $atts['search'];
        $atts['besokt']    = $atts['visited'];
        $atts['kolonner']  = $atts['columns'];
        $atts['sorter']    = $atts['sort'];
        $atts['retning']   = $atts['order'];
        $atts['grense']    = $atts['limit'];
        $atts['klasse']    = $atts['class'];
        $atts['filtre']    = $atts['filters'];
        $atts['radnr']     = $atts['row_numbers'];

        // Vis fortløpende radnummer helt til venstre? (default av)
        $radnr = in_array( strtolower( trim( (string) $atts['radnr'] ) ), array( '1', 'yes', 'ja', 'true', 'on' ), true );

        // English value tokens -> internal tokens
        $yn = function ( $v ) {
            $v = strtolower( trim( (string) $v ) );
            if ( $v === 'yes' ) { return 'ja'; }
            if ( $v === 'no' )  { return 'nei'; }
            return $v;
        };
        $atts['besokt']     = $yn( $atts['besokt'] );
        $sort_alias = array( 'elevation' => 'hoyde_m', 'height' => 'hoyde_m', 'municipality' => 'kommune', 'county' => 'fylke', 'visited' => 'besokt', 'length' => 'lengde_m', 'ascent' => 'stigning_m' );
        $sk = strtolower( trim( (string) $atts['sorter'] ) );
        if ( isset( $sort_alias[ $sk ] ) ) { $atts['sorter'] = $sort_alias[ $sk ]; }

        self::$instance_count++;
        $id = 'nu-topper-' . self::$instance_count;

        // Sanitér filterverdier fra shortcode
        $filters = array(
            'kommune'    => sanitize_text_field( $atts['kommune'] ),
            'fylke'      => sanitize_text_field( $atts['fylke'] ),
            'min_hoyde'  => $atts['min_hoyde'] !== '' ? floatval( $atts['min_hoyde'] ) : '',
            'max_hoyde'  => $atts['max_hoyde'] !== '' ? floatval( $atts['max_hoyde'] ) : '',
            // Length filters are given in km (attribute and filter row) and stored in metres.
            'min_lengde' => self::km_to_m( $atts['min_lengde'] ),
            'max_lengde' => self::km_to_m( $atts['max_lengde'] ),
            'sok'        => sanitize_text_field( $atts['sok'] ),
            'besokt'     => sanitize_text_field( $atts['besokt'] ),
            'synlig'     => ( PeakMaps_Database::setting( 'show_hidden_table', 'no' ) === 'yes' ) ? 'all' : 1,
            'sorter'     => $atts['sorter'],
            'retning'    => $atts['retning'],
            'grense'     => intval( $atts['grense'] ),
        );
        // Lets an add-on (e.g. PeakMaps Pro, for its own custom fields registered via
        // peakmaps_table_atts_defaults above) sanitize its own attribute(s) from $atts
        // and add the resulting filter value(s) here, without this free plugin knowing
        // their names.
        $filters = apply_filters( 'peakmaps_table_filters', $filters, $atts );

        $kolonner   = array_map( 'trim', explode( ',', $atts['kolonner'] ) );
        $col_alias  = array( 'elevation' => 'hoyde', 'height' => 'hoyde', 'municipality' => 'kommune', 'county' => 'fylke', 'visited' => 'besokt', 'link' => 'lenke', 'position' => 'posisjon', 'length' => 'lengde', 'ascent' => 'stigning' );
        $kolonner   = array_map( function ( $t ) use ( $col_alias ) { return isset( $col_alias[ $t ] ) ? $col_alias[ $t ] : $t; }, $kolonner );
        $klasse     = sanitize_html_class( $atts['klasse'] );

        // Hvilke enkeltfelt vises i filterraden. Tomt (standard) = ingen felt vises —
        // filtre må angis eksplisitt for at noe skal dukke opp i filterraden.
        $filtre_alias = array( 'search' => 'sok', 'municipality' => 'kommune', 'county' => 'fylke', 'height' => 'hoyde', 'elevation' => 'hoyde', 'length' => 'lengde' );
        // Lets an add-on register its own filtre-list aliases (e.g. a custom label that
        // should map to one of its own filter keys), the same way it registers its own
        // attributes and filter values above.
        $filtre_alias = apply_filters( 'peakmaps_table_filtre_alias', $filtre_alias );
        $vis_felt = array_map( 'trim', explode( ',', strtolower( (string) $atts['filtre'] ) ) );
        $vis_felt = array_map( function ( $t ) use ( $filtre_alias ) { return $filtre_alias[ $t ] ?? $t; }, $vis_felt );
        $vis_felt = array_flip( array_filter( $vis_felt ) );
        $show_field = function ( $key ) use ( $vis_felt ) { return isset( $vis_felt[ $key ] ); };

        // Hent data fra DB
        $rows  = PeakMaps_Database::query( $filters );
        $total = PeakMaps_Database::count( $filters );

        // Enqueue CSS
        $this->maybe_enqueue_css();

        ob_start();
        ?>
        <div id="<?php echo esc_attr( $id ); ?>" class="nu-topper-wrap">

        <?php
        // Bygg innholdet i filterraden i en egen buffer først. Hvis ingen enkeltfelt
        // faktisk skal vises (verken de innebygde eller Pro sine ex-felt via hooken),
        // hopper vi over hele skjema-elementet i stedet for å rendre en tom, synlig boks.
        ob_start();
        // Kommune-nedtrekkslista begrenses til fylket som faktisk er satt (enten via
        // shortcode-attributtet, eller det som er valgt i fylke-filteret akkurat nå) —
        // ellers ville den vist alle landets kommuner selv om resultatet er avgrenset
        // til ett fylke.
        $vis_only       = 1 === $filters['synlig'];   // hidden peaks not shown in this table
        $kommuner_liste = PeakMaps_Database::get_kommuner( $filters['fylke'], $vis_only );
        $fylker_liste   = PeakMaps_Database::get_fylker( $vis_only );
        ?>
                <?php if ( $show_field( 'kommune' ) && $kommuner_liste ) : ?>
                <label>
                    <?php esc_html_e('Municipality','peakmaps'); ?>
                    <select class="nu-f-kommune" data-nu-combobox>
                        <option value=""><?php esc_html_e('All','peakmaps'); ?></option>
                        <?php foreach ( $kommuner_liste as $k ) : ?>
                            <option value="<?php echo esc_attr( $k ); ?>"
                                <?php selected( $filters['kommune'], $k ); ?>>
                                <?php echo esc_html( $k ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php endif; ?>

                <?php if ( $show_field( 'fylke' ) && $fylker_liste ) : ?>
                <label>
                    <?php esc_html_e('County','peakmaps'); ?>
                    <select class="nu-f-fylke" data-nu-combobox>
                        <option value=""><?php esc_html_e('All','peakmaps'); ?></option>
                        <?php foreach ( $fylker_liste as $f ) : ?>
                            <option value="<?php echo esc_attr( $f ); ?>"
                                <?php selected( $filters['fylke'], $f ); ?>>
                                <?php echo esc_html( $f ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php endif; ?>

                <?php if ( $show_field( 'hoyde' ) ) : ?>
                <label>
                    <?php esc_html_e('Min. height','peakmaps'); ?>
                    <input type="number" class="nu-f-min" placeholder="<?php echo esc_attr__('e.g. 1000','peakmaps'); ?>"
                           value="<?php echo esc_attr( $filters['min_hoyde'] ); ?>" style="width:90px">
                </label>

                <label>
                    <?php esc_html_e('Max. height','peakmaps'); ?>
                    <input type="number" class="nu-f-max" placeholder="<?php echo esc_attr__('e.g. 2000','peakmaps'); ?>"
                           value="<?php echo esc_attr( $filters['max_hoyde'] ); ?>" style="width:90px">
                </label>
                <?php endif; ?>

                <?php if ( $show_field( 'lengde' ) ) : ?>
                <label>
                    <?php esc_html_e('Min. length (km)','peakmaps'); ?>
                    <input type="number" class="nu-f-lmin" min="0" step="0.5" placeholder="<?php echo esc_attr__('e.g. 5','peakmaps'); ?>"
                           value="<?php echo esc_attr( self::m_to_km( $filters['min_lengde'] ) ); ?>" style="width:80px">
                </label>

                <label>
                    <?php esc_html_e('Max. length (km)','peakmaps'); ?>
                    <input type="number" class="nu-f-lmax" min="0" step="0.5" placeholder="<?php echo esc_attr__('e.g. 10','peakmaps'); ?>"
                           value="<?php echo esc_attr( self::m_to_km( $filters['max_lengde'] ) ); ?>" style="width:80px">
                </label>
                <?php endif; ?>

                <?php if ( $show_field( 'sok' ) ) : ?>
                <label>
                    <?php esc_html_e('Search','peakmaps'); ?>
                    <input type="text" class="nu-f-sok" placeholder="<?php echo esc_attr__('Name…','peakmaps'); ?>"
                           value="<?php echo esc_attr( $filters['sok'] ); ?>" style="width:130px">
                </label>
                <?php endif; ?>
                <?php do_action( 'peakmaps_table_filter_row_extra', $filters, $id, $show_field ); ?>
        <?php
        $filter_fields_html = ob_get_clean();
        if ( trim( $filter_fields_html ) !== '' ) :
        ?>
        <form class="nu-topper-filter" onsubmit="return false">
            <div class="nu-filter-row">
                <?php echo $filter_fields_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- this is markup this plugin generated itself and captured from the output buffer above: every value it interpolates goes through esc_html()/esc_attr()/esc_js() at the point it is written. It is buffered only so that the wrapping filter row can be skipped entirely when no filter fields were rendered. (It may also contain output from the peakmaps_table_filter_row_extra action — that is a render hook, where a callback prints its own markup directly, exactly as WordPress core's own render actions work; it is not a filter whose return value this plugin echoes on trust.) ?>
            </div>

        </form>
        <?php endif; ?>

        <div class="nu-topper-table-wrap"
             data-id="<?php echo esc_attr( $id ); ?>"
             data-kolonner="<?php echo esc_attr( implode( ',', $kolonner ) ); ?>"
             data-sorter="<?php echo esc_attr( $atts['sorter'] ); ?>"
             data-retning="<?php echo esc_attr( $atts['retning'] ); ?>"
             data-grense="<?php echo esc_attr( $filters['grense'] ); ?>"
             data-grense0="<?php echo esc_attr( $filters['grense'] ); ?>"
             data-kommune="<?php echo esc_attr( $filters['kommune'] ); ?>"
             data-fylke="<?php echo esc_attr( $filters['fylke'] ); ?>"
             data-min="<?php echo esc_attr( $filters['min_hoyde'] ); ?>"
             data-max="<?php echo esc_attr( $filters['max_hoyde'] ); ?>"
             data-lmin="<?php echo esc_attr( self::m_to_km( $filters['min_lengde'] ) ); ?>"
             data-lmax="<?php echo esc_attr( self::m_to_km( $filters['max_lengde'] ) ); ?>"
             data-sok="<?php echo esc_attr( $filters['sok'] ); ?>"
             data-besokt="<?php echo esc_attr( $filters['besokt'] ); ?>"
             data-radnr="<?php echo $radnr ? '1' : '0'; ?>"
             <?php
             // Lets an add-on (e.g. PeakMaps Pro) add its own data-* attributes here for its
             // own filter values, read back by its own JS via peakmapsProTopperExtraParams
             // (see the inline script below). The filter takes and returns an ARRAY of
             // name => value — never a markup string — and peakmaps_build_attrs() escapes
             // every name and value at the point of output, so a callback cannot inject
             // attributes or markup of its own.
             echo peakmaps_build_attrs( apply_filters( 'peakmaps_table_data_attrs', array(), $filters, $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- peakmaps_build_attrs() escapes every attribute name (whitelist regex) and value (esc_attr) it returns; see its docblock in peakmaps.php.
             ?>
             data-nonce="<?php echo esc_attr( wp_create_nonce( 'peakmaps_list_peaks' ) ); ?>">

            <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_table() escapes every value it outputs internally (esc_html/esc_attr/esc_url throughout).
            echo $this->render_table( $rows, $total, $kolonner, $klasse, 0, intval( $atts['grense'] ), $radnr, $filters['sorter'], $filters['retning'], intval( $atts['grense'] ) ); ?>

        </div>
        </div>

        <?php
        // The script below serves every table on the page: added once, not once per table.
        static $script_added = false;
        if ( ! $script_added ) :
        $script_added = true;
        $nu_ajaxurl_js = esc_js( admin_url( 'admin-ajax.php' ) );
        $nu_resturl_js = esc_js( rest_url( 'peakmaps/v1/list-peaks' ) );
        $nu_nonceurl_js = esc_js( rest_url( 'peakmaps/v1/nonce' ) );
        wp_add_inline_script( 'peakmaps-topper-inline', "
        if (!window._nuHandlersAdded) {
            window._nuHandlersAdded = true;

            // Sorterbare kolonneoverskrifter
            document.addEventListener('click', function(e) {
                var th = e.target.closest('.nu-sortable');
                if (!th) return;
                var wrap = th.closest('.nu-topper-table-wrap');
                if (!wrap) return;
                var col     = th.dataset.sortCol;
                var current = wrap.dataset.sorter;
                var retning = wrap.dataset.retning || 'desc';
                wrap.dataset.sorter  = col;
                // A new column starts A–Å for text (name, municipality, county), highest first for
                // numbers and dates; a second click on the same column turns it round.
                var textCol = ['name', 'kommune', 'fylke'].indexOf(col) > -1;
                wrap.dataset.retning = current === col ? (retning === 'desc' ? 'asc' : 'desc') : (textCol ? 'asc' : 'desc');
                nuLoadPeaks(wrap, 0);
            });

            // Filterfeltene og sidetallene — bundet her (delegert, så de også virker etter at
            // tabellen er lastet inn på nytt) i stedet for som onchange/onclick i HTML-en.
            document.addEventListener('change', function(e) {
                var form = e.target && e.target.closest && e.target.closest('.nu-topper-filter');
                if (!form || e.target.classList.contains('nu-f-sok')) return;
                var w = form.closest('.nu-topper-wrap');
                if (w && w.id) nuTopperFilter(w.id);
            });
            document.addEventListener('input', function(e) {
                if (!e.target || !e.target.classList || !e.target.classList.contains('nu-f-sok')) return;
                var w = e.target.closest('.nu-topper-wrap');
                if (w && w.id) nuTopperFilter(w.id);
            });
            document.addEventListener('click', function(e) {
                var a = e.target && e.target.closest && e.target.closest('.nu-page-link');
                if (!a) return;
                e.preventDefault();
                var wrap = a.closest('.nu-topper-table-wrap');
                if (wrap) nuLoadPeaks(wrap, parseInt(a.getAttribute('data-offset'), 10) || 0);
            });

            // Endre antal topper per side
            document.addEventListener('change', function(e) {
                if (!e.target || !e.target.classList.contains('nu-per-page-sel')) return;
                var wrap = e.target.closest('.nu-topper-table-wrap');
                if (!wrap) return;
                wrap.dataset.grense = e.target.value;
                nuLoadPeaks(wrap, 0);
            });

            // Klikk på rad — åpne/lukk detaljrad
            document.addEventListener('click', function(e) {
                // Ikke utløs hvis klikk er på lenke/knapp
                if (e.target.closest('a, button')) return;
                var row = e.target.closest('.nu-data-row');
                if (!row) return;
                var detailId = row.dataset.detail;
                if (!detailId) return;
                var detail = document.getElementById(detailId);
                if (!detail && row.dataset.d) {
                    // Built at the first click from the row's data (see render_table()).
                    var tbl = row.closest('table'), labels = [], items = [];
                    try { labels = JSON.parse(tbl.dataset.dl || '[]'); items = JSON.parse(row.dataset.d); } catch (x) {}
                    detail = document.createElement('tr');
                    detail.className = 'nu-detail-row';
                    detail.id = detailId;
                    detail.style.display = 'none';
                    var td = document.createElement('td'), grid = document.createElement('div');
                    td.colSpan = 99;
                    grid.className = 'nu-detail-grid';
                    items.forEach(function(it) {
                        var dl = document.createElement('dl'), dt = document.createElement('dt'), dd = document.createElement('dd');
                        dl.className = 'nu-detail-item';
                        dt.textContent = labels[it[0]] || '';
                        dd.innerHTML = it[1];
                        dl.appendChild(dt); dl.appendChild(dd); grid.appendChild(dl);
                    });
                    td.appendChild(grid); detail.appendChild(td);
                    row.parentNode.insertBefore(detail, row.nextSibling);
                }
                if (!detail) return;
                var isOpen = detail.style.display === 'table-row';
                // Lukk alle opne detaljrader i same tabell
                var table = row.closest('table');
                if (table) {
                    table.querySelectorAll('.nu-detail-row').forEach(function(d) {
                        d.style.display = 'none';
                    });
                    table.querySelectorAll('.nu-data-row').forEach(function(r) {
                        r.classList.remove('nu-row-open');
                    });
                }
                if (!isOpen) {
                    // (The stylesheet hides detail rows; '' left it hidden, so a click never
                    // showed anything.)
                    detail.style.display = 'table-row';
                    row.classList.add('nu-row-open');
                }
            });
        }

        function nuTopperFilter(id) {
            // One timer per table: a shared one dropped a change made in one table when
            // another table's filter was changed within the delay.
            window._nuFilterTimers = window._nuFilterTimers || {};
            clearTimeout(window._nuFilterTimers[id]);
            window._nuFilterTimers[id] = setTimeout(function(){
                var wrap = document.querySelector('#'+id+' .nu-topper-table-wrap');
                var form = document.querySelector('#'+id+' .nu-topper-filter');
                if (form) {
                    var fKom = form.querySelector('.nu-f-kommune');
                    var fFyl = form.querySelector('.nu-f-fylke');
                    var fMin = form.querySelector('.nu-f-min');
                    var fMax = form.querySelector('.nu-f-max');
                    var fSok = form.querySelector('.nu-f-sok');
                    var fLmin = form.querySelector('.nu-f-lmin');
                    var fLmax = form.querySelector('.nu-f-lmax');
                    if (fLmin) wrap.dataset.lmin    = fLmin.value;
                    if (fLmax) wrap.dataset.lmax    = fLmax.value;
                    if (fKom) wrap.dataset.kommune = fKom.value;
                    if (fFyl) wrap.dataset.fylke    = fFyl.value;
                    if (fMin) wrap.dataset.min      = fMin.value;
                    if (fMax) wrap.dataset.max      = fMax.value;
                    if (fSok) wrap.dataset.sok      = fSok.value;

                }
                nuLoadPeaks(wrap, 0);
            }, 350);
        }

        function nuLoadPeaks(wrap, offset) {
            // The table is public data, so it is always fetched as an anonymous visitor
            // (credentials: 'omit' — no login cookie sent): the fresh nonce comes from the
            // nonce endpoint in that same anonymous context, so it always matches. A nonce
            // baked into the page's HTML goes stale under a page cache; and when the visitor
            // was logged in, a nonce fetched anonymously but used WITH the login cookie was
            // rejected (REST 'Cookie check failed', admin-ajax -1) — so filters, sorting and
            // paging did nothing for logged-in visitors.
            if (window._nuNonces) { nuLoadPeaksWithNonces(wrap, offset, window._nuNonces); return; }
            wrap.style.opacity = '0.5';
            fetch('{$nu_nonceurl_js}', { credentials: 'omit' })
                .then(function(r) { if (!r.ok) throw r; return r.json(); })
                .then(function(n) { window._nuNonces = n; nuLoadPeaksWithNonces(wrap, offset, n); })
                .catch(function() {
                    // Couldn't reach the nonce endpoint at all — fall back to whatever was
                    // baked into the page's own HTML rather than not loading anything.
                    nuLoadPeaksWithNonces(wrap, offset, { list_nonce: wrap.dataset.nonce, rest_nonce: '' });
                });
        }

        function nuLoadPeaksWithNonces(wrap, offset, nonces) {
            wrap.style.opacity = '0.5';
            var params = {
                    kommune:   wrap.dataset.kommune || '',
                    fylke:     wrap.dataset.fylke   || '',
                    min_hoyde: wrap.dataset.min     || '',
                    max_hoyde: wrap.dataset.max     || '',
                    min_lengde: wrap.dataset.lmin   || '',
                    max_lengde: wrap.dataset.lmax   || '',
                    sok:       wrap.dataset.sok     || '',
                    besokt:    wrap.dataset.besokt  || '',
                    sorter:    wrap.dataset.sorter  || 'hoyde_m',
                    retning:   wrap.dataset.retning || 'desc',
                    grense:    wrap.dataset.grense  || 100,
                    grense0:   wrap.dataset.grense0 || '',
                    kolonner:  wrap.dataset.kolonner|| '',
                    offset:    offset,
                    radnr:     wrap.dataset.radnr  || '0',
                    klasse:    '',
                    _wpnonce:  nonces.list_nonce,
                };
            // Lets an add-on's own JS (e.g. PeakMaps Pro, reading the data-* attributes it
            // added itself via the peakmaps_table_data_attrs PHP filter above) contribute
            // its own extra request params, without this free plugin knowing their names.
            if (window.peakmapsProTopperExtraParams) {
                Object.assign(params, window.peakmapsProTopperExtraParams(wrap));
            }
            function done(r) {
                wrap.style.opacity = '1';
                if (!r || !r.success) return;
                wrap.innerHTML = r.data;
                // Paging from the bottom of a long table left the visitor at the bottom of the
                // new page: bring the table's top back into view when it has scrolled out.
                var top = wrap.getBoundingClientRect().top;
                if (top < 0) wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            function get(url, extra) {
                var q = new URLSearchParams(Object.assign({}, extra || {}, params)).toString();
                return fetch(url + (url.indexOf('?') > -1 ? '&' : '?') + q, { credentials: 'omit' })
                    .then(function(r) { if (!r.ok) throw r; return r.json(); });
            }
            function viaAjax() {
                get('{$nu_ajaxurl_js}', { action: 'peakmaps_list_peaks' }).then(done).catch(function() { wrap.style.opacity = '1'; });
            }
            // Some hosts/security plugins block third-party REST routes (their own
            // core REST routes still work fine, so this only shows up here) — once
            // that happens once, remember it for the rest of this page view instead
            // of paying for a failed REST attempt before every single fallback call.
            if (window._nuRestBlocked) { viaAjax(); return; }
            var restParams = Object.assign({}, params, { pm_nonce: params._wpnonce });
            delete restParams._wpnonce;
            fetch('{$nu_resturl_js}' + ('{$nu_resturl_js}'.indexOf('?') > -1 ? '&' : '?') + new URLSearchParams(restParams).toString(), { credentials: 'omit' })
                .then(function(r) { if (!r.ok) throw r; return r.json(); })
                .then(done).catch(function() { window._nuRestBlocked = true; viaAjax(); });
        }
        " );
        endif;
        return ob_get_clean();
    }

    /** Rendrer selve tabellen som HTML. */
    public function render_table( $rows, $total, $kolonner, $klasse = '', $offset = 0, $grense = 100, $radnr = false, $sorter = 'hoyde_m', $retning = 'desc', $grense0 = 0 ) {
        $labels = $this->column_labels();

        if ( ! $rows ) {
            return '<p class="nu-ingen-topper">' . esc_html__('No peaks found with these filters.','peakmaps') . '</p>';
        }

        // Karta kolonner til DB-feltnavn for sortering
        $sortable_cols = array(
            'name'    => 'name',
            'hoyde'   => 'hoyde_m',
            'hoyde_m' => 'hoyde_m',
            'kommune' => 'kommune',
            'fylke'   => 'fylke',
            'besokt'  => 'besokt',
            'lengde'  => 'lengde_m',
            'stigning'=> 'stigning_m',
        );

        $cls      = 'nu-topper-table' . ( $klasse ? ' ' . esc_attr( $klasse ) : '' );
        // (These used to read an undefined $filters, so the arrow on the sorted column
        // always sat on Height, whatever the table was actually sorted by.)
        $current_sorter  = $sorter;
        $current_retning = 'asc' === strtolower( (string) $retning ) ? 'asc' : 'desc';
        // Bare vis "Viser X–Y av Z" når det faktisk er flere sider — ellers er den
        // redundant (man ser jo allerede alle toppene rett under).
        $html = '';
        if ( $total > $grense ) {
            /* translators: %1$s: first result number shown, %2$s: last result number shown, %3$d: total number of peaks */
            $html .= '<p class="nu-topper-count">' . sprintf( esc_html__('Showing %1$s–%2$s of %3$d peaks','peakmaps'), ( $offset + 1 ), min( $offset + count( $rows ), $total ), $total ) . '</p>';
        }
        $html .= '<div class="nu-table-scroll"><table class="' . $cls . '"><thead><tr>';
        if ( $radnr ) { $html .= '<th class="nu-radnr-col" scope="col">#</th>'; }

        foreach ( $kolonner as $col ) {
            $label = esc_html( $labels[ $col ] ?? $col );
            if ( isset( $sortable_cols[ $col ] ) ) {
                $sort_field = $sortable_cols[ $col ];
                $is_active  = ( $current_sorter === $sort_field );
                $th_class   = 'nu-sortable' . ( $is_active ? ( $current_retning === 'asc' ? ' nu-sort-asc' : ' nu-sort-desc' ) : '' );
                $html .= '<th class="' . $th_class . '" data-sort-col="' . esc_attr( $sort_field ) . '">' . $label . '</th>';
            } else {
                $html .= '<th>' . $label . '</th>';
            }
        }
        $html .= '</tr></thead><tbody>';

        // The detail shown when a row is clicked is built in the browser at the click, from
        // the row's data-d (its filled-in fields, as [label number, cell HTML]) and the
        // table's data-dl (the labels, once) — not sent as a hidden row per peak, which made
        // the page about twice as large.
        // (Each table its own detail ids — several tables on one page used to share them,
        // so a click in one could open a row in another — random, as a table reloaded on
        // its own must not take the ids of another one on the page.)
        $tid        = (string) wp_rand( 100000, 999999 );
        $all_cols   = array_keys( $this->column_labels() );
        $det_labels = array();
        foreach ( $all_cols as $dcol ) { $det_labels[] = (string) ( $labels[ $dcol ] ?? $dcol ); }
        $html = str_replace( '<table class="' . $cls . '">', '<table class="' . $cls . '" data-dl="' . esc_attr( wp_json_encode( $det_labels ) ) . '">', $html );
        foreach ( $rows as $i => $r ) {
            $stripe = $i % 2 === 0 ? '' : ' nu-row-odd';
            $det    = array();
            foreach ( $all_cols as $k => $dcol ) {
                $val = $this->render_cell( $dcol, $r );
                if ( $val && $val !== '–' ) { $det[] = array( $k, $val ); }
            }
            $html .= '<tr class="nu-data-row' . $stripe . '" data-detail="nu-det-' . $tid . '-' . $i . '" data-d="' . esc_attr( wp_json_encode( $det ) ) . '">';
            if ( $radnr ) { $html .= '<td class="nu-radnr-col">' . ( $offset + $i + 1 ) . '</td>'; }
            foreach ( $kolonner as $col ) {
                $label = esc_attr( $labels[ $col ] ?? $col );
                $html .= '<td data-label="' . $label . '">' . $this->render_cell( $col, $r ) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';

        // Paginering — vis alltid per-side-velgeren; sidenavigasjon bare når det trengs
        $has_pages = ( $total > $grense );
        $html .= '<nav class="nu-pagination" aria-label="' . esc_attr__('Page navigation','peakmaps') . '">';
        if ( $has_pages ) {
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

            // Legg inn ellipsis-markører
            $pages_with_ellipsis = array();
            $prev = 0;
            foreach ( $pages as $p ) {
                if ( $prev && $p - $prev > 1 ) {
                    $pages_with_ellipsis[] = '…';
                }
                $pages_with_ellipsis[] = $p;
                $prev = $p;
            }

            $html .= '<ul class="nu-page-list">';

            // Forrige
            if ( $current_page > 1 ) {
                $prev_off = ( $current_page - 2 ) * $grense;
                $html .= '<li><a class="nu-page-btn nu-page-arrow nu-page-link" href="#" data-offset="' . intval( $prev_off ) . '" '
                       . 'aria-label="' . esc_attr__('Previous page','peakmaps') . '"><span aria-hidden="true">&lsaquo;</span></a></li>';
            } else {
                $html .= '<li><span class="nu-page-btn nu-page-arrow nu-page-disabled" aria-disabled="true">&lsaquo;</span></li>';
            }

            // Sidenummer
            foreach ( $pages_with_ellipsis as $item ) {
                if ( $item === '…' ) {
                    $html .= '<li><span class="nu-page-ellipsis">…</span></li>';
                } elseif ( $item === $current_page ) {
                    $html .= '<li><span class="nu-page-btn nu-page-current" aria-current="page">' . esc_html( $item ) . '</span></li>';
                } else {
                    $page_off = ( $item - 1 ) * $grense;
                    $html .= '<li><a class="nu-page-btn nu-page-link" href="#" data-offset="' . intval( $page_off ) . '" '
                           /* translators: %d: page number */
                           . 'aria-label="' . esc_attr( sprintf( __('Page %d','peakmaps'), $item ) ) . '">' . esc_html( $item ) . '</a></li>';
                }
            }

            // Neste
            if ( $current_page < $total_pages ) {
                $next_off = $current_page * $grense;
                $html .= '<li><a class="nu-page-btn nu-page-arrow nu-page-link" href="#" data-offset="' . intval( $next_off ) . '" '
                       . 'aria-label="' . esc_attr__('Next page','peakmaps') . '">&rsaquo;</a></li>';
            } else {
                $html .= '<li><span class="nu-page-btn nu-page-arrow nu-page-disabled" aria-disabled="true">&rsaquo;</span></li>';
            }

            $html .= '</ul>';
        }

        // Topper per side-velger (høyrejustert) — kun synlig når det faktisk er
        // paginering å styre (dvs. flere elementer enn det som vises nå).
        // Also shown when the table would page at its own page size ($grense0, the shortcode's
        // limit) — picking "all" or a size above the total used to remove the selector, with
        // no way back short of reloading the page.
        $per_page_opts = array( 25, 50, 100, 200, 500, 9999 );
        if ( $grense > 0 && ! in_array( $grense, $per_page_opts, true ) ) {
            // A limit that isn't in the list (e.g. limit="150") — shown as itself, not as 25.
            $per_page_opts[] = $grense;
            sort( $per_page_opts );
        }
        if ( $has_pages || ( $grense0 > 0 && $total > $grense0 ) ) {
            $html .= '<div class="nu-per-page">'
                   . '<label style="font-size:12px;color:#888">'
                   . '<select class="nu-per-page-sel" aria-label="' . esc_attr__('Peaks per page','peakmaps') . '" style="height:32px;font-size:13px;border:1px solid #d0ddd0;border-radius:6px;padding:0 26px 0 8px;cursor:pointer">';
            foreach ( $per_page_opts as $opt ) {
                $sel   = ( $opt === $grense ) ? ' selected' : '';
                $label = ( $opt === 9999 ) ? esc_html__('all','peakmaps') : $opt;
                $html .= '<option value="' . $opt . '"' . $sel . '>' . $label . '</option>';
            }
            $html .= '</select></label></div>';
        }
        $html .= '</nav>';

        // «Powered by»-kreditering — delt med kart-visningen (se PeakMaps_Item_Shortcode::render_branding_credit).
        $html .= wp_kses_post( PeakMaps_Item_Shortcode::render_branding_credit() );

        return $html;
    }

    /** Rendrer innholdet i en celle basert på kolonnenavn. */
    private function render_cell( $col, $row ) {
        switch ( $col ) {
            case 'name':
                return $row['link_url']
                    ? '<a href="' . esc_url( $row['link_url'] ) . '">' . esc_html( $row['name'] ) . '</a>'
                    : esc_html( $row['name'] );
            case 'hoyde':
                return esc_html( $row['hoyde_tekst'] ?: ( $row['hoyde_m'] ? number_format( $row['hoyde_m'], 0, ',', ' ' ) . ' moh' : '–' ) );
            case 'hoyde_m':
                return $row['hoyde_m'] !== null ? esc_html( number_format( $row['hoyde_m'], 0, ',', ' ' ) ) : '–';
            case 'lengde':
                return esc_html( PeakMaps_Gpx_Stats::fmt_length( $row['lengde_m'] ?? null ) );
            case 'stigning':
                return esc_html( PeakMaps_Gpx_Stats::fmt_ascent( $row['stigning_m'] ?? null ) );
            case 'kommune':
                return esc_html( $row['kommune'] ?: '–' );
            case 'fylke':
                return esc_html( $row['fylke'] ?: '–' );
            case 'posisjon':
                return '<span style="font-size:11px;color:#888">' . esc_html( $row['position'] ?: '–' ) . '</span>';
            case 'gpx':
                return $row['gpx_url']
                    ? '<a href="' . esc_url( $row['gpx_url'] ) . '" title="' . esc_attr__('Download GPX','peakmaps') . '">⬇ GPX</a>'
                    : '–';
            case 'lenke':
                return $row['link_url']
                    ? '<a href="' . esc_url( $row['link_url'] ) . '">' . esc_html__('Read more','peakmaps') . ' →</a>'
                    : '–';
            case 'besokt':
                $v = $row['besokt'];
                if ( ! $v ) return '–';
                // Vis grønn hake for "ja", ellers formatert dato
                $lower = strtolower( trim( $v ) );
                if ( in_array( $lower, array( 'ja', 'yes', '1', 'x', '✓', 'sant' ), true ) ) {
                    return '<span style="color:#2d6a4f;font-weight:600" title="Ja">✓</span>';
                }
                return esc_html( PeakMaps_Database::format_besokt( $v ) );
            case 'id':
                return '<code style="font-size:11px;color:#888">' . esc_html( $row['slug'] ?? '–' ) . '</code>';
            default:
                // Add-ons' own columns (e.g. PeakMaps Pro's custom fields) fall through to
                // here automatically — no add-on-specific case needed.
                return esc_html( $row[ $col ] ?? '–' );
        }
    }

    /** AJAX-handler for dynamisk filtrering (bevart som reserve viss REST API er blokkert). */
    public function ajax_list() {
        check_ajax_referer( 'peakmaps_list_peaks', '_wpnonce' );
        // Sanitize the whole request array up front (recursively, via map_deep) so that
        // build_table_response() — and any add-on hooking peakmaps_table_filters inside
        // it — only ever sees sanitized values, never the raw superglobal.
        wp_send_json_success( $this->build_table_response(
            map_deep( wp_unslash( $_GET ), 'sanitize_text_field' )
        ) );
    }

    /**
     * Shared by both entry points (see class docblock note on register_rest_route
     * for why the REST path exists at all): reads the filter/sort/pagination params,
     * runs the query, and returns the rendered table HTML.
     *
     * IMPORTANT: $params is already fully sanitized by the time it gets here — both
     * callers (ajax_list() and rest_list()) run the whole request array through
     * map_deep( ..., 'sanitize_text_field' ) first, so nothing raw reaches this method
     * or the peakmaps_table_filters callbacks below. Each value is still additionally
     * cast/validated to its expected type here (floats, ints, keys, whitelists).
     */
    private function build_table_response( $params ) {
        // Kept in separate variables only so an empty submission can be distinguished
        // from a literal 0 before floatval() collapses both to 0.0.
        $min_hoyde_raw = isset( $params['min_hoyde'] ) ? $params['min_hoyde'] : '';
        $max_hoyde_raw = isset( $params['max_hoyde'] ) ? $params['max_hoyde'] : '';
        $filters = array(
            'kommune'   => sanitize_text_field( $params['kommune']   ?? '' ),
            'fylke'     => sanitize_text_field( $params['fylke']     ?? '' ),
            'min_hoyde' => $min_hoyde_raw !== '' ? floatval( $min_hoyde_raw ) : '',
            'max_hoyde' => $max_hoyde_raw !== '' ? floatval( $max_hoyde_raw ) : '',
            'min_lengde' => self::km_to_m( $params['min_lengde'] ?? '' ),
            'max_lengde' => self::km_to_m( $params['max_lengde'] ?? '' ),
            'sok'       => sanitize_text_field( $params['sok']       ?? '' ),
            'besokt'    => sanitize_text_field( $params['besokt']    ?? '' ),
            'synlig'    => ( PeakMaps_Database::setting( 'show_hidden_table', 'no' ) === 'yes' ) ? 'all' : 1,
            'sorter'    => sanitize_key(         $params['sorter']   ?? 'hoyde_m' ),
            'retning'   => sanitize_key(         $params['retning']  ?? 'desc' ),
            'grense'    => intval(               $params['grense']   ?? 100 ),
            'offset'    => intval(               $params['offset']   ?? 0 ),
        );
        // Same extension point as display() above — must stay in sync with it so filtering
        // behaves identically whether the table is rendered directly in a post or refreshed
        // via this AJAX/REST path. $params is already sanitized (see method docblock).
        $filters = apply_filters( 'peakmaps_table_filters', $filters, $params );

        // sanitize_key kan ikke brukes på 'besøkt' (ø) — bruk sanitize_text_field
        $kolonner = array_map( 'sanitize_text_field',
            array_filter( explode( ',', sanitize_text_field( $params['kolonner'] ?? '' ) ) )
        );
        if ( ! $kolonner ) {
            $kolonner = array( 'name', 'hoyde', 'kommune', 'fylke', 'besokt', 'gpx', 'lenke' );
        }

        $rows  = PeakMaps_Database::query( $filters );
        $total = PeakMaps_Database::count( $filters );

        $radnr = in_array( (string) ( $params['radnr'] ?? '0' ), array( '1', 'yes', 'ja', 'true', 'on' ), true );

        return $this->render_table( $rows, $total, $kolonner, '', $filters['offset'], $filters['grense'], $radnr, $filters['sorter'], $filters['retning'], intval( $params['grense0'] ?? 0 ) );
    }

    /** Kilometres from a shortcode attribute / filter field ("7,5" or "7.5") as metres, or ''. */
    private static function km_to_m( $v ) {
        $v = str_replace( ',', '.', trim( (string) $v ) );
        return ( '' !== $v && is_numeric( $v ) ) ? (float) $v * 1000 : '';
    }

    /** Metres back to kilometres for a form field, or ''. */
    private static function m_to_km( $v ) {
        return ( '' === $v || null === $v ) ? '' : rtrim( rtrim( number_format( (float) $v / 1000, 2, '.', '' ), '0' ), '.' );
    }

    /** Enqueue assets én gang per side. */
    private function maybe_enqueue_css() {
        static $done = false;
        if ( $done ) { return; }
        $done = true;
        // Register now if this runs before 'wp_enqueue_scripts' (block themes), so the
        // table's inline script isn't dropped. See peakmaps_register_frontend_assets().
        peakmaps_register_frontend_assets();
        wp_enqueue_style( 'peakmaps-topper' );   // cachebart stilark (erstattar inline <style>)
        wp_enqueue_script( 'jquery' );
        wp_enqueue_script( 'peakmaps-combobox' );
        wp_enqueue_script( 'peakmaps-topper-inline' );
    }
}

new PeakMaps_Peaks_Shortcode();
