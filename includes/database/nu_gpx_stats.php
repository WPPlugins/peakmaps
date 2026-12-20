<?php
/**
 * PeakMaps — track statistics stored with each peak.
 *
 * When a peak's GPX file is saved, its length, total ascent and how close the track comes
 * to the peak's own position — and how steep its steepest stretch is — are worked out here,
 * on the server, and stored on the peak
 * row. That lets the peaks table sort and filter by length/ascent, and lets the admin warn
 * about a GPX file that never reaches its peak (usually the wrong file).
 *
 * The numbers follow the elevation profile under the map exactly (assets/src/nu_script.js):
 *  - distance is summed within each <trkseg>; a gap between segments or tracks is not
 *    counted (it isn't drawn on the map either);
 *  - routes (<rte>) are used only when the file has no track elevation;
 *  - ascent is smoothed over a window measured in metres and integrated with a 2 m dead
 *    zone, so GPS noise doesn't pile up.
 *
 * The numbers always come from the detailed «F» variant of the GPX file when there is one
 * (aksla.gpx → akslaF.gpx), otherwise from the file itself; see hires_url().
 *
 * Each row carries a fingerprint (gpx_stats_key) of what its numbers were computed from —
 * GPX URL, position and the calculation version. A row whose fingerprint no longer matches
 * (new peak, CSV import, edited GPX link or position) is picked up and recomputed by the
 * admin list page in small batches; see pending_ids(). A GPX file on this site that is
 * replaced by a new one with the same name — or gets an F file next to it — is noticed by its
 * size and modification time (gpx_file_sig, see check_files()) when the list page is opened.
 * Files on other sites are not watched: for those, the "Recalculate length and ascent" bulk
 * action.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class PeakMaps_Gpx_Stats {

    /** Bump to recompute every peak after a change to the calculation itself. */
    const VERSION = '5'; // 2: per-candidate fetch, local files outside uploads, diagnostics; 3: steepness; 4: distance above 1000 m; 5: always the «F» variant first

    /** Horizontal distance (m) over which the steepest stretch is measured. */
    const STEEP_WINDOW = 200;

    /** Height (m above sea level) above which the track counts as high-mountain terrain. */
    public static function high_altitude() {
        return (float) apply_filters( 'peakmaps_gpx_high_altitude', 1000 );
    }

    /** gpx_status values. */
    const OK         = 0;
    const NO_GPX     = 0;
    const FETCH_FAIL = 1;
    const NOT_GPX    = 2;

    /** Largest GPX file read (bytes). */
    const MAX_BYTES = 31457280; // 30 MB

    /** Distance (m) beyond which the track is reported as not reaching its peak. */
    public static function far_threshold() {
        return (float) apply_filters( 'peakmaps_gpx_far_threshold', 250 );
    }

    /**
     * The high-resolution «F» variant of a GPX link (aksla.gpx → akslaF.gpx), or null when the
     * link already points to one. Many sites keep a light copy of each track for quick maps
     * with many tracks and a detailed «F» copy next to it; the numbers always come from the
     * detailed one when it exists, whatever the map shows.
     */
    public static function hires_url( $url ) {
        if ( preg_match( '/F\.gpx(\?|#|$)/', (string) $url ) ) { return null; }
        $hi = preg_replace( '/(\.gpx)(\?|#|$)/i', 'F$1$2', (string) $url, 1 );
        return ( $hi && $hi !== $url ) ? $hi : null;
    }

    /**
     * The fingerprint suffix shared by PHP (stats_key) and SQL (pending_ids).
     *
     * An add-on that changes where the heights come from (see peakmaps_gpx_stats_profile in
     * measure()) adds a short tag for its setting through peakmaps_gpx_stats_key_extra, so
     * changing that setting marks every peak as out of date and the numbers are worked out
     * again.
     */
    private static function key_suffix() {
        $extra = preg_replace( '/[^a-z0-9|_-]/i', '', (string) apply_filters( 'peakmaps_gpx_stats_key_extra', '' ) );
        return '|F|v' . self::VERSION . substr( $extra, 0, 40 );
    }

    /** Fingerprint of what a row's numbers are computed from. */
    public static function stats_key( $row ) {
        return md5( (string) ( $row['gpx_url'] ?? '' ) . '|' . (string) ( $row['position'] ?? '' ) . self::key_suffix() );
    }

    /**
     * IDs of peaks whose stored numbers are missing or out of date.
     *
     * @param int $limit Max IDs returned (0 = count only, see pending_count()).
     * @return int[]
     */
    public static function pending_ids( $limit = 5 ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API; must reflect the live table state, so not cached.
        return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
            "SELECT id FROM %i WHERE gpx_stats_key <> MD5(CONCAT(IFNULL(gpx_url,''),'|',IFNULL(position,''),%s)) ORDER BY id ASC LIMIT %d",
            PeakMaps_Database::table(), self::key_suffix(), max( 1, (int) $limit )
        ) ) );
    }

    /** Number of peaks whose stored numbers are missing or out of date. */
    public static function pending_count() {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API; must reflect the live table state, so not cached.
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM %i WHERE gpx_stats_key <> MD5(CONCAT(IFNULL(gpx_url,''),'|',IFNULL(position,''),%s))",
            PeakMaps_Database::table(), self::key_suffix()
        ) );
    }

    /**
     * What the GPX file(s) behind a link look like on disk right now: name, size and time
     * of the «F» variant and the file itself, when they are on this site. '' for a file on
     * another site (not watched) or a link without files.
     *
     * @param string $url The peak's GPX link.
     * @return string
     */
    public static function file_sig( $url ) {
        if ( '' === trim( (string) $url ) ) { return ''; }
        $parts = array();
        foreach ( array_filter( array( self::hires_url( $url ), $url ) ) as $u ) {
            $f = self::local_file( $u );
            if ( $f ) { $parts[] = basename( $f ) . ':' . (int) filesize( $f ) . ':' . (int) filemtime( $f ); }
        }
        return $parts ? substr( md5( implode( '|', $parts ) ), 0, 16 ) : '';
    }

    /**
     * Marks for recalculation the peaks whose GPX file on this site has changed since their
     * numbers were worked out: replaced by a new file with the same name, or an F file added
     * or removed. Called when the peaks list opens, before it starts working through the
     * peaks that are out of date. A peak whose file was never recorded (numbers from before
     * PeakMaps 2.9.96) just gets it recorded — no recalculation of every peak at once.
     *
     * @return int Number of peaks marked.
     */
    public static function check_files() {
        global $wpdb;
        $t = PeakMaps_Database::table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API; must reflect the live table state, so not cached.
        $rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, gpx_url, gpx_file_sig FROM %i WHERE gpx_url <> ''", $t ), ARRAY_A );
        if ( ! $rows ) { return 0; }
        clearstatcache();
        $seen   = array();
        $marked = 0;
        foreach ( $rows as $r ) {
            $url = (string) $r['gpx_url'];
            if ( ! isset( $seen[ $url ] ) ) { $seen[ $url ] = self::file_sig( $url ); }
            $sig = $seen[ $url ];
            $old = (string) $r['gpx_file_sig'];
            if ( $sig === $old ) { continue; }
            $set = array( 'gpx_file_sig' => $sig );
            if ( '' !== $old ) { $set['gpx_stats_key'] = ''; $marked++; }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->update() is the WP-core-recommended way to update our own custom table; there is no WP API for it, and updates are never cached.
            $wpdb->update( $t, $set, array( 'id' => (int) $r['id'] ) );
        }
        return $marked;
    }

    /**
     * Compute and store the numbers for one peak.
     *
     * @param int  $id    Peak ID.
     * @param bool $force Recompute even when the fingerprint is current.
     * @return array|null The stored values (see compute()), or null if the peak doesn't exist.
     */
    public static function update_peak( $id, $force = false ) {
        global $wpdb;
        $row = PeakMaps_Database::get_peak( $id );
        if ( ! $row ) { return null; }
        $key = self::stats_key( $row );
        if ( ! $force && isset( $row['gpx_stats_key'] ) && $row['gpx_stats_key'] === $key ) {
            return array(
                'lengde_m'       => null === $row['lengde_m'] ? null : (float) $row['lengde_m'],
                'stigning_m'     => null === $row['stigning_m'] ? null : (float) $row['stigning_m'],
                'spor_avstand_m' => null === $row['spor_avstand_m'] ? null : (float) $row['spor_avstand_m'],
                'bratthet_pct'   => ! isset( $row['bratthet_pct'] ) ? null : (float) $row['bratthet_pct'],
                'hoyfjell_m'     => ! isset( $row['hoyfjell_m'] ) ? null : (float) $row['hoyfjell_m'],
                'gpx_status'     => (int) $row['gpx_status'],
                'gpx_stats_note' => (string) ( $row['gpx_stats_note'] ?? '' ),
            );
        }
        $stats = self::compute( (string) $row['gpx_url'], (string) $row['position'] );
        /**
         * Extra columns an add-on stores with the numbers, worked out from the same profile.
         * Only return keys for columns the add-on has added to the peaks table.
         *
         * @param array      $extra   Column => value (empty).
         * @param array|null $profile array( list of array( dist, ele, lat, lon ), smoothed
         *                            elevation per point ) — null without a usable profile.
         * @param array      $row     The peak.
         */
        $extra = apply_filters( 'peakmaps_gpx_stats_store', array(), self::$last_profile, $row );
        $extra = is_array( $extra ) ? array_diff_key( $extra, $stats, array( 'id' => 1, 'gpx_stats_key' => 1 ) ) : array();
        self::$last_profile = null;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->update() is the WP-core-recommended way to update our own custom table; there is no WP API for it, and updates are never cached.
        $wpdb->update(
            PeakMaps_Database::table(),
            array_merge( $stats, $extra, array( 'gpx_stats_key' => $key, 'gpx_file_sig' => self::file_sig( (string) $row['gpx_url'] ) ) ),
            array( 'id' => (int) $id )
        );
        return $stats;
    }

    /**
     * Fetch, parse and measure one GPX file.
     *
     * @return array { lengde_m, stigning_m, spor_avstand_m, bratthet_pct, hoyfjell_m, gpx_status } (floats or null).
     */
    public static function compute( $gpx_url, $position ) {
        self::$last_profile = null;
        $empty = array( 'lengde_m' => null, 'stigning_m' => null, 'spor_avstand_m' => null, 'bratthet_pct' => null, 'hoyfjell_m' => null, 'gpx_status' => self::NO_GPX, 'gpx_stats_note' => '' );
        if ( '' === trim( $gpx_url ) ) { return $empty; }

        // Always the detailed «F» variant first (aksla.gpx → akslaF.gpx), then the plain file —
        // also when the map itself shows the light file. Each candidate is tried on its own: an
        // F variant that is missing, or turns out not to be GPX, never stops the plain file.
        $candidates = array();
        $hi         = self::hires_url( $gpx_url );
        if ( $hi ) { $candidates[] = $hi; }
        $candidates[] = $gpx_url;

        wp_raise_memory_limit( 'admin' ); // a very long track (100 000+ points) needs room
        $parsed = null;
        $got    = false;
        $note   = '';
        foreach ( $candidates as $i => $url ) {
            $body = self::fetch( $url );
            $last = self::$last_note;
            if ( null === $body ) {
                if ( $i === count( $candidates ) - 1 && ! $got ) { $note = $last; }
                continue;
            }
            $got    = true;
            $parsed = self::parse( $body );
            if ( null !== $parsed ) { break; }
            $note = $last . '|' . self::snippet( $body );
        }
        if ( null === $parsed ) {
            return array_merge( $empty, array( 'gpx_status' => $got ? self::NOT_GPX : self::FETCH_FAIL, 'gpx_stats_note' => substr( $note, 0, 250 ) ) );
        }

        $m    = self::measure( $parsed, array( 'gpx_url' => $gpx_url ) );
        self::$last_profile = null === $m['smooth'] ? null : array( $m['profile'], $m['smooth'] );
        unset( $m['profile'], $m['smooth'] );
        $peak = self::position_latlon( $position );
        return array(
            'lengde_m'       => $m['length'] > 0 ? round( $m['length'], 1 ) : null,
            'stigning_m'     => ( null === $m['ascent'] || ! ( $m['length'] > 0 ) ) ? null : round( $m['ascent'], 1 ),
            'spor_avstand_m' => $peak ? self::min_distance( $parsed, $peak[0], $peak[1] ) : null,
            'bratthet_pct'   => ( null === $m['steep'] || ! ( $m['length'] > 0 ) ) ? null : round( $m['steep'], 1 ),
            'hoyfjell_m'     => ( null === $m['high'] || ! ( $m['length'] > 0 ) ) ? null : round( $m['high'] ),
            'gpx_status'     => self::OK,
            'gpx_stats_note' => '',
        );
    }

    /**
     * How the last fetch() went, for the admin warning: "disk", "disk-missing",
     * "http:<status>:<content type>" or "http-error:<message>".
     *
     * @var string
     */
    private static $last_note = '';

    /**
     * The profile behind the numbers compute() last worked out (for peakmaps_gpx_stats_store).
     *
     * @var array|null
     */
    private static $last_profile = null;

    /** The first characters of a file, as plain text, for the admin warning. */
    private static function snippet( $body ) {
        $t = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( substr( (string) $body, 0, 400 ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
        if ( '' === $t ) { $t = trim( preg_replace( '/\s+/', ' ', substr( (string) $body, 0, 60 ) ) ); }
        return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 60 ) : substr( $t, 0, 60 );
    }

    /**
     * The local file behind a URL on this site, or null. Covers the uploads folder and any
     * other folder under the site's root (e.g. a /gpx/ folder), so the server never has to
     * fetch its own files over HTTP — a loopback request that some hosts' bot protection or
     * firewall answers with a challenge page instead of the file.
     */
    private static function local_file( $url ) {
        $host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
        $path = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
        if ( '' === $host || '' === $path || false !== strpos( $path, '..' ) ) { return null; }
        $strip = static function ( $h ) { return preg_replace( '/^www\./', '', strtolower( (string) $h ) ); };
        $roots = array();
        $uploads = wp_get_upload_dir();
        if ( empty( $uploads['error'] ) && ! empty( $uploads['baseurl'] ) ) {
            $roots[] = array( $uploads['baseurl'], $uploads['basedir'] );
        }
        $roots[] = array( home_url( '/' ), ABSPATH );
        $roots[] = array( site_url( '/' ), ABSPATH );
        foreach ( $roots as $r ) {
            $rhost = (string) wp_parse_url( $r[0], PHP_URL_HOST );
            $rpath = rtrim( (string) wp_parse_url( $r[0], PHP_URL_PATH ), '/' );
            if ( $strip( $rhost ) !== $strip( $host ) ) { continue; }
            if ( '' !== $rpath && 0 !== strpos( $path, $rpath . '/' ) ) { continue; }
            $rel  = substr( $path, strlen( $rpath ) );
            $base = wp_normalize_path( untrailingslashit( $r[1] ) );
            $file = wp_normalize_path( $base . $rel );
            if ( 0 !== strpos( $file, $base . '/' ) ) { continue; }
            // Outside the uploads folder only GPX files are read, never anything else.
            if ( $r[1] !== ( $uploads['basedir'] ?? null ) && ! preg_match( '/\.gpx$/i', $file ) ) { continue; }
            if ( is_file( $file ) ) { return $file; }
        }
        return null;
    }

    /**
     * Read a GPX file: straight from disk when it is on this site, otherwise over HTTP.
     *
     * @return string|null File contents, or null if it can't be read.
     */
    public static function fetch( $url ) {
        self::$last_note = '';
        $file = self::local_file( $url );
        if ( $file ) {
            self::$last_note = 'disk';
            $size = filesize( $file );
            if ( ! is_readable( $file ) || false === $size || $size > self::MAX_BYTES ) { return null; }
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a local .gpx file inside this site's own folders (path checked in local_file()); WP_Filesystem is meant for writing and needs credentials on some hosts.
            $body = file_get_contents( $file );
            return false === $body ? null : $body;
        }
        // A link into this site's uploads folder whose file isn't there: an HTTP request to
        // ourselves wouldn't find it either (and a loopback request can hang on some hosts).
        $uploads = wp_get_upload_dir();
        if ( empty( $uploads['error'] ) && ! empty( $uploads['baseurl'] ) ) {
            $ub = preg_replace( '#^https?://(www\.)?#i', '', untrailingslashit( $uploads['baseurl'] ) ) . '/';
            if ( 0 === stripos( preg_replace( '#^https?://(www\.)?#i', '', $url ), $ub ) ) {
                self::$last_note = 'disk-missing';
                return null;
            }
        }
        $resp = wp_safe_remote_get( $url, array(
            'timeout'             => 15,
            'redirection'         => 3,
            'limit_response_size' => self::MAX_BYTES,
            'user-agent'          => 'PeakMaps/' . ( defined( 'PEAKMAPS_VERSION' ) ? PEAKMAPS_VERSION : '' ) . '; ' . home_url( '/' ),
        ) );
        if ( is_wp_error( $resp ) ) {
            self::$last_note = 'http-error:' . substr( $resp->get_error_message(), 0, 120 );
            return null;
        }
        $code = (int) wp_remote_retrieve_response_code( $resp );
        $type = (string) wp_remote_retrieve_header( $resp, 'content-type' );
        self::$last_note = 'http:' . $code . ':' . substr( $type, 0, 60 );
        if ( 200 !== $code ) { return null; }
        return (string) wp_remote_retrieve_body( $resp );
    }

    /**
     * Parse GPX into track segments and routes, streaming (XMLReader), so a large file
     * doesn't have to be held as a DOM tree. Entities are never substituted and no
     * network access happens during the parse (no LIBXML_NOENT; LIBXML_NONET).
     *
     * @return array|null array( 'tracks' => segments[], 'routes' => segments[] ), each
     *                    segment a list of array( lat, lon, ele|null ); null if not GPX.
     */
    public static function parse( $body ) {
        if ( '' === trim( (string) $body ) ) { return null; }
        if ( ! class_exists( 'XMLReader' ) ) { return self::parse_plain( $body ); }
        $r = new XMLReader();
        $prev = libxml_use_internal_errors( true );
        if ( ! $r->XML( (string) $body, null, LIBXML_NONET ) ) {
            libxml_use_internal_errors( $prev );
            return null;
        }
        $tracks = array();
        $routes = array();
        $root   = null;
        $seg    = null;   // current list being filled (reference into $tracks/$routes)
        $kind   = null;   // 'trk' | 'rte'
        $pt     = null;   // current point
        $in_ele = false;
        $ok     = true;

        while ( true ) {
            $read = @$r->read(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- malformed XML is reported through libxml's internal error list (enabled above) and ends the loop; the @ only keeps a warning out of the page.
            if ( ! $read ) { break; }
            $type = $r->nodeType;
            $name = $r->localName;
            if ( XMLReader::ELEMENT === $type ) {
                if ( null === $root ) { $root = strtolower( $name ); }
                if ( 'trk' === $name ) {
                    $kind = 'trk';
                    $seg  = null;
                } elseif ( 'trkseg' === $name && 'trk' === $kind ) {
                    $tracks[] = array();
                    $seg = count( $tracks ) - 1;
                } elseif ( 'rte' === $name ) {
                    $kind     = 'rte';
                    $routes[] = array();
                    $seg      = count( $routes ) - 1;
                } elseif ( ( 'trkpt' === $name && 'trk' === $kind ) || ( 'rtept' === $name && 'rte' === $kind ) ) {
                    if ( 'trk' === $kind && null === $seg ) { // <trkpt> directly under <trk>
                        $tracks[] = array();
                        $seg = count( $tracks ) - 1;
                    }
                    $lat = $r->getAttribute( 'lat' );
                    $lon = $r->getAttribute( 'lon' );
                    $pt  = ( is_numeric( $lat ) && is_numeric( $lon ) ) ? array( (float) $lat, (float) $lon, null ) : null;
                    if ( $r->isEmptyElement ) {
                        if ( $pt ) { self::push( $tracks, $routes, $kind, $seg, $pt ); }
                        $pt = null;
                    }
                } elseif ( 'ele' === $name && null !== $pt ) {
                    $in_ele = ! $r->isEmptyElement;
                }
            } elseif ( ( XMLReader::TEXT === $type || XMLReader::CDATA === $type ) && $in_ele && null !== $pt ) {
                $v = trim( $r->value );
                if ( is_numeric( $v ) ) { $pt[2] = (float) $v; }
            } elseif ( XMLReader::END_ELEMENT === $type ) {
                if ( 'ele' === $name ) {
                    $in_ele = false;
                } elseif ( 'trkpt' === $name || 'rtept' === $name ) {
                    if ( $pt ) { self::push( $tracks, $routes, $kind, $seg, $pt ); }
                    $pt = null;
                } elseif ( 'trkseg' === $name ) {
                    $seg = null;
                } elseif ( 'trk' === $name || 'rte' === $name ) {
                    $kind = null;
                    $seg  = null;
                }
            }
        }
        if ( libxml_get_errors() ) { $ok = false; }
        libxml_clear_errors();
        libxml_use_internal_errors( $prev );
        $r->close();

        if ( 'gpx' !== $root ) { return null; }
        // A truncated/malformed file still counts if it yielded points before the error.
        if ( ! $ok && ! $tracks && ! $routes ) { return null; }
        return array(
            'tracks' => array_values( array_filter( $tracks ) ),
            'routes' => array_values( array_filter( $routes ) ),
        );
    }

    /**
     * Fallback for servers without PHP's XMLReader extension: reads the same elements with
     * a tag scanner. Only <trk>/<trkseg>/<trkpt>/<rte>/<rtept>/<ele> are looked at, nothing
     * is evaluated, and entities are never expanded.
     */
    private static function parse_plain( $body ) {
        $body = (string) $body;
        if ( ! preg_match( '/<(?:\w+:)?gpx[\s>]/i', $body ) ) { return null; }
        preg_match_all( '#<(/?)(?:\w+:)?(trk|trkseg|rte|trkpt|rtept|ele)\b([^>]*?)(/?)>#i', $body, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
        $tracks = array();
        $routes = array();
        $seg    = null;
        $kind   = null;
        $pt     = null;
        foreach ( $m as $t ) {
            $close = '/' === $t[1][0];
            $name  = strtolower( $t[2][0] );
            $empty = '/' === $t[4][0];
            if ( ! $close ) {
                if ( 'trk' === $name ) { $kind = 'trk'; $seg = null; }
                elseif ( 'trkseg' === $name && 'trk' === $kind ) { $tracks[] = array(); $seg = count( $tracks ) - 1; }
                elseif ( 'rte' === $name ) { $kind = 'rte'; $routes[] = array(); $seg = count( $routes ) - 1; }
                elseif ( ( 'trkpt' === $name && 'trk' === $kind ) || ( 'rtept' === $name && 'rte' === $kind ) ) {
                    if ( 'trk' === $kind && null === $seg ) { $tracks[] = array(); $seg = count( $tracks ) - 1; }
                    $attrs = $t[3][0];
                    $lat   = preg_match( '/\blat\s*=\s*["\']([^"\']+)["\']/i', $attrs, $a ) ? $a[1] : null;
                    $lon   = preg_match( '/\blon\s*=\s*["\']([^"\']+)["\']/i', $attrs, $o ) ? $o[1] : null;
                    $pt    = ( is_numeric( $lat ) && is_numeric( $lon ) ) ? array( (float) $lat, (float) $lon, null ) : null;
                    if ( $empty ) { if ( $pt ) { self::push( $tracks, $routes, $kind, $seg, $pt ); } $pt = null; }
                } elseif ( 'ele' === $name && null !== $pt && ! $empty ) {
                    $start = $t[0][1] + strlen( $t[0][0] );
                    $end   = strpos( $body, '<', $start );
                    $v     = trim( false === $end ? '' : substr( $body, $start, $end - $start ) );
                    if ( is_numeric( $v ) ) { $pt[2] = (float) $v; }
                }
            } else {
                if ( 'trkpt' === $name || 'rtept' === $name ) { if ( $pt ) { self::push( $tracks, $routes, $kind, $seg, $pt ); } $pt = null; }
                elseif ( 'trkseg' === $name ) { $seg = null; }
                elseif ( 'trk' === $name || 'rte' === $name ) { $kind = null; $seg = null; }
            }
        }
        return array(
            'tracks' => array_values( array_filter( $tracks ) ),
            'routes' => array_values( array_filter( $routes ) ),
        );
    }

    private static function push( &$tracks, &$routes, $kind, $seg, $pt ) {
        if ( null === $seg ) { return; }
        if ( 'trk' === $kind ) { $tracks[ $seg ][] = $pt; } else { $routes[ $seg ][] = $pt; }
    }

    /** Great-circle distance in metres (same formula as the map script). */
    public static function haversine( $lat1, $lon1, $lat2, $lon2 ) {
        $r  = M_PI / 180;
        $dl = ( $lat2 - $lat1 ) * $r;
        $dn = ( $lon2 - $lon1 ) * $r;
        $h  = sin( $dl / 2 ) * sin( $dl / 2 ) + cos( $lat1 * $r ) * cos( $lat2 * $r ) * sin( $dn / 2 ) * sin( $dn / 2 );
        return 2 * 6371000 * atan2( sqrt( $h ), sqrt( 1 - $h ) );
    }

    /**
     * Length (all points, within segments), smoothed ascent and steepness (points with
     * elevation), mirroring Y()/s() in assets/src/nu_script.js.
     *
     * @param array $parsed  See parse().
     * @param array $context Passed on to peakmaps_gpx_stats_profile: 'gpx_url' (the peak's GPX link).
     * @return array array( 'length' => float metres, 'ascent' => float|null metres,
     *                      'steep' => float|null percent, 'high' => float|null metres above high_altitude(),
     *                      'profile' => list of array( dist, ele, lat, lon ), 'smooth' => float[]|null )
     */
    public static function measure( $parsed, $context = array() ) {
        $use = $parsed['tracks'] ? $parsed['tracks'] : $parsed['routes'];
        list( $length, $prof ) = self::profile( $use );
        if ( count( $prof ) < 2 && $parsed['tracks'] && $parsed['routes'] ) {
            // No elevation on the tracks: the map's profile falls back to the routes.
            list( , $prof ) = self::profile( $parsed['routes'] );
        }
        if ( count( $prof ) >= 2 && has_filter( 'peakmaps_gpx_stats_profile' ) ) {
            /**
             * The elevation profile the stored numbers are worked out from, before smoothing.
             * An add-on that corrects the map's elevation profile (e.g. with terrain heights)
             * uses this so ascent, steepness and the high-mountain distance match what the
             * profile under the map shows. Return the list unchanged to keep the GPX heights.
             *
             * @param array $prof    List of array( distance m, elevation m, lat, lon ).
             * @param array $context 'gpx_url' => the peak's GPX link.
             */
            $alt = apply_filters( 'peakmaps_gpx_stats_profile', $prof, (array) $context );
            if ( is_array( $alt ) && count( $alt ) === count( $prof ) ) {
                foreach ( $alt as $k => $pt ) {
                    if ( isset( $pt[1] ) && is_numeric( $pt[1] ) ) { $prof[ $k ][1] = (float) $pt[1]; }
                }
            }
        }
        $sm = self::smooth( $prof );
        return array(
            'length'  => $length,
            'ascent'  => self::ascent( $prof, $sm ),
            'steep'   => self::steepness( $prof, $sm ),
            'high'    => self::high_distance( $prof, $sm ),
            'profile' => $prof,
            'smooth'  => $sm,
        );
    }

    /** @return array array( total length, list of array( dist, ele, lat, lon ) for points with elevation ) */
    private static function profile( $segments ) {
        $dist = 0.0;
        $prof = array();
        foreach ( $segments as $seg ) {
            $prev = null;
            foreach ( $seg as $p ) {
                if ( $prev ) { $dist += self::haversine( $prev[0], $prev[1], $p[0], $p[1] ); }
                $prev = $p;
                if ( null !== $p[2] ) { $prof[] = array( $dist, $p[2], $p[0], $p[1] ); }
            }
        }
        return array( $dist, $prof );
    }

    /**
     * Elevation smoothed over a window measured in metres (port of the IIFE in
     * nu_script.js s()): GPS noise of a metre or two on every point is averaged out.
     *
     * @param array $e List of array( dist, ele ).
     * @return float[]|null Smoothed elevation per point, or null with fewer than 2 points.
     */
    private static function smooth( $e ) {
        $n = count( $e );
        if ( $n < 2 ) { return null; }
        $sp = array();
        for ( $i = 1; $i < $n; $i++ ) { $sp[] = $e[ $i ][0] - $e[ $i - 1 ][0]; }
        sort( $sp );
        $half = max( 25, ( $sp[ (int) floor( count( $sp ) / 2 ) ] ?? 0 ) * 2 );
        $sm   = array();
        $lo   = 0;
        $hi   = -1;
        $sum  = 0.0;
        for ( $j = 0; $j < $n; $j++ ) {
            $dd = $e[ $j ][0];
            while ( $hi + 1 < $n && $e[ $hi + 1 ][0] <= $dd + $half ) { $hi++; $sum += $e[ $hi ][1]; }
            while ( $e[ $lo ][0] < $dd - $half ) { $sum -= $e[ $lo ][1]; $lo++; }
            $sm[ $j ] = $sum / ( $hi - $lo + 1 );
        }
        return $sm;
    }

    /** Smoothed ascent with a 2 m dead zone (port of the IIFE in nu_script.js s()). */
    private static function ascent( $e, $sm ) {
        if ( null === $sm ) { return null; }
        $n      = count( $e );
        $dead   = 2;
        $anchor = $sm[0];
        $peak   = $sm[0];
        $dir    = 0;
        $up     = 0.0;
        for ( $k = 1; $k < $n; $k++ ) {
            $el = $sm[ $k ];
            if ( 0 === $dir ) {
                if ( $el >= $anchor + $dead ) { $dir = 1; $peak = $el; }
                elseif ( $el <= $anchor - $dead ) { $dir = -1; $peak = $el; }
            } elseif ( 1 === $dir ) {
                if ( $el > $peak ) { $peak = $el; }
                elseif ( $el <= $peak - $dead ) { $up += $peak - $anchor; $anchor = $peak; $dir = -1; $peak = $el; }
            } else {
                if ( $el < $peak ) { $peak = $el; }
                elseif ( $el >= $peak + $dead ) { $anchor = $peak; $dir = 1; $peak = $el; }
            }
        }
        if ( 1 === $dir ) { $up += $peak - $anchor; }
        return $up;
    }

    /**
     * How far (metres, along the track) the track runs above high_altitude(), on the
     * smoothed elevation. A stretch between two points that crosses the line counts in
     * proportion. Gaps between segments are not counted (the profile's distance skips them).
     *
     * @return float|null Metres, or null without elevation.
     */
    private static function high_distance( $e, $sm ) {
        if ( null === $sm ) { return null; }
        $h   = self::high_altitude();
        $sum = 0.0;
        $n   = count( $e );
        for ( $k = 1; $k < $n; $k++ ) {
            $d = $e[ $k ][0] - $e[ $k - 1 ][0];
            if ( ! ( $d > 0 ) ) { continue; }
            $a = $sm[ $k - 1 ];
            $b = $sm[ $k ];
            if ( $a >= $h && $b >= $h ) {
                $sum += $d;
            } elseif ( $a >= $h || $b >= $h ) {
                $sum += $d * ( max( $a, $b ) - $h ) / abs( $b - $a );
            }
        }
        return $sum;
    }

    /**
     * The steepest stretch of the track: the largest rise or fall over STEEP_WINDOW metres
     * (along the track), as a percentage of that distance, on the smoothed elevation. Over
     * 200 m a single noisy point can't produce a spike, while a steep climb or descent of a
     * few hundred metres still shows. A track shorter than the window uses its whole length.
     *
     * @return float|null Percent (e.g. 32.5), or null without elevation.
     */
    private static function steepness( $e, $sm ) {
        if ( null === $sm ) { return null; }
        $n    = count( $e );
        $span = $e[ $n - 1 ][0] - $e[0][0];
        if ( ! ( $span > 0 ) ) { return null; }
        $w = min( (float) self::STEEP_WINDOW, $span );
        $best = 0.0;
        $k    = 0;
        for ( $j = 0; $j < $n; $j++ ) {
            if ( $k < $j ) { $k = $j; }
            while ( $k < $n - 1 && $e[ $k ][0] - $e[ $j ][0] < $w ) { $k++; }
            $d = $e[ $k ][0] - $e[ $j ][0];
            if ( $d < $w * 0.999 ) { break; } // the rest of the track is shorter than the window
            $g = abs( $sm[ $k ] - $sm[ $j ] ) / $d * 100;
            if ( $g > $best ) { $best = $g; }
        }
        return $best;
    }

    /**
     * Shortest distance (m) from a point to the track LINE (segments between points, not
     * just the points — a drawn route can have 50+ m between points). Local flat
     * approximation around the peak, accurate to well under a metre at these distances.
     */
    public static function min_distance( $parsed, $lat0, $lon0 ) {
        $segments = array_merge( $parsed['tracks'], $parsed['routes'] );
        if ( ! $segments ) { return null; }
        $m    = 111195.0;
        $k    = cos( deg2rad( $lat0 ) );
        $best = INF;
        foreach ( $segments as $seg ) {
            $a = null;
            foreach ( $seg as $p ) {
                $b = array( ( $p[1] - $lon0 ) * $k * $m, ( $p[0] - $lat0 ) * $m );
                if ( null === $a ) {
                    $d = sqrt( $b[0] * $b[0] + $b[1] * $b[1] );
                } else {
                    $dx  = $b[0] - $a[0];
                    $dy  = $b[1] - $a[1];
                    $len = $dx * $dx + $dy * $dy;
                    $t   = $len > 0 ? max( 0, min( 1, -( $a[0] * $dx + $a[1] * $dy ) / $len ) ) : 0;
                    $px  = $a[0] + $t * $dx;
                    $py  = $a[1] + $t * $dy;
                    $d   = sqrt( $px * $px + $py * $py );
                }
                if ( $d < $best ) { $best = $d; }
                $a = $b;
            }
        }
        return is_finite( $best ) ? round( $best, 1 ) : null;
    }

    /**
     * A stored position ("easting, northing" in the site's UTM zone, or with an explicit
     * zone prefix such as "32V 355200 6631132") as array( lat, lon ), or null.
     * Same parsing as window.nuPosLL (assets/js/nu-utm.js).
     */
    public static function position_latlon( $raw ) {
        $s = trim( (string) $raw );
        if ( '' === $s ) { return null; }
        $deg = self::degrees_latlon( $s );
        if ( $deg ) { return $deg; }
        $zone = (int) PeakMaps_Database::setting( 'utm_zone', '33' );
        if ( $zone < 1 || $zone > 60 ) { $zone = 33; }
        if ( preg_match( '/^(\d{1,2})\s*([C-X])?(?=[\s,])[\s,]+(.*)$/i', $s, $m ) ) {
            $z = (int) $m[1];
            if ( $z >= 1 && $z <= 60 ) { $zone = $z; $s = $m[3]; }
        }
        $nums = array_values( array_filter(
            preg_split( '/\s+/', trim( str_replace( ',', ' ', $s ) ) ),
            'is_numeric'
        ) );
        if ( count( $nums ) < 2 ) { return null; }
        return self::utm_to_latlon( (float) $nums[0], (float) $nums[1], $zone );
    }

    /**
     * Latitude and longitude in decimal degrees, as a map app copies them ("59.59036, 5.77685"),
     * as array( lat, lon ), or null for anything else. Both numbers need a decimal point and
     * must fit as degrees, so a UTM position is never mistaken for one.
     * Longitude first ("5.77685, 59.59036") is turned round when the first number can't be
     * a latitude, or when both fit as latitudes and only the turned-round order lies within
     * 40 degrees of the site's UTM zone (so a peak in Iran or Spain is never "corrected").
     * Read as UTM, such a position put the peak thousands of km away from its track.
     */
    public static function degrees_latlon( $raw ) {
        if ( ! preg_match( '/^\s*(-?\d{1,3}\.\d+)\s*[,;\s]\s*(-?\d{1,3}\.\d+)\s*$/', (string) $raw, $m ) ) {
            return null;
        }
        $a = (float) $m[1];
        $b = (float) $m[2];
        if ( abs( $a ) > 90 ) {
            $t = $a; $a = $b; $b = $t;
        } elseif ( abs( $b ) > abs( $a ) && abs( $b ) <= 90 ) {
            $zone = (int) PeakMaps_Database::setting( 'utm_zone', '33' );
            if ( $zone < 1 || $zone > 60 ) { $zone = 33; }
            $cm = 6 * $zone - 183;   // the zone's central meridian
            if ( abs( $b - $cm ) > 40 && abs( $a - $cm ) <= 40 ) {
                $t = $a; $a = $b; $b = $t;
            }
        }
        if ( abs( $a ) > 90 || abs( $b ) > 180 ) { return null; }
        return array( $a, $b );
    }

    /**
     * A position typed as decimal degrees, stored as "easting, northing" in the site's UTM
     * zone like every other position (so it reads the same in the admin list, exports and
     * imports). Anything else is returned unchanged.
     */
    public static function normalize_position( $raw ) {
        $deg = self::degrees_latlon( $raw );
        if ( ! $deg || $deg[0] < 0 ) { return $raw; }   // UTM here is northern hemisphere only
        $zone = (int) PeakMaps_Database::setting( 'utm_zone', '33' );
        if ( $zone < 1 || $zone > 60 ) { $zone = 33; }
        $u = self::latlon_to_utm( $deg[0], $deg[1], $zone );
        return round( $u[0] ) . ', ' . round( $u[1] );
    }

    /**
     * Latitude/longitude to UTM easting and northing (WGS84, northern hemisphere) in the
     * given zone — a direct port of LatLon2UTM in assets/js/L.LatLng.UTM.js, the inverse
     * of utm_to_latlon() below.
     */
    public static function latlon_to_utm( $lat, $lon, $zone ) {
        $pi  = 3.14159265358979;
        $a   = 6378137.0;
        $b   = 6356752.314;
        $k0  = 0.9996;
        $phi = $lat / 180 * $pi;
        $l   = $lon / 180 * $pi - ( 6 * $zone - 183 ) / 180 * $pi;

        $ep2 = ( $a * $a - $b * $b ) / ( $b * $b );
        $c   = cos( $phi );
        $nu2 = $ep2 * $c * $c;
        $n   = $a * $a / ( $b * sqrt( 1 + $nu2 ) );
        $t   = tan( $phi );
        $t2  = $t * $t;
        $l3c = 1 - $t2 + $nu2;
        $l4c = 5 - $t2 + 9 * $nu2 + 4 * ( $nu2 * $nu2 );
        $l5c = 5 - 18 * $t2 + ( $t2 * $t2 ) + 14 * $nu2 - 58 * $t2 * $nu2;
        $l6c = 61 - 58 * $t2 + ( $t2 * $t2 ) + 270 * $nu2 - 330 * $t2 * $nu2;
        $l7c = 61 - 479 * $t2 + 179 * ( $t2 * $t2 ) - ( $t2 * $t2 * $t2 );
        $l8c = 1385 - 3111 * $t2 + 543 * ( $t2 * $t2 ) - ( $t2 * $t2 * $t2 );

        $n_  = 0.0016792204056685965;
        $arc = 6367444.657 * ( 1 + pow( $n_, 2 ) / 4 + pow( $n_, 4 ) / 64 ) * ( $phi
            + ( -3 * $n_ / 2 + 9 * pow( $n_, 3 ) / 16 - 3 * pow( $n_, 5 ) / 32 ) * sin( 2 * $phi )
            + ( 15 * pow( $n_, 2 ) / 16 - 15 * pow( $n_, 4 ) / 32 ) * sin( 4 * $phi )
            + ( -35 * pow( $n_, 3 ) / 48 + 105 * pow( $n_, 5 ) / 256 ) * sin( 6 * $phi )
            + ( 315 * pow( $n_, 4 ) / 512 ) * sin( 8 * $phi ) );

        $x = $n * $c * $l
           + $n / 6 * pow( $c, 3 ) * $l3c * pow( $l, 3 )
           + $n / 120 * pow( $c, 5 ) * $l5c * pow( $l, 5 )
           + $n / 5040 * pow( $c, 7 ) * $l7c * pow( $l, 7 );
        $y = $arc
           + $t / 2 * $n * pow( $c, 2 ) * pow( $l, 2 )
           + $t / 24 * $n * pow( $c, 4 ) * $l4c * pow( $l, 4 )
           + $t / 720 * $n * pow( $c, 6 ) * $l6c * pow( $l, 6 )
           + $t / 40320 * $n * pow( $c, 8 ) * $l8c * pow( $l, 8 );
        return array( $x * $k0 + 500000, $y * $k0 );
    }

    /**
     * UTM (WGS84, northern hemisphere) to latitude/longitude — a direct port of
     * UTM2LatLon in assets/js/L.LatLng.UTM.js, so the server places a peak exactly where
     * the map does (including far outside the zone's central meridian, as zone 33 is used
     * for all of Norway).
     */
    public static function utm_to_latlon( $x, $y, $zone ) {
        $pi = 3.14159265358979;
        $a  = 6378137.0;
        $b  = 6356752.314;
        $k0 = 0.9996;
        $x  = ( $x - 500000 ) / $k0;
        $y  = $y / $k0;
        $lambda0 = ( 6 * $zone - 183 ) / 180 * $pi;

        $n_  = 0.0016792204056685965;
        $yy  = $y / ( 6367444.657 * ( 1 + pow( $n_, 2 ) / 4 + pow( $n_, 4 ) / 64 ) );
        $phif = $yy
            + ( 3 * $n_ / 2 - 27 * pow( $n_, 3 ) / 32 + 269 * pow( $n_, 5 ) / 512 ) * sin( 2 * $yy )
            + ( 21 * pow( $n_, 2 ) / 16 - 55 * pow( $n_, 4 ) / 32 ) * sin( 4 * $yy )
            + ( 151 * pow( $n_, 3 ) / 96 - 417 * pow( $n_, 5 ) / 128 ) * sin( 6 * $yy )
            + ( 1097 * pow( $n_, 4 ) / 512 ) * sin( 8 * $yy );

        $ep2  = ( $a * $a - $b * $b ) / ( $b * $b );
        $cf   = cos( $phif );
        $nuf2 = $ep2 * $cf * $cf;
        $nf   = $a * $a / ( $b * sqrt( 1 + $nuf2 ) );
        $nfpow = $nf;
        $x1frac = 1 / ( $nfpow * $cf );
        $tf   = tan( $phif );
        $tf2  = $tf * $tf;
        $tf4  = $tf2 * $tf2;
        $nfpow *= $nf; $x2frac = $tf / ( 2 * $nfpow );
        $nfpow *= $nf; $x3frac = 1 / ( 6 * $nfpow * $cf );
        $nfpow *= $nf; $x4frac = $tf / ( 24 * $nfpow );
        $nfpow *= $nf; $x5frac = 1 / ( 120 * $nfpow * $cf );
        $nfpow *= $nf; $x6frac = $tf / ( 720 * $nfpow );
        $nfpow *= $nf; $x7frac = 1 / ( 5040 * $nfpow * $cf );
        $nfpow *= $nf; $x8frac = $tf / ( 40320 * $nfpow );
        $x2poly = -1 - $nuf2;
        $x3poly = -1 - 2 * $tf2 - $nuf2;
        $x4poly = 5 + 3 * $tf2 + 6 * $nuf2 - 6 * $tf2 * $nuf2 - 3 * ( $nuf2 * $nuf2 ) - 9 * $tf2 * ( $nuf2 * $nuf2 );
        $x5poly = 5 + 28 * $tf2 + 24 * $tf4 + 6 * $nuf2 + 8 * $tf2 * $nuf2;
        $x6poly = -61 - 90 * $tf2 - 45 * $tf4 - 107 * $nuf2 + 162 * $tf2 * $nuf2;
        $x7poly = -61 - 662 * $tf2 - 1320 * $tf4 - 720 * ( $tf4 * $tf2 );
        $x8poly = 1385 + 3633 * $tf2 + 4095 * $tf4 + 1575 * ( $tf4 * $tf2 );

        $lat = $phif + $x2frac * $x2poly * ( $x * $x ) + $x4frac * $x4poly * pow( $x, 4 )
             + $x6frac * $x6poly * pow( $x, 6 ) + $x8frac * $x8poly * pow( $x, 8 );
        $lon = $lambda0 + $x1frac * $x + $x3frac * $x3poly * pow( $x, 3 )
             + $x5frac * $x5poly * pow( $x, 5 ) + $x7frac * $x7poly * pow( $x, 7 );
        if ( abs( $lat ) > $pi / 2 ) { return null; }
        return array( $lat / $pi * 180, $lon / $pi * 180 );
    }

    /**
     * A number formatted the same way as the elevation profile under the map does it:
     * Norwegian or Spanish separators when PeakMaps runs in that language (also when only the
     * plugin's own language setting says so), otherwise the site locale's.
     */
    public static function num( $v, $decimals = 0 ) {
        $lang = function_exists( 'peakmaps_active_lang' ) ? peakmaps_active_lang() : '';
        if ( 'nb' === $lang ) {
            return number_format( (float) $v, $decimals, ',', "\u{00A0}" );
        }
        if ( 'es' === $lang ) {
            return number_format( (float) $v, $decimals, ',', '.' );
        }
        return number_format_i18n( (float) $v, $decimals );
    }

    /** "1.3 km" / "420 m". */
    public static function fmt_distance( $m ) {
        return $m >= 1000 ? self::num( $m / 1000, 1 ) . ' km' : self::num( round( $m ) ) . ' m';
    }

    /** Track length for a table cell: "10.4 km", "850 m" or "–". */
    public static function fmt_length( $m ) {
        if ( null === $m || '' === $m || ! ( (float) $m > 0 ) ) { return '–'; }
        return self::fmt_distance( (float) $m );
    }

    /** Ascent for a table cell: "1 234 m" or "–". */
    public static function fmt_ascent( $m ) {
        if ( null === $m || '' === $m ) { return '–'; }
        return self::num( round( (float) $m ) ) . ' m';
    }
}
