<?php
/**
 * PeakMaps — database-klasse for topp-registeret.
 * Håndterer installasjon og spørringer.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class PeakMaps_Database {

    const DB_VERSION  = '1.13'; // + gpx_file_sig (size and time of the GPX file on disk, so a replaced file is noticed)
    const DB_OPTION   = 'nu_db_version';
    const TABLE_PEAKS = 'peakmaps_peaks';

    /** Returnerer fullt tabellnavn med WP-prefiks. */
    public static function table() {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_PEAKS;
    }

    /** Oppretter tabellen hvis den ikke finnes.
     *  Ved oppgradering: legg til manglende kolonner med ALTER TABLE
     *  — ALDRI slett eksisterende data.
     */
    public static function install() {
        global $wpdb;
        // $t (bare name) is used only in the CREATE TABLE statement below, because dbDelta()
        // parses that string itself and expects an unquoted table name. Every other query in
        // this method binds the table name through the %i identifier placeholder instead.
        $t       = self::table();
        $charset = $wpdb->get_charset_collate();

        // No SQL comments inside this statement: dbDelta() copies each column line verbatim
        // into an "ALTER TABLE … CHANGE COLUMN" on an existing table, and a trailing
        // "-- comment" there made that query fail with a syntax error on every upgrade.
        $sql = "CREATE TABLE $t (
            id           bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name         varchar(255)        NOT NULL DEFAULT '',
            link_url     varchar(1000)                DEFAULT '',
            position     varchar(150)                 DEFAULT '',
            gpx_url      varchar(1000)                DEFAULT '',
            hoyde_tekst  varchar(100)                 DEFAULT '',
            hoyde_m      float                        DEFAULT NULL,
            kommune      varchar(255)                 DEFAULT '',
            fylke        varchar(255)                 DEFAULT '',
            besokt       varchar(100)                 DEFAULT '',
            slug         varchar(255)                 DEFAULT '',
            synlig       tinyint(1)          NOT NULL DEFAULT 1,
            vis_markor   tinyint(1)          NOT NULL DEFAULT 1,
            import_hash  varchar(64)         NOT NULL DEFAULT '',
            opprettet    datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            downloads    bigint(20) unsigned NOT NULL DEFAULT 0,
            lengde_m       float                      DEFAULT NULL,
            stigning_m     float                      DEFAULT NULL,
            spor_avstand_m float                      DEFAULT NULL,
            bratthet_pct   float                      DEFAULT NULL,
            hoyfjell_m     float                      DEFAULT NULL,
            gpx_status     tinyint(1)        NOT NULL DEFAULT 0,
            gpx_stats_key  varchar(32)       NOT NULL DEFAULT '',
            gpx_stats_note varchar(255)      NOT NULL DEFAULT '',
            gpx_file_sig   varchar(40)       NOT NULL DEFAULT '',
            PRIMARY KEY  (id),
            UNIQUE KEY   uq_hash    (import_hash),
            UNIQUE KEY   uq_slug    (slug),
            KEY          idx_name   (name(100)),
            KEY          idx_kom    (kommune(80)),
            KEY          idx_fylke  (fylke(80)),
            KEY          idx_hoyde  (hoyde_m),
            KEY          idx_slug   (slug(80)),
            KEY          idx_synlig (synlig)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        // Legg til eventuelle nye kolonner som ikke finnes (trygg ALTER TABLE).
        // The table name is bound through the %i identifier placeholder in every query
        // below; each query template is a hardcoded literal, so no variable is ever
        // interpolated into the SQL text. These are one-time schema operations against our
        // own custom table, run only on install/upgrade — there is no WP API for them and
        // caching is meaningless, so DirectDatabaseQuery is disabled for this block only.
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        $existing = $wpdb->get_col( $wpdb->prepare( 'DESCRIBE %i', $t ), 0 );
        if ( $existing ) {
            if ( ! in_array( 'besokt', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD COLUMN besokt varchar(100) DEFAULT '' AFTER fylke", $t ) );
            }
            if ( ! in_array( 'slug', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD COLUMN slug varchar(255) DEFAULT '' AFTER besokt", $t ) );
            }
            if ( ! in_array( 'synlig', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN synlig tinyint(1) NOT NULL DEFAULT 1 AFTER slug', $t ) );
            }
            if ( ! in_array( 'downloads', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN downloads bigint(20) unsigned NOT NULL DEFAULT 0', $t ) );
            }
            if ( ! in_array( 'vis_markor', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN vis_markor tinyint(1) NOT NULL DEFAULT 1 AFTER synlig', $t ) );
            }
            // Lagret sporstatistikk (lengde, stigning, avstand spor–topp), beregnet fra
            // GPX-fila på serveren — se PeakMaps_Gpx_Stats. gpx_stats_key er tom til raden
            // er beregnet, så eksisterende topper blir plukket opp og beregnet etter tur.
            if ( ! in_array( 'lengde_m', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN lengde_m float DEFAULT NULL', $t ) );
            }
            if ( ! in_array( 'stigning_m', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN stigning_m float DEFAULT NULL', $t ) );
            }
            if ( ! in_array( 'spor_avstand_m', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN spor_avstand_m float DEFAULT NULL', $t ) );
            }
            if ( ! in_array( 'bratthet_pct', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN bratthet_pct float DEFAULT NULL', $t ) );
            }
            if ( ! in_array( 'hoyfjell_m', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN hoyfjell_m float DEFAULT NULL', $t ) );
            }
            if ( ! in_array( 'gpx_status', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN gpx_status tinyint(1) NOT NULL DEFAULT 0', $t ) );
            }
            if ( ! in_array( 'gpx_stats_key', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD COLUMN gpx_stats_key varchar(32) NOT NULL DEFAULT ''", $t ) );
            }
            if ( ! in_array( 'gpx_stats_note', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD COLUMN gpx_stats_note varchar(255) NOT NULL DEFAULT ''", $t ) );
            }
            if ( ! in_array( 'gpx_file_sig', $existing, true ) ) {
                $wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD COLUMN gpx_file_sig varchar(40) NOT NULL DEFAULT ''", $t ) );
            }
            // Legg til manglende indekser. dbDelta() over skal normalt allerede ha lagt
            // til uq_slug/idx_fylke/idx_synlig hvis de manglet (de står i CREATE TABLE-
            // definisjonen), men dbDelta har historisk vært upålitelig for å legge til
            // nye indekser i enkelte miljøer — dette er et sikkerhetsnett. I stedet for å
            // kjøre ALTER TABLE ubetinget og stole på at MySQL sin "duplicate key"-feil
            // blir ignorert, sjekkes eksisterende indekser eksplisitt først.
            $existing_idx = $wpdb->get_col( $wpdb->prepare( 'SHOW INDEX FROM %i', $t ), 2 ); // kolonne 2 = Key_name
            if ( ! $existing_idx || ! in_array( 'uq_slug', $existing_idx, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD UNIQUE KEY uq_slug (slug)', $t ) );
            }
            if ( ! $existing_idx || ! in_array( 'idx_fylke', $existing_idx, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD KEY idx_fylke (fylke(80))', $t ) );
            }
            if ( ! $existing_idx || ! in_array( 'idx_synlig', $existing_idx, true ) ) {
                $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD KEY idx_synlig (synlig)', $t ) );
            }
        }
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

        update_option( self::DB_OPTION, self::DB_VERSION );

        // Lets an add-on (e.g. PeakMaps Pro) run its own ALTER TABLE statements to add
        // and maintain its own extra columns on this table, without this free plugin
        // needing to know their names or ever defining them itself.
        do_action( 'peakmaps_after_db_install', $t, $wpdb );
    }

    /** Sjekker om tabellen trenger installasjon/oppgradering. */
    public static function needs_install() {
        return get_option( self::DB_OPTION ) !== self::DB_VERSION;
    }

    /**
     * Build a WHERE clause + params for a comma-separated list filter (kommune/fylke).
     * Supports "__empty__" (rows with no value) and a leading "!" to negate (NOT IN).
     * When negating, rows with an empty/NULL value stay visible.
     * Returns array($sql, $params_array) or null.
     */
    private static function list_clause( $col, $value ) {
        global $wpdb;
        $value = (string) $value;
        if ( $value === '__empty__' ) {
            return array( "(TRIM(IFNULL($col,'')) = '' OR $col = '0')", array() );
        }
        $negate = false;
        if ( isset( $value[0] ) && $value[0] === '!' ) {
            $negate = true;
            $value  = substr( $value, 1 );
        }
        $items = array_values( array_filter(
            array_map( 'trim', explode( ',', $value ) ),
            function ( $v ) { return $v !== ''; }
        ) );
        if ( ! $items ) {
            return null;
        }
        // Token-match: en topp kan være lagret med flere kommuner/fylker i samme felt
        // (f.eks. en grensetopp som "Rogaland, Vestland"). Normaliser feltet til komma-
        // separerte ledd (godta også ; og / som skilletegn, med/uten mellomrom) og pakk
        // inn i komma, slik at én enkelt verdi kan matches som ett helt ledd – ikke
        // som delstreng (så "Troms" ikke matcher "Troms og Finnmark").
        $norm   = "CONCAT(',', REPLACE(REPLACE(REPLACE(REPLACE(IFNULL($col,''), ';', ','), '/', ','), ', ', ','), ' ,', ','), ',')";
        $likes  = array();
        $params = array();
        foreach ( $items as $it ) {
            $likes[]  = "$norm LIKE %s";
            $params[] = '%,' . $wpdb->esc_like( $it ) . ',%';
        }
        $match = '(' . implode( ' OR ', $likes ) . ')';
        if ( $negate ) {
            // Behold tomme felt ved negasjon (som før); ekskluder bare de som matcher.
            return array( "( IFNULL($col,'') = '' OR NOT $match )", $params );
        }
        return array( $match, $params );
    }

    /**
     * Build a WHERE clause + param for a free-text column filter that also understands
     * numeric comparisons and wildcards. Public so an add-on (e.g. PeakMaps Pro, for its
     * own custom fields) can reuse this exact matching logic for its own columns without
     * duplicating it.
     *
     * Supports a leading "!" to negate (exclude matches). Rows with an empty/NULL value
     * stay visible when negating. Returns array($sql, $param) or null if empty.
     */
    public static function field_clause( $col, $value ) {
        $value = trim( (string) $value );
        // Some editors HTML-encode the operators (e.g. classic editor turning < into &lt;)
        $value = str_replace(
            array( '&lt;', '&#60;', '&#060;', '&gt;', '&#62;', '&#062;' ),
            array( '<', '<', '<', '>', '>', '>' ),
            $value
        );
        if ( $value === '' ) {
            return null;
        }

        // Numeric comparison for fields that contain numbers:  >  <  >=  <=
        // e.g. "> 1000", "<=500", ">1234,5"  (comma or dot = decimal mark).
        // Only rows whose value is a clean number are matched; empty/text never match.
        if ( preg_match( '/^(<=|>=|<|>)\s*(-?[0-9]+(?:[.,][0-9]+)?)\s*$/', $value, $m ) ) {
            $op    = $m[1];
            $num   = (float) str_replace( ',', '.', $m[2] );
            $guard = "IFNULL($col,'') REGEXP '^[[:space:]]*-?[0-9]+([.,][0-9]+)?[[:space:]]*\$'";
            $expr  = "CAST(REPLACE(REPLACE($col,' ',''),',','.') AS DECIMAL(20,6))";
            return array( "( $guard AND $expr $op %f )", $num );
        }

        $negate = false;
        if ( isset( $value[0] ) && $value[0] === '!' ) {
            $negate = true;
            $value  = ltrim( substr( $value, 1 ) );
        }
        if ( $value === '' ) {
            return null;
        }
        $like = self::wildcard_to_sql( $value );
        if ( $negate ) {
            // Exclude matches; keep rows where the field is empty/NULL.
            return array( "( IFNULL($col,'') NOT LIKE %s )", $like );
        }
        return array( "$col LIKE %s", $like );
    }

    /**
     * Konverterer wildcard-mønster til SQL LIKE-streng.
     * Wildcard: * = ett eller flere tegn, ? = ett tegn.
     * Uten wildcard: omslutter med % for «inneholder»-søk.
     *
     * Eksempel:
     *   "såta*"  →  LIKE 'såta%'
     *   "s??a"   →  LIKE 's__a'
     *   "sæter"  →  LIKE '%sæter%'
     */
    public static function wildcard_to_sql( $pattern ) {
        global $wpdb;
        $has_wildcard = ( strpos( $pattern, '*' ) !== false || strpos( $pattern, '?' ) !== false );
        if ( ! $has_wildcard ) {
            // Vanlig inneholder-søk
            return '%' . $wpdb->esc_like( $pattern ) . '%';
        }
        // Bygg wildcard-mønster: escape SQL-spesialtegn, deretter konverter * og ?
        $result = '';
        for ( $i = 0; $i < mb_strlen( $pattern, 'UTF-8' ); $i++ ) {
            $c = mb_substr( $pattern, $i, 1, 'UTF-8' );
            if ( $c === '*' ) {
                $result .= '%';
            } elseif ( $c === '?' ) {
                $result .= '_';
            } elseif ( $c === '%' || $c === '_' || $c === '\\' ) {
                $result .= '\\' . $c; // escape SQL-wildcard
            } else {
                $result .= $c;
            }
        }
        return $result;
    }

    /** Saniterer en slug: lowercase, beholder æøå, erstatter ugyldig med bindestrek. */
    public static function sanitize_slug( $raw ) {
        $slug = mb_strtolower( trim( $raw ), 'UTF-8' );
        // Unicode-escape for æ=\x{00E6}  ø=\x{00F8}  å=\x{00E5}
        $slug = preg_replace( '/[^a-z0-9\x{00E6}\x{00F8}\x{00E5}\-]/u', '-', $slug );
        $slug = preg_replace( '/-+/', '-', $slug );
        return trim( $slug, '-' );
    }

    /** Genererer en unik URL-slug fra toppennavn. */
    public static function unique_slug( $name ) {
        // Behold æøå — erstatt bare tegn som ikke er bokstaver/tall/bindestrek
        $slug = mb_strtolower( trim( $name ), 'UTF-8' );
        $slug = preg_replace( '/[^a-z0-9\x{00E6}\x{00F8}\x{00E5}\-]/u', '-', $slug );
        $slug = preg_replace( '/-+/',              '-', $slug );
        $slug = trim( $slug, '-' );
        if ( ! $slug ) { $slug = 'topp'; }

        // Gjør slugen unik i DB
        global $wpdb;
        $t       = self::table();
        $base    = $slug;
        $counter = 2;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API; must reflect the current live set of slugs, so not cached.
        while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE slug = %s LIMIT 1', $t, $slug ) ) ) {
            $slug = $base . '-' . $counter++;
        }
        return $slug;
    }

    /** Parser høyde fra tekst ("1022 moh", "1022", "1 022"). */
    public static function parse_elevation( $text ) {
        $clean = preg_replace( '/[\s\xc2\xa0]/', '', $text ); // fjern mellomrom inkl. nbsp
        if ( preg_match( '/(\d+(?:[.,]\d+)?)/', $clean, $m ) ) {
            return (float) str_replace( ',', '.', $m[1] );
        }
        return null;
    }

    // -------------------------------------------------------------------------
    // Spørringer
    // -------------------------------------------------------------------------

    /**
     * Hent topper med valgfrie filter.
     *
     * @param array $f {
     *   'kommune'   => 'Bergen,Voss',
     *   'fylke'     => 'Vestland',
     *   'min_hoyde' => 1000,
     *   'max_hoyde' => 2000,
     *   'sok'       => 'gausta',
     *   'sorter'    => 'hoyde_m',   // name|hoyde_m|kommune|fylke
     *   'retning'   => 'desc',      // asc|desc
     *   'grense'    => 100,
     *   'offset'    => 0,
     * }
     */
    /**
     * STR_TO_DATE-mønster for Besøkt-sortering, ut fra valgt datoformat.
     * Hvert format prøver 4- og 2-sifret år der det gir mening.
     */
    public static function date_sort_patterns( $fmt ) {
        $map = array(
            'dd.mm.yyyy' => array( '%d.%m.%Y', '%d.%m.%y' ),
            'dd.mm.yy'   => array( '%d.%m.%y', '%d.%m.%Y' ),
            'dd/mm/yyyy' => array( '%d/%m/%Y', '%d/%m/%y' ),
            'mm/dd/yyyy' => array( '%m/%d/%Y', '%m/%d/%y' ),
            'yyyy-mm-dd' => array( '%Y-%m-%d' ),
        );
        return isset( $map[ $fmt ] ) ? $map[ $fmt ] : $map['dd.mm.yyyy'];
    }

    /**
     * Finn beste tilgjengelige kollasjon som sorterer norsk riktig (æ, ø, å sist).
     * Prøver nyeste/mest korrekte først, faller tilbake til dansk (samme æøå-rekkefølge),
     * og til '' (ingen) dersom ingen finnes. Resultatet caches.
     */
    private static function nb_collation() {
        static $cached = null;
        if ( $cached !== null ) { return $cached; }
        $t = get_transient( 'peakmaps_nb_collation' );
        if ( is_string( $t ) ) { return $cached = $t; }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- fully static query string (no interpolation at all); the result is cached in the 'peakmaps_nb_collation' transient checked just above, and set further below.
        $have = (array) $wpdb->get_col(
            "SELECT COLLATION_NAME FROM information_schema.COLLATIONS WHERE CHARACTER_SET_NAME = 'utf8mb4'"
        );
        $coll = '';
        foreach ( array(
            'utf8mb4_nb_icu_ai_ci',   // MariaDB 10.10+ (ICU, norsk bokmål)
            'utf8mb4_nb_0900_ai_ci',  // MySQL 8.0 (norsk bokmål)
            'utf8mb4_da_0900_ai_ci',  // MySQL 8.0 (dansk – samme æøå-rekkefølge)
            'utf8mb4_danish_ci',      // utbredt eldre dansk-sortering (æøå sist)
        ) as $c ) {
            if ( in_array( $c, $have, true ) ) { $coll = $c; break; }
        }
        set_transient( 'peakmaps_nb_collation', $coll, WEEK_IN_SECONDS );
        return $cached = $coll;
    }

    /**
     * Collects extra WHERE conditions contributed by add-ons, and builds the SQL for them
     * HERE — an add-on never supplies SQL text of its own.
     *
     * The 'peakmaps_query_conditions' filter returns a list of structured conditions:
     *
     *     $conditions[] = array( 'column' => 'ex1', 'value' => '>1000' );              // numeric/wildcard text
     *     $conditions[] = array( 'column' => 'ex2', 'value' => 'a,b', 'match' => 'list' ); // comma-separated list
     *
     * Every condition is validated before any of it reaches a query:
     *   - 'column' must be a bare [A-Za-z0-9_] identifier, AND must be a column the add-on
     *     has actually registered (peakmaps_selectable_columns) — so a callback cannot
     *     reach a column it never declared.
     *   - The SQL fragment itself is then produced by this class's own field_clause() /
     *     list_clause(), which bind every value through %s/%f placeholders.
     *
     * This deliberately replaces the older "return your own SQL string" extension point:
     * that made every add-on a potential SQL-injection surface, and meant this plugin
     * running query text it had no way to validate. Same principle as peakmaps_build_attrs()
     * for HTML attributes — the extension declares intent, this plugin renders it safely.
     *
     * @param array $f Current filter args.
     * @return array array( $where_fragments, $params )
     */
    private static function addon_conditions( $f ) {
        $where  = array();
        $params = array();

        $conditions = apply_filters( 'peakmaps_query_conditions', array(), $f );
        if ( ! is_array( $conditions ) || ! $conditions ) {
            return array( $where, $params );
        }

        $known = apply_filters( 'peakmaps_selectable_columns', array( 'id','name','link_url','position','gpx_url','hoyde_tekst',
            'hoyde_m','kommune','fylke','besokt','slug','synlig' ) );
        $known = array_filter( (array) $known, static function( $c ) {
            return is_string( $c ) && preg_match( '/^[A-Za-z0-9_]+$/', $c );
        } );

        foreach ( $conditions as $cond ) {
            if ( ! is_array( $cond ) || ! isset( $cond['column'] ) ) { continue; }
            $col = (string) $cond['column'];
            if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $col ) ) { continue; } // never interpolate anything else
            if ( ! in_array( $col, $known, true ) ) { continue; }          // must be a declared column

            $value = isset( $cond['value'] ) ? $cond['value'] : '';
            if ( is_array( $value ) || is_object( $value ) || (string) $value === '' ) { continue; }

            $clause = ( isset( $cond['match'] ) && 'list' === $cond['match'] )
                ? self::list_clause( $col, (string) $value )
                : self::field_clause( $col, (string) $value );

            if ( $clause ) {
                $where[] = $clause[0];
                // list_clause() returns an array of params; field_clause() a single value.
                if ( is_array( $clause[1] ) ) {
                    $params = array_merge( $params, $clause[1] );
                } else {
                    $params[] = $clause[1];
                }
            }
        }
        return array( $where, $params );
    }

    public static function query( $f = array() ) {
        global $wpdb;
        $t      = self::table();
        $where  = array( '1=1' );
        $params = array();

        // Vis bare synlige som standard; bruk synlig='all' for å hente alle
        if ( ! isset( $f['synlig'] ) || $f['synlig'] !== 'all' ) {
            $synlig_val = isset( $f['synlig'] ) ? intval( $f['synlig'] ) : 1;
            $where[]    = 'synlig = ' . $synlig_val;
        }

        if ( ! empty( $f['kommune'] ) ) {
            $cl = self::list_clause( 'kommune', $f['kommune'] );
            if ( $cl ) { $where[] = $cl[0]; $params = array_merge( $params, $cl[1] ); }
        }
        if ( ! empty( $f['fylke'] ) ) {
            $cl = self::list_clause( 'fylke', $f['fylke'] );
            if ( $cl ) { $where[] = $cl[0]; $params = array_merge( $params, $cl[1] ); }
        }
        if ( isset( $f['min_hoyde'] ) && $f['min_hoyde'] !== '' ) {
            $where[]  = 'hoyde_m >= %f';
            $params[] = (float) $f['min_hoyde'];
        }
        if ( isset( $f['max_hoyde'] ) && $f['max_hoyde'] !== '' ) {
            $where[]  = 'hoyde_m <= %f';
            $params[] = (float) $f['max_hoyde'];
        }
        if ( isset( $f['min_lengde'] ) && $f['min_lengde'] !== '' ) {
            $where[]  = 'lengde_m >= %f';
            $params[] = (float) $f['min_lengde'];
        }
        if ( isset( $f['max_lengde'] ) && $f['max_lengde'] !== '' ) {
            $where[]  = 'lengde_m <= %f';
            $params[] = (float) $f['max_lengde'];
        }
        if ( ! empty( $f['sok'] ) ) {
            $where[]  = 'name LIKE %s';
            $params[] = '%' . $wpdb->esc_like( $f['sok'] ) . '%';
        }
        // Generelt søk — OR på tvers av navn, kommune, fylke og slug
        if ( ! empty( $f['q'] ) ) {
            $like      = '%' . $wpdb->esc_like( $f['q'] ) . '%';
            $where[]   = '(name LIKE %s OR kommune LIKE %s OR fylke LIKE %s OR slug LIKE %s)';
            $params[]  = $like; $params[] = $like; $params[] = $like; $params[] = $like;
        }
        // Besøkt-filter: 'ja' = dato utfylt, 'nei' = tomt
        if ( ! empty( $f['besokt'] ) ) {
            if ( $f['besokt'] === 'ja' || $f['besokt'] === 'yes' || $f['besokt'] === '1' ) {
                $where[] = "(besokt IS NOT NULL AND TRIM(besokt) <> '' AND besokt <> '0')";
            } elseif ( $f['besokt'] === 'nei' || $f['besokt'] === 'no' || $f['besokt'] === '0' ) {
                $where[] = "(besokt IS NULL OR TRIM(besokt) = '' OR besokt = '0')";
            }
        }
        // Extra WHERE conditions from add-ons (e.g. PeakMaps Pro's custom fields). The add-on
        // supplies structured column/value pairs; the SQL is built and bound here, by us —
        // see addon_conditions() for why it is not "return your own SQL string".
        list( $addon_where, $addon_params ) = self::addon_conditions( $f );
        $where  = array_merge( $where, $addon_where );
        $params = array_merge( $params, $addon_params );
        // As with $select below: the allow-list is filterable (an add-on registers its own
        // sortable columns through it), so it can't be trusted on its own. Scrub it down to
        // plain identifiers first, so $sorter — which is interpolated into ORDER BY, where
        // $wpdb->prepare() placeholders cannot be used — can only ever be a bare column name.
        $allowed_sort = apply_filters( 'peakmaps_sortable_columns', array( 'name', 'hoyde_m', 'kommune', 'fylke', 'opprettet', 'besokt',
            'slug', 'downloads', 'synlig', 'lengde_m', 'stigning_m' ) );
        $allowed_sort = array_filter( (array) $allowed_sort, static function( $col ) {
            return is_string( $col ) && preg_match( '/^[A-Za-z0-9_]+$/', $col );
        } );
        $sorter_raw   = isset( $f['sorter'] ) ? $f['sorter'] : 'hoyde_m';
        $sorter       = in_array( $sorter_raw, $allowed_sort, true ) ? $sorter_raw : 'hoyde_m';
        $retning      = ( isset( $f['retning'] ) && strtolower( $f['retning'] ) === 'asc' ) ? 'ASC' : 'DESC';

        // Norsk-riktig tekstsortering: bruk en kollasjon som setter æ/ø/å sist (om tilgjengelig).
        $coll = self::nb_collation();
        $txt  = function( $col ) use ( $coll ) {
            return $coll ? "CONVERT($col USING utf8mb4) COLLATE $coll" : $col;
        };

        $grense = min( 100000, max( 1, intval( $f['grense'] ?? 200 ) ) );
        $offset = max( 0, intval( $f['offset'] ?? 0 ) );

        // Besokt er tekst-dato (dd.mm.åå / dd.mm.åååå) — bruk STR_TO_DATE for riktig sortering
        // NULLS last: tomme besokt-felt havner alltid sist uavhengig av retning
        if ( $sorter === 'besokt' ) {
            // Datoformat for Besøkt-feltet styres av innstillingen 'date_format'.
            // %% = escaped % for wpdb->prepare() (unngår at %d/%m/%Y blir tolket som plassholdere)
            $opt   = get_option( 'peakmaps_kart_defaults', array() );
            $dfmt  = ( is_array( $opt ) && ! empty( $opt['date_format'] ) ) ? $opt['date_format'] : 'dd.mm.yyyy';
            $coal  = array();
            foreach ( self::date_sort_patterns( $dfmt ) as $p ) {
                $coal[] = "STR_TO_DATE(besokt, '" . str_replace( '%', '%%', $p ) . "')";
            }
            $order_expr = "COALESCE( " . implode( ', ', $coal ) . " ) $retning, besokt $retning";
        } else {
            $text_cols = array( 'name', 'kommune', 'fylke', 'slug' );

            // An add-on's own sortable column (registered via peakmaps_sortable_columns)
            // declares its TYPE here, not an SQL expression — this plugin then builds the
            // ORDER BY itself. Recognized: 'text' (locale-aware text sort), 'number'
            // (numeric), 'mixed' (clean numbers sort numerically, everything else as text —
            // right for a free-text field that usually holds numbers). Anything else falls
            // back to a plain column sort. $sorter is already whitelist- and regex-checked
            // above, so only a bare column name can ever reach the expressions below.
            $type = apply_filters( 'peakmaps_sortable_column_type', '', $sorter );
            if ( ! in_array( $type, array( 'text', 'number', 'mixed' ), true ) ) {
                $type = in_array( $sorter, $text_cols, true ) ? 'text' : '';
            }

            if ( 'text' === $type ) {
                $order_expr = $txt( $sorter ) . " $retning";
            } elseif ( 'mixed' === $type ) {
                // CASE-guard keeps MySQL from warning on the non-numeric rows.
                $num        = "CAST(CASE WHEN IFNULL($sorter,'') REGEXP '^[[:space:]]*-?[0-9]+([.,][0-9]+)?[[:space:]]*$' THEN REPLACE(REPLACE($sorter,' ',''),',','.') ELSE NULL END AS DECIMAL(20,6))";
                $order_expr = "$num $retning, " . $txt( $sorter ) . " $retning";
            } elseif ( 'number' === $type || in_array( $sorter, array( 'lengde_m', 'stigning_m', 'bratthet_pct' ), true ) ) {
                // Peaks without a value (no track) last, in both directions — also for an
                // add-on's numeric column.
                $order_expr = "($sorter IS NULL) ASC, $sorter $retning";
            } else {
                $order_expr = "$sorter $retning";
            }
        }

        $where_sql = implode( ' AND ', $where );
        // Every $where_sql fragment is produced by this class itself (list_clause()/
        // field_clause()), which bind their values through %s/%f placeholders in $params —
        // no add-on supplies SQL text. $order_expr is built only from a column name that has
        // been both allow-listed and regex-checked as a bare identifier above, plus hardcoded
        // ASC/DESC and locale-collation expressions. The table name is bound through the %i
        // placeholder ($t, first argument); all real values are bound through $params.
        // We always SELECT * (the peaks table is small); callers read only the columns they
        // need from each row, so there is no dynamic column list to build here.
        $params = array_merge( array( $t ), $params, array( $grense, $offset ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $where_sql/$order_expr contain only %s/%f placeholders and allow-listed, regex-checked identifiers (see above); a variable-length WHERE and a conditional ORDER BY cannot be expressed as a single literal template. The replacement count is a false positive: all args are passed as one $params array. Our own custom table, no WP API to query it through; results vary per filter/page so a blanket cache would rarely hit.
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE $where_sql ORDER BY $order_expr LIMIT %d OFFSET %d", $params ), ARRAY_A );
    }

    /** Teller rader med samme filter som query(), uten LIMIT. */
    public static function count( $f = array() ) {
        global $wpdb;
        $t     = self::table();
        $where = array( '1=1' );
        $p     = array();

        if ( ! isset( $f['synlig'] ) || $f['synlig'] !== 'all' ) {
            $synlig_val = isset( $f['synlig'] ) ? intval( $f['synlig'] ) : 1;
            $where[]    = 'synlig = ' . $synlig_val;
        }

        if ( ! empty( $f['kommune'] ) ) {
            $cl = self::list_clause( 'kommune', $f['kommune'] );
            if ( $cl ) { $where[] = $cl[0]; $p = array_merge( $p, $cl[1] ); }
        }
        if ( ! empty( $f['fylke'] ) ) {
            $cl = self::list_clause( 'fylke', $f['fylke'] );
            if ( $cl ) { $where[] = $cl[0]; $p = array_merge( $p, $cl[1] ); }
        }
        if ( isset( $f['min_hoyde'] ) && $f['min_hoyde'] !== '' ) { $where[] = 'hoyde_m >= %f'; $p[] = (float) $f['min_hoyde']; }
        if ( isset( $f['max_hoyde'] ) && $f['max_hoyde'] !== '' ) { $where[] = 'hoyde_m <= %f'; $p[] = (float) $f['max_hoyde']; }
        if ( isset( $f['min_lengde'] ) && $f['min_lengde'] !== '' ) { $where[] = 'lengde_m >= %f'; $p[] = (float) $f['min_lengde']; }
        if ( isset( $f['max_lengde'] ) && $f['max_lengde'] !== '' ) { $where[] = 'lengde_m <= %f'; $p[] = (float) $f['max_lengde']; }
        if ( ! empty( $f['sok'] ) )          { $where[] = 'name LIKE %s';  $p[] = '%' . $wpdb->esc_like( $f['sok'] ) . '%'; }
        if ( ! empty( $f['q'] ) ) {
            $like = '%' . $wpdb->esc_like( $f['q'] ) . '%';
            $where[] = '(name LIKE %s OR kommune LIKE %s OR fylke LIKE %s OR slug LIKE %s)';
            $p[] = $like; $p[] = $like; $p[] = $like; $p[] = $like;
        }
        if ( ! empty( $f['besokt'] ) ) {
            if ( $f['besokt'] === 'ja' || $f['besokt'] === 'yes' || $f['besokt'] === '1' ) {
                $where[] = "(besokt IS NOT NULL AND TRIM(besokt) <> '' AND besokt <> '0')";
            } elseif ( $f['besokt'] === 'nei' || $f['besokt'] === 'no' || $f['besokt'] === '0' ) {
                $where[] = "(besokt IS NULL OR TRIM(besokt) = '' OR besokt = '0')";
            }
        }
        // Same extension point as query() above — must stay in sync with it so counts match
        // the actual filtered result set. The add-on supplies structured column/value pairs;
        // the SQL is built and bound here (see addon_conditions()).
        list( $addon_where, $addon_params ) = self::addon_conditions( $f );
        $where = array_merge( $where, $addon_where );
        $p     = array_merge( $p, $addon_params );

        // Every $where fragment is produced by this class itself (list_clause()/field_clause()),
        // which bind their values through %s/%f placeholders in $p; no add-on supplies SQL text.
        // The table name is bound through %i, with $t as the first prepare() argument.
        $where_sql = implode( ' AND ', $where );
        $p         = array_merge( array( $t ), $p );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $where_sql contains only %s/%f placeholders and hardcoded/allow-listed identifiers (see above); a variable-length WHERE cannot be expressed as a single literal template. Our own custom table with no WP API to query it through; the count varies per filter so a blanket cache would rarely hit.
        return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE $where_sql", $p ) );
    }

    const CACHE_KEY = 'peakmaps_filter_options';
    /** The municipality and county lists of the table filters (see distinct_tokens()). */
    const LISTS_KEY = 'peakmaps_token_lists';

    /** Tøm cache for filtervalg + side-cache (kalles ved dataendring). */
    public static function clear_caches() {
        delete_transient( self::CACHE_KEY );
        delete_transient( self::LISTS_KEY );
        self::purge_page_cache();
    }

    /**
     * Tøm side-cachen hos vanlige caching-plugins når topp-data endrer seg.
     * Kalles bare ved faktiske endringer (via clear_caches), aldri ved lesing.
     * Hvert kall er vaktet med function_exists/class_exists, så ingenting feiler
     * om den aktuelle pluginen ikke er aktiv.
     */
    public static function purge_page_cache() {
        // Page-cache plugins usually keep a separate copy of each page for phones; every call
        // below empties the whole cache, mobile copies included. Each is only reached when that
        // plugin is active (function_exists / class_exists, or an action nobody else listens to).
        // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- these are the cache plugins' own hooks (their documented way to trigger a purge); they aren't hooks this plugin defines, so they can't carry our prefix.
        // WP-Optimize
        if ( function_exists( 'WP_Optimize' ) && is_object( WP_Optimize() ) && method_exists( WP_Optimize(), 'get_page_cache' ) ) {
            $pc = WP_Optimize()->get_page_cache();
            if ( is_object( $pc ) && method_exists( $pc, 'purge' ) ) { $pc->purge(); }
        } elseif ( function_exists( 'wpo_cache_flush' ) ) {
            wpo_cache_flush();
        } elseif ( class_exists( 'WPO_Page_Cache' ) && method_exists( 'WPO_Page_Cache', 'delete_cache' ) ) {
            \WPO_Page_Cache::delete_cache();
        }
        if ( function_exists( 'rocket_clean_domain' ) )      { rocket_clean_domain(); }      // WP Rocket
        if ( function_exists( 'w3tc_flush_all' ) )           { w3tc_flush_all(); }           // W3 Total Cache
        if ( function_exists( 'wp_cache_clear_cache' ) )     { wp_cache_clear_cache(); }     // WP Super Cache
        if ( function_exists( 'sg_cachepress_purge_cache' ) ) { sg_cachepress_purge_cache(); } // SiteGround Speed Optimizer
        if ( class_exists( 'comet_cache' ) && method_exists( 'comet_cache', 'clear' ) ) { \comet_cache::clear(); } // Comet Cache
        if ( class_exists( 'WpeCommon' ) ) {                                                  // WP Engine
            if ( method_exists( 'WpeCommon', 'purge_memcached' ) )     { \WpeCommon::purge_memcached(); }
            if ( method_exists( 'WpeCommon', 'purge_varnish_cache' ) ) { \WpeCommon::purge_varnish_cache(); }
        }
        do_action( 'litespeed_purge_all' );                  // LiteSpeed Cache
        do_action( 'wpfc_clear_all_cache' );                 // WP Fastest Cache
        do_action( 'cache_enabler_clear_complete_cache' );   // Cache Enabler
        do_action( 'breeze_clear_all_cache' );               // Breeze (Cloudways)
        do_action( 'wphb_clear_page_cache' );                // Hummingbird
        do_action( 'rt_nginx_helper_purge_all' );            // Nginx Helper
        do_action( 'swcfpc_purge_cache' );                   // Super Page Cache for Cloudflare
        // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        // La andre hekte seg på egen tømming
        do_action( 'peakmaps_peaks_changed' );
    }

    /** Les en enkelt verdi fra kart-innstillingene (option peakmaps_kart_defaults). Trygt på frontend. */
    public static function setting( $key, $default = '' ) {
        $opts = get_option( 'peakmaps_kart_defaults', array() );
        return ( is_array( $opts ) && isset( $opts[ $key ] ) ) ? $opts[ $key ] : $default;
    }

    /** Returnerer alle unike kommuner i databasen, sortert. */
    public static function get_kommuner( $scope_fylke = '', $visible_only = false ) {
        return self::distinct_tokens( 'kommune', $scope_fylke ? array( 'fylke', $scope_fylke ) : null, $visible_only );
    }

    /** Returnerer alle unike fylke i databasen, sortert. */
    public static function get_fylker( $visible_only = false ) {
        return self::distinct_tokens( 'fylke', null, $visible_only );
    }

    /**
     * Hent unike, INDIVIDUELLE ledd fra et flerverdi-felt (kommune/fylke).
     *
     * En grensetopp kan være lagret med flere verdier i samme felt, f.eks.
     * fylke = "Rogaland,Telemark". For at nedtrekkslistene (og filteret som
     * bygger på dem) skal vise hvert fylke/kommune for seg, deler vi opp på
     * de samme skilletegnene som filteret normaliserer ( , ; / ), trimmer,
     * og fjerner duplikater (uten hensyn til store/små bokstaver). Slik dukker
     * "Telemark" opp som ett valg selv om toppen er lagret som "Rogaland,Telemark".
     */
    /**
     * @param string     $col        'kommune' eller 'fylke'.
     * @param array|null $scope      Valgfri [$scope_col, $scope_val] — begrenser hvilke rader
     *                                verdiene hentes fra, med samme flerverdi-matching som
     *                                selve filteret (list_clause()). Brukt til f.eks. å vise
     *                                bare kommuner som faktisk finnes i et forhåndssatt fylke,
     *                                i stedet for alle kommuner i hele databasen.
     */
    private static function distinct_tokens( $col, $scope = null, $visible_only = false ) {
        // Kept for the rest of the request (a page with three tables asks three times) and in
        // a transient that clear_caches() empties whenever peaks change.
        static $memo = array();
        $key = ( 'fylke' === $col ? 'fylke' : 'kommune' ) . '|' . ( is_array( $scope ) ? $scope[0] . '=' . ( is_array( $scope[1] ) ? implode( ',', $scope[1] ) : (string) $scope[1] ) : '' ) . ( $visible_only ? '|v' : '' );
        if ( isset( $memo[ $key ] ) ) { return $memo[ $key ]; }
        $stored = get_transient( self::LISTS_KEY );
        if ( is_array( $stored ) && isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) ) {
            return $memo[ $key ] = $stored[ $key ];
        }
        $list   = self::distinct_tokens_query( $col, $scope, $visible_only );
        $stored = is_array( $stored ) && count( $stored ) < 100 ? $stored : array();
        $stored[ $key ] = $list;
        set_transient( self::LISTS_KEY, $stored, 12 * HOUR_IN_SECONDS );
        return $memo[ $key ] = $list;
    }

    /** distinct_tokens() without the caching. */
    private static function distinct_tokens_query( $col, $scope = null, $visible_only = false ) {
        global $wpdb;
        $t   = self::table();
        $col = ( $col === 'fylke' ) ? 'fylke' : 'kommune';   // hviteliste kolonnenavn

        $where  = '1=1';
        $params = array();
        if ( is_array( $scope ) && ! empty( $scope[1] ) ) {
            $scope_col = ( $scope[0] === 'fylke' ) ? 'fylke' : 'kommune';   // hviteliste kolonnenavn
            $clause    = self::list_clause( $scope_col, $scope[1] );
            if ( $clause ) { $where = $clause[0]; $params = array_merge( $params, $clause[1] ); }
        }
        // The table's filters list only what the table can show: a municipality whose peaks
        // are all hidden gave "No peaks found" when picked.
        if ( $visible_only ) { $where = '(' . $where . ') AND synlig = 1'; }
        // $col is whitelisted to exactly 'kommune' or 'fylke' above, and $where is either
        // '1=1' or list_clause() output (which binds its values via %s placeholders in
        // $params) — never raw user input. The table name is bound through %i, with $t as the
        // first prepare() argument.
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- see above; $col is one of two hardcoded column names and $where holds only placeholders/literals, so neither can carry injection; the optional scope filter makes this a variable-length WHERE that cannot be a single literal template. Our own custom table with no WP API to query it through; results feed a transient-cached dropdown (see callers), and vary per scope.
        $rows = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT $col FROM %i WHERE $where", array_merge( array( $t ), $params ) ) );

        $has_empty = false;
        $empty_val = '';
        $tokens    = array();   // nøkkel (lowercase) => visningsverdi (første skrivemåte)
        foreach ( (array) $rows as $r ) {
            if ( $r === null || trim( (string) $r ) === '' || $r === '0' ) {
                if ( ! $has_empty ) { $has_empty = true; $empty_val = $r; }
                continue;
            }
            foreach ( preg_split( '/[,;\/]+/', (string) $r ) as $part ) {
                $part = trim( $part );
                if ( $part === '' || $part === '0' ) { continue; }
                $key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $part, 'UTF-8' ) : strtolower( $part );
                if ( ! isset( $tokens[ $key ] ) ) { $tokens[ $key ] = $part; }
            }
        }

        $filled = array_values( $tokens );
        // Sorter alfabetisk – locale-riktig (æ/ø/å) når intl er tilgjengelig, ellers enkel fallback.
        $collator = class_exists( 'Collator' ) ? collator_create( ( function_exists( 'peakmaps_active_lang' ) && 'es' === peakmaps_active_lang() ) ? 'es_ES' : 'nb_NO' ) : null;
        if ( $collator ) {
            collator_sort( $collator, $filled );
        } else {
            natcasesort( $filled );
            $filled = array_values( $filled );
        }

        // Behold én representant for tomme verdier først (brukt av admins «— Ingen —»-filtrering).
        if ( $has_empty ) {
            array_unshift( $filled, $empty_val );
        }
        return $filled;
    }

    /** Hent én topp fra databasen. */
    public static function get_peak( $id ) {
        global $wpdb;
        // Not cached since callers always want the current row (e.g. right after a save).
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API to query it through.
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), absint( $id ) ), ARRAY_A );
    }

    /** Sett inn ny topp. Returnerer ny ID eller false. */
    public static function insert_peak( $data ) {
        global $wpdb;
        $clean = self::sanitize_peak_data( $data );
        if ( empty( $clean['import_hash'] ) ) {
            $clean['import_hash'] = sha1( mb_strtolower( $clean['name'] ) . '|' . $clean['position'] . '|' . microtime() );
        }
        // Bruk eksplisitt slug hvis oppgitt, ellers generer fra navn
        if ( ! empty( $data['slug'] ) ) {
            $clean['slug'] = self::sanitize_slug( $data['slug'] );
        } elseif ( empty( $clean['slug'] ) ) {
            $clean['slug'] = self::unique_slug( $clean['name'] );
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->insert() is the WP-core-recommended way to insert into our own custom table; there is no WP API for a table outside WordPress's own schema, and inserts are never cached.
        $result = $wpdb->insert( self::table(), $clean );
        self::clear_caches();
        return $result ? $wpdb->insert_id : false;
    }

    /** Oppdater eksisterende topp. Returnerer true/false. */
    public static function update_peak( $id, $data ) {
        global $wpdb;
        $clean = self::sanitize_peak_data( $data );
        unset( $clean['import_hash'] ); // ikke endre hash ved redigering
        // Bruk eksplisitt slug hvis oppgitt, ellers behold eksisterende
        if ( ! empty( $data['slug'] ) ) {
            $clean['slug'] = self::sanitize_slug( $data['slug'] );
        } else {
            unset( $clean['slug'] ); // behold eksisterende slug
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->update() is the WP-core-recommended way to update our own custom table; there is no WP API for a table outside WordPress's own schema, and updates are never cached.
        $r = (bool) $wpdb->update( self::table(), $clean, array( 'id' => absint( $id ) ) );
        self::clear_caches();
        return $r;
    }

    /** Slett én topp. */
    public static function delete_peak( $id ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->delete() is the WP-core-recommended way to delete from our own custom table; there is no WP API for a table outside WordPress's own schema, and deletes are never cached.
        $r = (bool) $wpdb->delete( self::table(), array( 'id' => absint( $id ) ) );
        self::clear_caches();
        return $r;
    }

    /**
     * Lag kopier av valgte topper. Hver kopi er en ren kopi av originalen, men med
     * navnet merket "(Kopi)", en egen unik slug (f.eks. "gaustatoppen-kopi") og en unik
     * import_hash så UNIQUE-nøkkelen ikke kolliderer. Nedlastingstelleren nullstilles.
     * Returnerer antall kopier som ble laget.
     */
    public static function duplicate_peaks( $ids ) {
        global $wpdb;
        $t     = self::table();
        $count = 0;
        foreach ( (array) $ids as $id ) {
            $id = absint( $id );
            if ( ! $id ) { continue; }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API; reads the row to be duplicated, so not cached.
            $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $t, $id ), ARRAY_A );
            if ( ! $row ) { continue; }
            unset( $row['id'] );
            $new_name           = trim( (string) $row['name'] ) . ' (Kopi)';
            $row['name']        = $new_name;
            $row['slug']        = self::unique_slug( $new_name );
            $row['import_hash'] = sha1( mb_strtolower( $new_name ) . '|' . ( $row['position'] ?? '' ) . '|' . ( $row['gpx_url'] ?? '' ) . '|' . microtime( true ) . '|' . wp_rand() );
            if ( array_key_exists( 'downloads', $row ) ) { $row['downloads'] = 0; }
            if ( array_key_exists( 'opprettet', $row ) ) { $row['opprettet'] = current_time( 'mysql' ); }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->insert() is the WP-core-recommended way to insert into our own custom table; there is no WP API for a table outside WordPress's own schema, and inserts are never cached.
            if ( $wpdb->insert( $t, $row ) ) { $count++; }
        }
        if ( $count ) { self::clear_caches(); }
        return $count;
    }

    /** Saniterer og validerer data for insert/update. */
    private static function sanitize_peak_data( $data ) {
        $clean = array(
            'name'        => sanitize_text_field(  $data['name']        ?? '' ),
            'link_url'    => esc_url_raw(           $data['link_url']    ?? '' ),
            // Decimal degrees ("59.59036, 5.77685", as copied from a map app) become UTM.
            'position'    => class_exists( 'PeakMaps_Gpx_Stats' ) ? PeakMaps_Gpx_Stats::normalize_position( sanitize_text_field( $data['position'] ?? '' ) ) : sanitize_text_field( $data['position'] ?? '' ),
            'gpx_url'     => esc_url_raw(           $data['gpx_url']     ?? '' ),
            'hoyde_tekst' => sanitize_text_field(  $data['hoyde_tekst'] ?? '' ),
            'hoyde_m'     => self::parse_elevation( $data['hoyde_tekst'] ?? '' ),
            'kommune'     => sanitize_text_field(  $data['kommune']     ?? '' ),
            'fylke'       => sanitize_text_field(  $data['fylke']       ?? '' ),
            'besokt'      => sanitize_text_field(  $data['besokt']      ?? '' ),
            'synlig'      => isset( $data['synlig'] ) ? (int) $data['synlig'] : 1,
            // Vis markør når sporet tegnes. Standard på (1); bare en eksplisitt 0 slår det av.
            'vis_markor'  => isset( $data['vis_markor'] ) ? ( (int) $data['vis_markor'] ? 1 : 0 ) : 1,
        );
        // Lets an add-on (e.g. PeakMaps Pro, for its own custom fields) sanitize and add
        // its own columns from the raw $data it receives here, without this free plugin
        // knowing their names. $data is the raw, not-yet-sanitized array this method
        // itself received — each add-on remains responsible for sanitizing whatever
        // specific keys it reads from it, exactly like this method does for its own fields.
        return apply_filters( 'peakmaps_sanitize_peak_data', $clean, $data );
    }

    /** Bytt synlig-status for en topp. Returnerer ny status (0 eller 1). */
    public static function toggle_synlig( $id ) {
        global $wpdb;
        $t       = self::table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- our own custom table, no WP API; reads current status to toggle it, so not cached.
        $current = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT synlig FROM %i WHERE id = %d', $t, $id ) );
        $new     = $current ? 0 : 1;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $wpdb->update() is the WP-core-recommended way to update our own custom table; there is no WP API for a table outside WordPress's own schema, and updates are never cached.
        $wpdb->update( $t, array( 'synlig' => $new ), array( 'id' => $id ), array( '%d' ), array( '%d' ) );
        self::clear_caches();
        return $new;
    }

    /** REST-endepunkt: returner kommuner og fylke for Gutenberg-blokk-dropdown. */
    public static function rest_filter_options() {
        $cached = get_transient( self::CACHE_KEY );
        if ( $cached !== false ) {
            return rest_ensure_response( $cached );
        }
        $data = array(
            'kommuner' => self::get_kommuner(),
            'fylker'   => self::get_fylker(),
        );
        set_transient( self::CACHE_KEY, $data, HOUR_IN_SECONDS );
        return rest_ensure_response( $data );
    }

    /**
     * Formaterer et besøkt-datofelt til dd.mm.åå (alltid 2-sifret år).
     * Konverterer dd.mm.åååå → dd.mm.åå, lar andre verdier være urørt.
     */
    public static function format_besokt( $value ) {
        if ( ! $value ) { return ''; }
        // dd.mm.åååå → dd.mm.åå  (f.eks. 12.05.2023 → 12.05.23)
        return preg_replace( '/^(\d{2}\.\d{2}\.)\d{2}(\d{2})$/', '$1$2', trim( $value ) );
    }
}
