# PeakMaps — Full Changelog

`readme.txt`'s `== Changelog ==` section is trimmed to recent versions, since
WordPress.org's readme parser truncates that section at 5000 characters. This
file keeps the complete history.

= 2.9.96 =
* A GPX file on this site that is replaced by a new file with the same name — or gets a detailed «F» file next to it, or loses one — is now noticed by its size and time when the peaks list is opened, and the length, ascent and steepness of its peaks are worked out again automatically. Before, that needed the "Recalculate length and ascent" bulk action, which is still there for GPX files on other sites. (New column `gpx_file_sig`; existing peaks just get their file recorded, with no recalculation of everything at once.)

= 2.9.95 =
* The add-on hook for the elevation profile's highest point (`peakmapsProElevSummit`) also gets every peak on the map with its registered height and position, so on a hike over several peaks the right summit can be chosen (PeakMaps Pro: the highest one the track passes, not the centre peak).

= 2.9.94 =
* Hike maps over several days: a map with `view` and up to four GPX tracks (a track per day) now counts as a hike map too — every peak shown on its own, all tracks shown from the start, and the map zoomed to show them all. Before, the tracks stayed hidden while their peaks sat in a cluster.
* Fixed: the hike-map setting from 2.9.93 was reset right after the map was set up, so it only partly worked.

= 2.9.93 =
* A hike map — one GPX track, with the peaks chosen for it (`view`) or only a few peaks — shows every peak on its own from the start instead of gathering them in a cluster that had to be clicked open. The cluster button still gathers them. Overview maps cluster as before.
* The map shortcode marks maps with `view` (`data-view`), so add-ons can tell a hike map from an overview map.

= 2.9.92 =
* Peaks list on phones: the ID column no longer breaks the ID letter by letter, which stacked the text down the cell and made every row tall.

= 2.9.91 =
* A map with several peaks but a single GPX track now treats that track as the map's own, also when it belongs to another of the peaks than the centre peak (loc), or the map has no centre peak: it loads straight away and gets the elevation profile, start and finish — before, it only loaded when its peak was clicked, and the profile never showed.

= 2.9.90 =
* The settings page is divided into tabs — General, Map, Background maps and Below the map — instead of one long page. All tabs are saved together, the page comes back on the same tab after saving, and a "Settings saved" notice now shows. Add-ons can add their own tabs (`peakmaps_settings_tabs` filter, `peakmaps_settings_tab_{id}` action); sections from older add-ons appear on a "More" tab.
* The elevation graph colour moved to "Below the map", next to the elevation profile.
* Shortcode help: the settings overview describes the tabs.

= 2.9.89 =
* New filter for add-ons: `peakmaps_gpx_stats_store` lets an add-on store its own figures (in its own columns) worked out from the same elevation profile as the peak's ascent and steepness. PeakMaps Pro uses it to describe how steep a hike is in its difficulty box.

= 2.9.88 =
* New filters for add-ons: `peakmaps_gpx_stats_profile` lets an add-on replace the heights the stored ascent, steepness and high-mountain distance are worked out from (PeakMaps Pro uses it so these numbers match its Kartverket-calibrated elevation profile), and `peakmaps_gpx_stats_key_extra` marks the stored numbers as out of date when such a setting changes.

= 2.9.87 =
* Saving the settings (or changing peaks) now also empties the page cache of SiteGround Speed Optimizer, WP Fastest Cache, Cache Enabler, Breeze, Hummingbird, Nginx Helper, Comet Cache, WP Engine and Super Page Cache for Cloudflare — besides WP-Optimize, WP Rocket, W3 Total Cache, WP Super Cache and LiteSpeed. Their separate copies for phones are emptied too, so a changed setting (e.g. which figures show above the elevation profile) no longer lingers on mobile.

= 2.9.86 =
* Peaks list: the "Show N peaks" choice is remembered in the browser again (the code for it was there but never called).
* The GPX proxy now uses wp_safe_remote_get(), so it can never reach addresses on the server's own network, and is capped at the same file size as the track statistics.
* The map no longer requests "trackFF.gpx" when a peak's GPX link already points to an «F» file.
* readme: one "External services" section, now also describing the server reading GPX files for track statistics.
* Housekeeping: unused CSS and translations removed; the settings page mentions the Pro download link as text instead of a disabled checkbox.

= 2.9.85 =
* Track statistics (length, ascent, steepness, distance above 1000 m) are now always worked out from the detailed «F» variant of the GPX file when there is one (aksla.gpx → akslaF.gpx), also when the map shows the light file. A missing or unreadable F file falls back to the normal one. All peaks are recalculated automatically the next time the peaks list is opened; an F file added later is picked up by the "Recalculate length and ascent" bulk action.

= 2.9.84 =
* Track statistics now include how far the track runs above 1000 m (filter `peakmaps_gpx_high_altitude`). Existing peaks are recalculated automatically the next time the peaks list is opened. Used by PeakMaps Pro's difficulty remarks for high-mountain terrain.

= 2.9.83 =
* New settings section "Below the map": the elevation profile, its steepness colours, and each figure on the line above it — lowest and highest point, total ascent and descent, length and walking time — can be switched on and off one by one. With all of them off, the line is hidden. Existing sites keep showing what they showed before.

= 2.9.82 =
* Distance markers, direction arrows and the «km» button are only shown on maps with a single GPX track. Overview maps with many tracks no longer show them for the centre peak's track, also when a visitor has switched them on elsewhere.

= 2.9.81 =
* Elevation profile: on a narrow screen the figures above the chart (height, ascent, length, walking time) wrap onto a second line instead of being cut off.

= 2.9.80 =
* Track statistics now include steepness: the steepest 200 m of the track (up or down), worked out from the GPX file together with length and ascent. Existing peaks are recalculated automatically the next time the peaks list is opened. Used by PeakMaps Pro's difficulty grade.
* Peaks list: a table with many columns now scrolls sideways instead of running off the page.
* For add-ons: fields an add-on adds to the peak form with a `data-pm-field` attribute are loaded and saved automatically.

= 2.9.79 =
* Fixed: when two peaks share a GPX file (two summits on one hike), a peak standing on its own could lose its track because the other peak's marker was in a cluster. Visibility is now decided per file.
* Fixed: a map whose peaks all share one GPX file counted as a map with several tracks, so it did not zoom to the track or show start and finish. The map now counts distinct files.
* Fixed: switching "Show all" off again removed the tracks of peaks without a marker until the page was reloaded.
* The centre peak's track gets its km markers and profile link however it is loaded (via "Show all", a cluster, or another peak on the same file).

= 2.9.78 =
* A map with an elevation profile shows the centre peak's track from the start again, even when its marker is part of a cluster: the profile belongs to that track. Only overview maps without a profile let the centre peak's track cluster with the others (2.9.77).

= 2.9.77 =
* On an overview map with several tracks and clustering on, the centre peak's track now clusters like the others: it shows when the peak's marker stands on its own and is hidden while the marker is part of a cluster. On a peak's own map (a single track), or with `fit="yes"`, the track is still always shown.

= 2.9.76 =
* Start and finish markers are now only drawn on maps with a single GPX track. Overview maps with several tracks no longer show them.

For older versions, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).

= 2.9.75 =
* Fixed: since 2.9.70, a map with a centre peak and a fixed zoom level zoomed in to that peak's track even when the map showed many peaks and tracks. The map now only zooms to fit the track when it shows a single GPX track; maps with several tracks keep the centre peak and start zoom. New `fit="yes"` forces zoom-to-track on such maps, and `fit="no"` turns it off everywhere.
* Fixed: when the high-resolution ("F") variant of a GPX file is not a usable track, the map falls back to the normal file.

= 2.9.74 =
* New: map → profile. Pointing at the track on the map shows that spot in the elevation profile (a tap on a phone does the same); clicking the profile zooms the map to that point.
* New: a «km» button on the map shows distance markers (every 1 km; 0.5 to 10 km depending on the length) and arrows in the walking direction. Off by default; each visitor's choice is remembered. Markers that would overlap are hidden, in order along the track, so an out-and-back hike stays readable.

= 2.9.73 =
* Steepness colours and the estimated walking time in the elevation profile are now off by default. Switch them on under PeakMaps → Settings → Show / hide.

= 2.9.72 =
* New: estimated walking time (Naismith's rule: 5 km/h plus 1 hour per 600 m of ascent) next to the elevation profile's totals.
* New: the elevation profile is coloured by steepness, measured over 100 m or more so GPS noise doesn't show; a legend is shown and the hover box gives the gradient.
* New: start and finish markers on the map's own track (one marker for a round trip). All three can be switched off under Settings → Show / hide.
* Fixed: the peaks table's filters, sorting and paging did nothing for logged-in visitors, and its REST request always failed (WordPress read its "_wpnonce" parameter as its own cookie nonce).
* All inline onclick/onchange handlers removed from the admin and the peaks table; events are bound in the scripts instead.

= 2.9.71 =
* Fixed: "The link does not point to a readable GPX file" could be shown for every peak. With the high-resolution GPX setting on, an «F» variant that answered with a web page stopped the normal file from being tried; files on the site itself are now always read from disk (also outside the uploads folder), never fetched over HTTP, where some hosts' bot protection returns a challenge page instead of the file; and servers without PHP's XMLReader extension can read GPX files too. All peaks are recalculated automatically.
* The warning now says what the server actually got (HTTP status, web page or not, the first characters), so a remaining problem can be pinned down.

= 2.9.70 =
* New: a peak's map zooms to show its whole GPX track once loaded (unless the visitor has already moved the map). `fit="no"` on `[peakmaps_map]` keeps the start zoom.
* New: track length and total ascent are worked out from each peak's GPX file and stored. Peaks table: new `length` and `ascent` columns, sorting, `min_length`/`max_length` (km) and a length filter field. Existing peaks are calculated automatically the next time the admin peaks list is opened.
* New: the admin warns when a GPX file can't be read or never comes near its peak, in the list (⚠) and when saving.
* Fixed (block themes): the peaks table's filters, sorting and paging did nothing, and maps could load without their GPX tracks.
* Fixed: the track of the map's own peak disappeared when its marker joined a cluster.
* Fixed: a database error on every plugin upgrade; the table's sort arrow showed the wrong column; a duplicate "per page" selector in the admin.

= 2.9.69 =
* Peaks list in the admin: clicking a peak's name now opens it for editing, like other WordPress admin lists. The peak's own post, when it has one, opens in a new tab from a small icon after the name. The separate edit button at the end of each row is gone.

= 2.9.68 =
* The map now passes the peak's registered height (`hoyde_m`) to the browser, and the elevation profile offers add-ons a hook for the value shown as ▲. PeakMaps Pro uses it for an optional "Summit height" setting. No visible change without an add-on.

= 2.9.67 =
* Audit of the elevation profile and track drawing, every case verified in a real browser.
* Fixed: GPX files with several tracks (e.g. one per day) restarted the distance at 0 for each, so the profile drew the days on top of each other and the length/descent were wrong. Distance now runs continuously.
* Fixed: very large GPX files (~130,000+ points) drew nothing at all (call-stack overflow).
* Fixed: points at exactly 0 m elevation were dropped; below-sea-level points were drawn outside the chart.
* Fixed: gaps between track segments are no longer bridged by a straight line on the map or counted as distance.
* Fixed: a recording that never moves no longer shows an empty chart.
* New: routes (&lt;rte&gt;) with elevation get a profile when the file has no track elevation.
* Chart is sharp on high-DPI screens, uses round axis values and the site language's decimal separator, can be scrubbed by touch, and hovering is ~7× cheaper. The hover line no longer lingers after the pointer leaves.

= 2.9.66 =
* **Fixed: total ascent/descent (↑/↓) was massively overstated on GPS tracks**, the more so the denser the track. The figure was a naive sum of every point-to-point rise, so GPS elevation noise of a metre or two on each of thousands of points piled up into totals several times the real climb (a watch logging every second could read 800%+ too high). Elevation is now smoothed over a window measured in metres — widened automatically on sparse tracks — and integrated with a 2 m dead zone, so noise no longer accumulates while real hills are kept. Validated against profiles with a known climb: a 400 m ascent that previously read 862 m (1000 pts) or 3605 m (5000 pts) now reads 401 m and 399 m; average error dropped from ~200% to under 6%, and small real hills are preserved rather than flattened.
* **Fixed: a one-time stall on the first pan/zoom after a dense track loaded.** The elevation chart drew one line segment per track point — tens of thousands of them into roughly 1000 pixels — which the browser only rasterized on the next repaint. The chart now draws at most two points (the min and max) per pixel column, so a 20,000-point track behaves like a 1,000-point one. The curve is unchanged to the eye (a sharp spike still reaches full height), and the hover readout still uses the full track data.

= 2.9.65 =
* Fixed: an empty elevation-profile box could appear under the map when the GPX track had no elevation data (or when there was no track to draw). The graph block now stays hidden until a track with real elevation data is actually drawn, so it no longer sits empty under the map.

= 2.9.64 =
* New per-peak "Marker" setting. Each peak now has a "Show a marker where the track is drawn" checkbox (on by default). Turn it off for a track that isn't really a summit, and its GPX route is still drawn on the map but without a pin. Works everywhere a map is shown — the shortcode and the block.
* New <code>markers</code> parameter for the <code>[peakmaps_map]</code> shortcode. Set <code>markers="no"</code> to draw the GPX track(s) on the map without any peak markers; <code>markers="yes"</code> forces markers on even if they're hidden globally. (This is the per-map switch; the per-peak setting above is the per-track one.)
* Fixed: the elevation profile chart could render at a fixed narrow width (~100px) and never correct itself, mainly in Chrome/macOS, when it was first drawn before its container had a laid-out width. A ResizeObserver now redraws it the moment the container gets a real width.

= 2.9.62 =
* Updated plugin description on WordPress.org with full feature overview, Pro add-on details, demo links, and map tile provider information.

= 2.9.61 =
* Cleared the remaining Plugin Check warnings on our own custom-table queries. The `DESCRIBE`/`SHOW INDEX`/`ALTER TABLE` block in the installer is now wrapped in a single scoped `phpcs:disable/enable` for `WordPress.DB.DirectDatabaseQuery`, and the remaining direct reads/writes (slug checks, single-row lookups, visibility toggle, the shortcode peak lookup, and the GPX-proxy allow-list check) carry a one-line justified ignore. Added `PluginCheck.Security.DirectDB.UnescapedDBParameter` to the three genuinely-dynamic query ignores (the variable-length `WHERE` in the list/count queries and the two-value column whitelist in the filter-options query), where every value is already bound through `%s`/`%f`/`%i` placeholders. No behavioural changes — comments only.

= 2.9.60 =
* **Fixed the last "unsafe SQL calls" flagged in review: table names are now bound through `wpdb::prepare()`'s `%i` identifier placeholder** (e.g. `$wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id )`), instead of being validated and interpolated into the query text ourselves as a bare, backtick-quoted identifier. `%i` requires WordPress 6.2+, so **"Requires at least" is now 6.2** (previously 5.8). Every query that touched the peaks table was rewritten — install/upgrade (`DESCRIBE`, `SHOW INDEX`, `ALTER TABLE`), the peak list/count/filter-option queries, slug uniqueness checks, single-peak lookups, bulk actions, duplication, visibility toggling, the map shortcode's peak lookup, and the GPX proxy's SSRF allow-list check. `PeakMaps_Database::table_sql()` (the old validate-and-quote helper) is removed; `PeakMaps_Database::table()` is now used directly as the `%i` argument everywhere.


== Upgrade Notice ==

= 2.4.61 =
* Internal: global class, constant, and function names renamed from nu_/NU_ to a PeakMaps prefix (storage, block names, shortcodes, and AJAX unchanged).

= 2.4.60 =
Preparation for distribution: readme, metadata, licenses, and cleanup on uninstall. Remember to clear the cache after updating.

= 2.9.59 =
* **Fixed: waypoints inside a GPX file were drawn in a different colour from the rest of the map.** They were created with a bare `L.marker()`, which gives them Leaflet's own default blue pin, while every other marker went through the plugin's marker function and got the configured style (the standard green pin, or whatever PeakMaps Pro is set to). A map whose GPX track contained waypoints therefore showed a mix of blue and green pins. Waypoints now go through the same marker function as everything else, so the whole map uses one consistent marker style.

= 2.9.58 =
* Markers created with an add-on's own icon are now flagged as already styled, so the catch-up pass that exists for add-on scripts arriving late no longer re-applies an icon that is already correct. Together with the matching change in PeakMaps Pro 1.8.9 (which now loads its script before the map is drawn rather than lazily afterwards), this removes the brief flash where every marker appeared in the default green pin before switching to its configured colour.

For versions before 2.9.58, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.57 =
* **Fixed: a "Read more" column appeared in the peaks table without being selected.** The Gutenberg block registered different default columns in PHP (`…,gpx,lenke`) than in its editor script (`…,gpx`) — which Gutenberg requires to match — so the block rendered a column the editor never showed as checked. The `[peakmaps_table]` shortcode had the same default. All three now agree, and `link` is **off by default**: the Name column already links to the peak, so a separate "Read more" column only duplicated that link. It is now an explicit, opt-in choice — selectable in the block's Columns panel (where it previously wasn't offered at all) or via `columns="…,link"` in the shortcode.

= 2.9.56 =
* Updated the readme's `Contributors` list and the plugin header's `Author` field to `consigno`, matching the WordPress.org account the plugin is submitted from (username `consigno`, registered to an address on the consigno.no domain declared in `Author URI` / `Plugin URI`).

For versions before 2.9.56, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.55 =
* **Fixed: the map's drawing/measuring tool showed English labels only**, even with the plugin set to Norwegian. Its 14 strings were correctly translated in the `.po`/`.mo` files, but had never been copied into `languages/nu-jed-nb_NO.json` — the separate file the *JavaScript* side reads. PHP-rendered text was therefore Norwegian while the JS tool stayed English. The JSON translation file is now regenerated from the `.po` for every string used in JavaScript (in this plugin and in PeakMaps Pro, which shares this text domain), so the two can no longer drift apart. Verified: all 150 strings used in JS now resolve, with none left untranslated.

= 2.9.54 =
* **Fixed: the map's zoom buttons stayed in English ("Zoom in" / "Zoom out") even with the plugin language set to Norwegian**, while everything else on the map was translated. These two labels are not this plugin's strings at all — Leaflet ships them hardcoded inside the library, so the plugin's translation file never touched them. They are now localized (along with their `aria-label`s) before any map is created, so this applies to every map on the page, including one reopened in fullscreen. `assets/js/nu_script.js` was rebuilt from `assets/src/nu_script.js` so the two stay in sync.

= 2.9.53 =
* Audited the whole plugin with PHP_CodeSniffer + the official WordPress Coding Standards, rather than by eye. All security sniffs (`ValidatedSanitizedInput`, `EscapeOutput`, `NonceVerification`, `PreparedSQL`, `PreparedSQLPlaceholders`, `DirectDatabaseQuery`), plus `WP.I18n`, `PrefixAllGlobals` and `DeprecatedFunctions`, now report zero findings.
* **Fixed a real bug this surfaced in 2.9.49's GPX validation:** it passed `LIBXML_NOENT`, which *enables* XML entity substitution — the opposite of what was intended, and an entity-expansion/XXE risk in the very check meant to prevent one. Entity substitution is now off entirely (and the deprecated `libxml_disable_entity_loader()` is gone with it). Verified against a test suite: real GPX 1.0/1.1 files pass, while HTML, script, SVG, malformed XML, "billion laughs" and XXE payloads are all rejected or rendered inert.
* Escaped a plain integer that reached the admin pagination markup unescaped, removed an `if ( true )` block and an assignment-inside-condition.
* Corrected the readme's Contributors list to a valid WordPress.org username (see 2.9.56).

For versions before 2.9.53, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).

For versions before 2.9.53, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.60 =
* **Fixed the "Unsafe SQL calls" issue flagged again in review, this time structurally rather than with explanatory comments.** Previous rounds (2.9.50, and the `table_sql()` helper it introduced) validated the table name as a bare identifier and backtick-quoted it before interpolating it into the query text, with a `phpcs:ignore` comment explaining why. Reviewers kept flagging the same pattern regardless — table/column identifiers genuinely cannot be bound through `wpdb::prepare()`'s `%s`/`%d` placeholders, and static analysis tooling (Plugin Check) has no way to verify a hand-written safety comment, and does not accept `phpcs:ignore` as a substitute.
  The real fix is `wpdb::prepare()`'s `%i` identifier placeholder, added in WordPress 6.2: `$wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id )`. This lets the table name go through `prepare()` itself, exactly like any other value, so no variable is ever interpolated directly into the SQL string and no ignore-comment is needed. Since `%i` requires WP 6.2, **"Requires at least" is bumped from 5.8 to 6.2** — WordPress 6.2 was released in March 2023, so this is a low-impact bump given current WordPress adoption.
  Every query in the plugin that referenced the peaks table was rewritten to this pattern: `PeakMaps_Database::install()` (`DESCRIBE`, `SHOW INDEX FROM`, and the `ALTER TABLE` column/index-add statements — the `CREATE TABLE` passed to `dbDelta()` is unaffected, since `dbDelta()` requires an unquoted, unprepared string by design), `unique_slug()`, `query()`, `count()`, `distinct_tokens()`, `get_peak()`, `duplicate_peaks()`, `toggle_synlig()`, the admin AJAX handlers' slug-uniqueness check and bulk actions (`ajax_save_peak`, `ajax_bulk_action`), the map shortcode's peak lookup (`[peakmaps]`/`[peakmaps_item]`), and the GPX proxy's SSRF allow-list check in `peakmaps.php`.
  `PeakMaps_Database::table_sql()` — the old validate-and-backtick-quote helper — is removed entirely, since it's no longer needed: `PeakMaps_Database::table()` (the bare, prefixed table name) is now passed directly as the `%i` argument at every call site.
  Also removed every now-unnecessary `phpcs:ignore` comment tied to this pattern; the small number of remaining `phpcs:ignore` comments in the codebase cover unrelated sniffs (e.g. `DirectDatabaseQuery.DirectQuery`/`NoCaching` on `$wpdb->insert()`/`update()`/`delete()` calls against our own custom table, and a non-prefixed third-party hook name), not prepared-SQL.

= 2.9.52 =
* **Fixed: the frontend map showed English labels even with the plugin language set to Norwegian.** Several files in the previous release's ZIP were packaged with owner-only permissions (0600) instead of 0644, so the web server could not read them — including `languages/nu-jed-nb_NO.json`, which supplies the JavaScript translations for the map. The load then failed silently and every map label fell back to its English source string. All files are now packaged 0644 (directories 0755), and the loader no longer fails silently: an unreadable or invalid translation file now raises a warning when `WP_DEBUG` is on, instead of leaving the interface in English with nothing to explain why.

For versions before 2.9.52, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).

For versions before 2.9.52, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.51 =
* **Closed the last place where an add-on could hand this plugin raw SQL.** The `peakmaps_query_where` and `peakmaps_query_order_expr` filters had add-ons return SQL fragments that were interpolated straight into the query — so any plugin hooking them became a potential SQL-injection surface, and this plugin was running query text it had no way to validate. Both are **replaced** by structured extension points: `peakmaps_query_conditions` takes a list of `array( 'column' => …, 'value' => … )` pairs, and `peakmaps_sortable_column_type` takes a column *type* (`text`/`number`/`mixed`). The column is validated against both a strict identifier regex and the set of columns the add-on actually registered, and the SQL is then built and bound here, with placeholders, by this plugin. An add-on now declares *what* it wants filtered or sorted; it never writes the query. (Same principle as the `peakmaps_build_attrs()` change in 2.9.49 for HTML attributes.) Note for add-on authors: this removes two filters and adds two.

For versions before 2.9.51, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).

For versions before 2.9.51, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.50 =
* Full-codebase audit of the four issue types raised in review, rather than only the specific lines quoted. Additional instances found and fixed: the admin peak-list and peak-save AJAX handlers read the superglobals piecemeal (with `phpcs:ignore` exceptions where a value was only unslashed, not sanitized) — both now sanitize the whole request array once, up front, and read only from that copy, as the frontend endpoints already do; the admin sortable-column allow-list is filterable and so was hardened with the same strict identifier scrub as the query layer's; the remaining direct table-name interpolation in the map shortcode's peak lookup now goes through `table_sql()`; and page numbers in the table's pagination are now escaped on output. Verified across the whole plugin: every AJAX handler has both a nonce and a capability check, every REST route declares an explicit `permission_callback`, no `eval`/`unserialize`/shell functions are used, and no inline script interpolates an unescaped variable.

For versions before 2.9.50, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).

For versions before 2.9.50, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.49 =
* **Sanitization:** the table shortcode's AJAX and REST endpoints passed the raw request array straight into `build_table_response()`, which then handed it to `peakmaps_table_filters` callbacks before sanitizing it. Both entry points now run the whole array through `map_deep( ..., 'sanitize_text_field' )` up front, so nothing raw reaches that method or any add-on hooked into it. The bulk-action handler now also sanitizes the `ids_json` string *before* `json_decode()` (in addition to the `absint()` cast on every decoded ID), since `json_decode()` parses but does not sanitize.
* **Escaping:** the three extension points that let an add-on add attributes to an element this plugin renders (`peakmaps_table_data_attrs`, and `peakmaps_map_container_attrs` on both the map shortcode and the map block) echoed the filter's return value directly into the opening tag, trusting each callback to escape its own output. They now take and return an **array** of attribute name => value instead, and the plugin escapes every name (whitelist regex) and value (`esc_attr()`) itself at the point of output via a new `peakmaps_build_attrs()` helper — so no callback can inject attributes or markup, even a malicious or buggy one. Note for add-on authors: this changes those three filters' signature.
* **GPX proxy:** the fetched file is XML, not HTML, so it can't be escaped without corrupting it — it is now **validated** instead. Anything that isn't well-formed XML with a `<gpx>` root element is rejected with a 502 rather than passed through, so an HTML/script payload can never reach the browser through the proxy. (Entity loading is disabled during that parse, so a hostile file can't use an XXE payload against the check itself.)
* **SQL:** added `PeakMaps_Database::table_sql()`, which asserts the table name really is a bare `[A-Za-z0-9_$]` identifier and backtick-quotes it. Every interpolated table name across the plugin now goes through it, so no identifier reaches a query unvalidated (identifiers can't use `$wpdb->prepare()` placeholders — the `%i` placeholder needs WP 6.2, and this plugin supports 5.8+). Also hardened the selectable-column and sortable-column allow-lists: both are filterable, so an add-on could previously add arbitrary names to them; each name is now additionally scrubbed against a strict identifier regex and backtick-quoted before it can reach `SELECT` or `ORDER BY`.

For versions before 2.9.49, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.48 =
* **Fixed** a real Plugin Check finding (caught by a fresh scan, not something I'd already reasoned about): `distinct_tokens()`'s `phpcs:ignore` comment sat one line above the assignment instead of directly above the line that actually calls `$wpdb->get_col()` — a standalone `phpcs:ignore` only covers the very next line, so it silently suppressed nothing. Moved the comment to the correct line. Audited every other `phpcs:ignore` in the database class and admin file for the same misplacement; all others were already correctly positioned.
* Trimmed this Changelog section, which had grown to ~39,000 characters against WordPress.org's 5000-character limit (everything past roughly version 2.9.43 was being silently truncated on the plugin's WordPress.org page). Versions before 2.9.45 are now in `CHANGELOG.md` instead.

For versions before 2.9.48, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.47 =
* **Fixed** two shortcode aliases that were documented on the Shortcode Help page but didn't actually work: `[peakmaps_table columns="...,position,..."]` (only the Norwegian `posisjon` worked) and `sort="visited"` (silently fell back to sorting by height, since no `visited` → `besokt` alias existed). Both now work as documented.
* Added the missing `class` attribute to the `[peakmaps_table]` Shortcode Help documentation (it was a valid attribute but was never listed).
* Full translation audit (English source strings vs. the Norwegian `.po`/`.mo`/JS-translation files, cross-checked programmatically against actual `__()`/`_e()`/JS `t()` usage in both this plugin and PeakMaps Pro's own files that share this plugin's text domain): added 2 missing Norwegian translations (the new `class` help text, and `"No matches"` in the peak-picker combobox, which was already missing before this release), removed 1 stale translation left over from the removed legacy-names support.
* **Breaking change, by request:** removed the one-time legacy-name migration (`nu_kart_defaults`/`nu_ex_labels`/`nu_license` options, the `wp_nu_peaks` table rename) — no installations predating the prefixed names remain, so this no longer serves any purpose. `uninstall.php` no longer cleans up the old unprefixed option names either.
* **Breaking change, by request:** removed support for the old Norwegian shortcode attribute names on `[peakmaps_table]` (`kommune`, `fylke`, `min_hoyde`, `max_hoyde`, `sok`, `besokt`, `kolonner`, `sorter`, `retning`, `grense`, `klasse`, `filtre`, `radnr`) and `[peakmaps_map]` (`strek`; `markor` removed entirely — it was already unused dead weight, never read anywhere). Only the English names (`municipality`, `county`, `min_elevation`, `max_elevation`, `search`, `visited`, `columns`, `sort`, `order`, `limit`, `class`, `filters`, `row_numbers`, `line`) are recognized going forward. Existing content using the old Norwegian attribute names directly in shortcode text will silently stop filtering (no error, just an unfiltered table/map) until updated by hand.
* Fixed a regression this change would otherwise have caused: the "PeakMaps Peaks" Gutenberg block's `render_callback` built its `[peakmaps_table ...]` string using the old Norwegian attribute names internally — without translating these to the new English names, every site using that block (not just raw shortcode text) would have silently lost its filters. The block's own stored attribute names are unchanged (so already-published pages keep their saved filter values), only the shortcode string it generates now uses the current English names. The block editor's "Shortcode (generated)" preview panel was updated to match.

= 2.9.45 =
* **Fixed** the remaining "Data Must be Sanitized" item from the WordPress.org review: the two extension points that forward the raw request array to an add-on (`peakmaps_admin_list_filters`, `peakmaps_peak_save_data`) previously only applied `wp_unslash()` before handing the array on, which is not sanitization. Both now run `map_deep( wp_unslash( $_GET/$_POST ), 'sanitize_text_field' )` first — a pattern WordPress Coding Standards' own sniffs explicitly recognize as valid array sanitization — so what a consuming add-on receives is genuinely sanitized, not merely unslashed. No changes needed on the consuming side (e.g. PeakMaps Pro): re-applying `wp_unslash()`/`sanitize_text_field()` to already-sanitized values is a harmless no-op.

For versions before 2.9.45, see CHANGELOG.md in the plugin's files (this section is trimmed to stay under WordPress.org's 5000-character readme changelog limit).
= 2.9.47 =
* **Fixed** two shortcode aliases that were documented on the Shortcode Help page but didn't actually work: `[peakmaps_table columns="...,position,..."]` (only the Norwegian `posisjon` worked) and `sort="visited"` (silently fell back to sorting by height, since no `visited` → `besokt` alias existed). Both now work as documented.
* Added the missing `class` attribute to the `[peakmaps_table]` Shortcode Help documentation (it was a valid attribute but was never listed).
* Full translation audit (English source strings vs. the Norwegian `.po`/`.mo`/JS-translation files, cross-checked programmatically against actual `__()`/`_e()`/JS `t()` usage in both this plugin and PeakMaps Pro's own files that share this plugin's text domain): added 2 missing Norwegian translations (the new `class` help text, and `"No matches"` in the peak-picker combobox, which was already missing before this release), removed 1 stale translation left over from the removed legacy-names support.
* **Breaking change, by request:** removed the one-time legacy-name migration (`nu_kart_defaults`/`nu_ex_labels`/`nu_license` options, the `wp_nu_peaks` table rename) — no installations predating the prefixed names remain, so this no longer serves any purpose. `uninstall.php` no longer cleans up the old unprefixed option names either.
* **Breaking change, by request:** removed support for the old Norwegian shortcode attribute names on `[peakmaps_table]` (`kommune`, `fylke`, `min_hoyde`, `max_hoyde`, `sok`, `besokt`, `kolonner`, `sorter`, `retning`, `grense`, `klasse`, `filtre`, `radnr`) and `[peakmaps_map]` (`strek`; `markor` removed entirely — it was already unused dead weight, never read anywhere). Only the English names (`municipality`, `county`, `min_elevation`, `max_elevation`, `search`, `visited`, `columns`, `sort`, `order`, `limit`, `class`, `filters`, `row_numbers`, `line`) are recognized going forward. Existing content using the old Norwegian attribute names directly in shortcode text will silently stop filtering (no error, just an unfiltered table/map) until updated by hand.
* Fixed a regression this change would otherwise have caused: the "PeakMaps Peaks" Gutenberg block's `render_callback` built its `[peakmaps_table ...]` string using the old Norwegian attribute names internally — without translating these to the new English names, every site using that block (not just raw shortcode text) would have silently lost its filters. The block's own stored attribute names are unchanged (so already-published pages keep their saved filter values), only the shortcode string it generates now uses the current English names. The block editor's "Shortcode (generated)" preview panel was updated to match.

= 2.9.45 =
* **Fixed** the remaining "Data Must be Sanitized" item from the WordPress.org review: the two extension points that forward the raw request array to an add-on (`peakmaps_admin_list_filters`, `peakmaps_peak_save_data`) previously only applied `wp_unslash()` before handing the array on, which is not sanitization. Both now run `map_deep( wp_unslash( $_GET/$_POST ), 'sanitize_text_field' )` first — a pattern WordPress Coding Standards' own sniffs explicitly recognize as valid array sanitization — so what a consuming add-on receives is genuinely sanitized, not merely unslashed. No changes needed on the consuming side (e.g. PeakMaps Pro): re-applying `wp_unslash()`/`sanitize_text_field()` to already-sanitized values is a harmless no-op.

= 2.9.44 =
* **Fixed** the last flagged "unsafe SQL" item from the WordPress.org review: the unconditional `ALTER TABLE ... ADD KEY idx_synlig` (and the neighboring `uq_slug`/`idx_fylke` fallbacks) that ran on every install/upgrade and relied on MySQL's "duplicate key" error being silently ignored. `idx_synlig` is now declared directly in the `CREATE TABLE` statement handed to `dbDelta()` (WordPress core's own schema-migration mechanism, consistent with every other index on this table), and the upgrade-path fallback for all three indexes now checks `SHOW INDEX FROM` the table first and only runs `ALTER TABLE` when an index is actually confirmed missing, rather than firing unconditionally. DB_VERSION bumped to 1.7 so already-installed sites pick this up.

= 2.9.43 =
* **Removed** all remaining ex1–ex5 custom-field and CSV-import logic from this free plugin — `PeakMaps_Database::import_from_csv()`, the `ex1`–`ex5` database columns/schema handling, and the matching shortcode/REST-level filtering, sorting, and field-selection code were still present (though unreachable through this plugin's own UI) and have now been fully deleted rather than merely hidden. Their place is taken by generic extension points (`peakmaps_sanitize_peak_data`, `peakmaps_query_where`, `peakmaps_sortable_columns`, `peakmaps_query_order_expr`, `peakmaps_selectable_columns`, `peakmaps_table_atts_defaults`, `peakmaps_table_filters`, `peakmaps_table_data_attrs`, `peakmaps_rest_peaks_filter`, and a matching `window.peakmapsProTopperExtraParams`/`window.peakmapsProAttributeLabel` pair on the JS side) that an add-on such as PeakMaps Pro can hook into for its own fields, mirroring the pattern already used by the Gutenberg blocks. Also removed the equivalent hardcoded ex1–ex5 handling from the map block's editor script (`nu-kart-block.js`), which — unlike the table block's script — had not yet been generalized. `PeakMaps_Database::ex_clause()` is now a public, generic `field_clause()` helper so an add-on can reuse the same filter-matching logic for its own custom fields instead of duplicating it.

= 2.9.42 =
* Removed the one-time `nu_item` → `peakmaps_item` post-type migration line — no installations with the old, unprefixed `nu_item` post type remain. The rest of the legacy-name migration (settings, peaks table) is unaffected.

= 2.9.41 =
* **Removed** the entire legacy "map element" post type system (`peakmaps_item` post type, its edit-screen metabox, and the `id` shortcode attribute that read settings from it) — fully unreachable since the Gutenberg map block took over, and no longer referenced anywhere. `[peakmaps_map]` no longer accepts an `id` attribute; use its own attributes (`loc`, `view`, `graph`, `zoom`, etc.) or the block instead.

= 2.9.40 =
* Removed the "Shortcode" admin list column that suggested `[peakmaps_map id="123"]` — that legacy per-post settings system has no discoverable admin UI to create new entries (hidden by design since the Gutenberg block took over), so referencing it was pointless. Existing content using `id="..."` from before that change keeps working exactly as before.

= 2.9.39 =
* **Removed** the legacy `[norgeskart]` shortcode alias entirely — `[peakmaps_map]` is now the only name for the map shortcode. If you still have `[norgeskart]` in your content, run the free, one-off [PeakMaps Norgeskart Migrator](https://consigno.no/peakmaps) utility first to rewrite it to `[peakmaps_map]` (same attributes, same behavior) before updating past this version.

= 2.9.38 =
* Renamed a couple of overly-generic identifiers flagged in WordPress.org plugin review: the admin menu slug `nu-peaks-db` → `peakmaps-db`, and the JS global `window.nuPeakmaps` → `window.peakmapsUtm`.
* Hardened two extension-point filters (`peakmaps_admin_list_filters`, `peakmaps_peak_save_data`) to pass a `wp_unslash()`'d copy of `$_GET`/`$_POST` rather than the raw superglobal.
* Added an `== External services ==` section to the readme documenting the map tile providers (OpenStreetMap, OpenTopoMap, Esri, CARTO) this plugin's map can display.
* Added own WordPress.org username to Contributors.

= 2.9.37 =
* The map block's editor preview card now includes ex1–ex5 in its active-filters summary (with custom field labels when set), and shows a bold "Filter:" label so the currently-applied filters are easier to spot at a glance.

= 2.9.36 =
* The "PeakMaps" map block gained a `peakmaps_map_block_attributes` filter, mirroring the table block's `peakmaps_topper_block_attributes` — this existed for ex1–ex5 filtering before the free/pro split, but was never reconnected on the map block (only the table block's equivalent was). PeakMaps Pro now uses it to restore ex1–ex5 filter controls on the map block too.

= 2.9.35 =
* Fixed the municipality filter dropdown showing every municipality in the whole database, even when a `fylke` (county) attribute is preset on the shortcode — it now only lists municipalities that actually exist within that county, instead of the entire country's.

= 2.9.34 =
* Fixed the "peaks per page" dropdown on the frontend table shortcode/block still showing even when every result already fits on one page — it checked total count against the smallest possible page-size option (25) instead of against whether pagination is actually happening for the current page-size setting.

= 2.9.33 =
* **Removed** the `vis_filter`/`show_filter` shortcode attribute and the block's "Show filter row" toggle — now redundant since 2.9.32, as `filters`/`filtre` already produces an empty (invisible) filter row when nothing is selected. The filter row now simply doesn't render at all — no `<form>` wrapper — whenever no individual field would show, including Pro's ex1–ex5 fields, instead of showing an empty box. Any existing content using `vis_filter="nei"` or `show_filter="no"` sees no change (the row was already effectively empty for it); content using `vis_filter="ja"` alongside `filters` is unaffected since that combination already worked.

= 2.9.32 =
* **Behaviour change:** the `filters`/`filtre` attribute (added in 2.9.30) now defaults to empty — no filter field shows unless `filters` is explicitly set, in both the shortcode and the "PeakMaps Peaks" block. Previously, leaving it unset showed every field (matching pre-2.9.30 behaviour). This affects any existing `[peakmaps_table]` use that never explicitly sets `filters`/`filtre` — add it explicitly (e.g. `filters="search,municipality,county,height"`) to keep showing the same fields as before.

= 2.9.31 =
* The `filters`/`filtre` field-visibility attribute (added in 2.9.30) now also covers PeakMaps Pro's ex1–ex5 fields, both in the shortcode (custom ex-field labels work as tokens too, same as they already do as filter-value attributes) and as extra checkboxes in the "PeakMaps Peaks" block. Existing content keeps showing ex-field filters exactly as before — the new list only takes over once it's actually been customized.

= 2.9.30 =
* New `filters` shortcode attribute (Norwegian: `filtre`) — choose exactly which individual fields (search, municipality, county, height) show in the table's filter row, instead of all-or-nothing via `show_filter`. Also added to the "PeakMaps Peaks" Gutenberg block, as a set of checkboxes under the existing "Show filter row" toggle.

= 2.9.29 =
* Fixed the Peak database admin page's per-column filter popover setting a filter value in memory (e.g. PeakMaps Pro's ex1–ex5 fields) but the value never actually reaching the server — `nuLoadList()`'s AJAX call only forwarded a fixed set of known column keys, silently dropping anything an add-on registers beyond that list. It now forwards whatever is actually in the filter-state object.

= 2.9.28 =
* Fixed the "Clear all filters (2)" button on the Peak database admin page permanently showing 2 active filters, even with nothing filtered and right after clicking it. The count included the sort order (orderby/order), which always has a non-empty default — it's sort state, not a filter, so it's excluded from the count now, and clearing filters no longer resets sorting back to an empty value either.

= 2.9.27 =
* Cleanup: removed the temporary `X-PeakMaps-Timing` diagnostic header added in 2.9.24 (no longer needed now that the actual cause was found and fixed), tidied a stale reference left over from an earlier attempt at the ex1–ex5 block filter controls, and added a missing translation string.

= 2.9.26 =
* Fixed the underlying reason the table filter/sort could still fail with `rest_cookie_invalid_nonce` even with a fresh page load: on a site using a page-cache plugin, a nonce baked directly into this shortcode's own (cacheable) HTML goes stale the moment that cached HTML is served to a different visitor or session — nonces are inherently tied to a specific user/session/time, which a shared static cache can't represent. The filter/sort JS now fetches a fresh nonce via a small REST call (naturally outside whatever the page cache covers) instead of trusting the one embedded in the page.

= 2.9.25 =
* Fixed the REST-API filter/sort endpoint (added in 2.9.22) returning 403 `rest_cookie_invalid_nonce` for any visitor who happens to be logged in (editors, admins) while browsing the frontend. WordPress core's REST API requires a standard `X-WP-Nonce: wp_rest` header for any cookie-authenticated request, separate from this plugin's own nonce check — that header is now sent along with the request.

= 2.9.24 =
* Temporary: the table filter/sort response now includes an `X-PeakMaps-Timing` response header breaking down how long the query, count, and rendering steps each took server-side, to help track down a reported slowdown. Will be removed once that's resolved.

= 2.9.23 =
* The REST-API-first filter/sort fetch added in 2.9.22 now remembers, for the rest of the page view, if the REST endpoint came back blocked (some security plugins restrict third-party REST routes specifically) — instead of paying for a failed REST attempt before every single admin-ajax.php fallback call.

= 2.9.22 =
* The frontend table shortcode's filter/sort refresh now goes through the REST API (`/wp-json/peakmaps/v1/list-peaks`) instead of `admin-ajax.php`, with an automatic fallback to the old admin-ajax path if the REST API is ever blocked. `admin-ajax.php` runs WordPress's full `admin_init` hook on every request — on sites with many active plugins, whatever any of them do on `admin_init` (a license check, analytics call, etc.) added that same delay to every single filter or sort click, even though it had nothing to do with this table. The REST API's lighter bootstrap skips that hook entirely.

= 2.9.21 =
* The "Showing X–Y of Z peaks" line above the table shortcode's output no longer shows when there's only one page of results — it was redundant with no pagination to navigate.

= 2.9.20 =
* Hardened the "PeakMaps Peaks" block's two add-on extension filters (`peakmaps_topper_block_attributes` / `peakmaps_topper_block_str_atts`) so a misbehaving add-on filter can't feed something other than an array back into the block registration.

= 2.9.19 =
* Reverted the toolbar hook added in 2.9.18: CSV export now lives on PeakMaps Pro's own "Import/Export" admin page instead, so the free plugin no longer needs a hook for it.

= 2.9.18 =
* Added a `peakmaps_admin_toolbar_extra` hook to the Peak database admin page's toolbar, for add-ons to add their own buttons there (used by PeakMaps Pro's new CSV export feature).

= 2.9.17 =
* Corrected how the "PeakMaps Peaks" block's ex1–ex5 filtering (added in 2.9.16) is wired up: it's now exposed purely as an extension point (`peakmaps_topper_block_attributes` / `peakmaps_topper_block_str_atts` filters, plus a `window.peakmapsProTopperFilterControls` JS hook) that PeakMaps Pro fills in, rather than being built directly into the free plugin — consistent with how every other Pro-only feature in this plugin works. No visible change if you don't have Pro; if you do, the filter fields now come from Pro's own code.

= 2.9.16 =
* The "PeakMaps Peaks" Gutenberg block (table view) can now filter on the five extra fields (ex1–ex5, Pro), matching what the [peakmaps_table] shortcode itself already supported. The filter panel shows each field's custom name (set under Settings) when Pro has renamed them.

= 2.9.15 =
* Fixed the Peak database admin page's column-filter popup (and pagination/sort styling) rendering with no styling at all and appearing at the bottom of the page instead of positioned near the clicked filter icon. The CSS was being attached via `wp_add_inline_style()` from inside the page's body-rendering callback, which runs after WordPress has already printed the `<head>` section — moved the CSS to the earlier `admin_enqueue_scripts` stage where it belongs.

= 2.9.14 =
* The peaks-per-page selector in the table shortcode's pagination bar no longer shows when there are fewer peaks in total than the smallest per-page option (25) — offering the choice was pointless in that case, since every option would show the same, complete list.

= 2.9.13 =
* Fixed a race condition where an add-on's custom marker style/image (like PeakMaps Pro's) would silently never appear: markers are created synchronously as soon as the map's peak data loads, but an add-on's script loads a moment later, so the add-on's marker hook was essentially always still unavailable at the moment each marker was actually drawn. Markers now draw immediately with the built-in style as before, and are quietly re-drawn with the add-on's style once its script finishes loading — matching the same fix already applied to the GPX-download and elevation-calibration hooks.

= 2.9.12 =
* Corrected the translation strings shared with an add-on's measuring tool: an earlier reconstruction of that tool used placeholder strings that didn't match the tool's actual (now restored) text. Removed the 2 placeholder strings and added the 14 real ones (Legs/Total/Undo/Reset/Save GPX/etc.), all translated.

= 2.9.11 =
* Full translation audit: added 39 missing English/Norwegian string pairs (new settings-page notices, the legacy map-element post type's labels, block-editor preview strings, and 3 strings shared with an add-on's measuring tool), removed 150 orphaned translations left over from features that moved to a separate add-on, and converted the legacy `peakmaps_item` post type's labels from Norwegian-only source text to proper English source strings with a Bokmål translation, matching the rest of the plugin. Rebuilt the compiled `.mo` file and the JavaScript translation JSON to match.

= 2.9.10 =
* Added a `peakmaps_help_page_extra` extension hook at the end of the Shortcode Help admin page, so an add-on (like PeakMaps Pro) can document its own shortcode parameters and settings there, in their own clearly-separated section — matching the same pattern already used on the Settings page. This hook does nothing on its own.

= 2.9.9 =
* Fixed the last 5 warnings: three multi-line `$wpdb->prepare()` calls (bulk set-municipality, bulk set-county, and the GPX proxy's SSRF guard) had their `phpcs:ignore` comment sitting one line too early — a standalone ignore comment only covers the very next line, and the SQL string itself was one line further down. Collapsed each to a single line so the comment directly precedes the flagged line, matching the pattern already working elsewhere in the codebase.

= 2.9.8 =
* Fixed a fresh batch of Plugin Check warnings from a full playground.wordpress.net scan: `PluginCheck.Security.DirectDB.UnescapedDBParameter` added throughout `nu_database.php` wherever it was still missing; covered the bulk-action handler's DELETE/UPDATE...WHERE id IN (...) queries and the slug-uniqueness check in `nu_peaks_admin.php` (including `WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare`, since PHPCS can't trace that the interpolated placeholder-list variable resolves to real `%d` placeholders); fixed two `phpcs:ignore` comments that didn't reach the line they needed to (standalone ignore comments only cover the next line, not a whole nested block) using `phpcs:disable`/`phpcs:enable` instead, in `peakmaps.php`'s table-rename routine and its locale-determination filter; and added ignore comments for the `min_hoyde`/`max_hoyde` intermediate variables (fully sanitized a few lines below, but PHPCS's sanitization check doesn't trace that far).

= 2.9.7 =
* Fixed remaining Plugin Check warnings: `DirectDatabaseQuery` codes on the peak-lookup query in `nu_item_shortcode.php` and the GPX-proxy SSRF-guard query in `peakmaps.php` (same justification as the rest of the database layer — our own custom table, no WP API to query it through); prefixed two global variable names in `uninstall.php` (`$like_value`/`$like_timeout` → `$peakmaps_like_value`/`$peakmaps_like_timeout`); and added a justified `phpcs:ignore` for triggering LiteSpeed Cache's own `litespeed_purge_all` action hook, which isn't a hook this plugin defines.

= 2.9.6 =
* Fixed all remaining Plugin Check `WordPress.DB.DirectDatabaseQuery` warnings (DirectQuery, NoCaching, SchemaChange) in `nu_database.php` by adding justified `phpcs:ignore` comments throughout the class: this is a self-contained custom database table with no WordPress core API to query it through, so direct `$wpdb` calls are unavoidable everywhere in this file, and results are either not meaningfully cacheable (e.g. filtered/paginated queries, or values that must always reflect the latest write) or already cached elsewhere in the same method (e.g. the collation lookup, cached via transient).

= 2.9.5 =
* Fixed Plugin Check `WordPress.Security.NonceVerification.Recommended` warnings in `enqueues.php`: added a justified `phpcs:disable`/`phpcs:enable` block around the read-only check of which admin screen is currently being viewed (used only to decide whether to enqueue assets) — nonce verification doesn't apply here since no form data is being processed or saved. Confirmed all other `$_GET` usages elsewhere in the plugin already sit inside AJAX handlers with `check_ajax_referer()` earlier in the same function.

= 2.9.4 =
* Fixed Plugin Check `WordPress.Security.ValidatedSanitizedInput` warnings: `min_hoyde`/`max_hoyde` GET parameters are now unslashed before `floatval()` (in both the table shortcode's AJAX handler and the admin peak-list AJAX handler), and added justified `phpcs:ignore` comments where a value is sanitized by a custom function (`sanitize_slug()`) or via per-element sanitization after `json_decode()`/array unslashing, which PHPCS's static analysis can't trace on its own.

= 2.9.3 =
* Removed unused code found in a dead-code audit: `PeakMaps_Database::as_map_data()` (superseded by `slim_peaks()`), `set_synlig()` (unused; `toggle_synlig()` is what's actually called), `truncate()` (an unused, destructive whole-table-delete method — removed rather than left lying around), and `PeakMaps_Peaks_Admin::get_ex_labels()`/`default_ex_labels()` (unused after being superseded by an add-on's own implementation). Also removed a leftover `nuTab()` JS function from an old tabbed admin layout no longer used by any current admin page. No functional change for anyone using the plugin normally.

= 2.9.2 =
* Fixed 10 Plugin Check `WordPress.DB.PreparedSQL.InterpolatedNotPrepared` warnings in `nu_database.php` by adding `phpcs:ignore` comments with justification to each query that interpolates the table name (`$t`) directly — table/column identifiers can't be passed through `$wpdb->prepare()` placeholders, only values can, and every actual value in these queries already goes through `%s`/`%d`/`%f` placeholders correctly.

= 2.9.1 =
* Fixed Plugin Check errors: replaced all heredoc/nowdoc syntax (`<<<`) with standard single/double-quoted PHP strings in `nu_peaks_admin.php`, `nu_peaks_shortcode.php`, and `nu_item_metaboxes.php`. No functional change — same inline CSS/JS is registered, just written without heredoc.

= 2.9.0 =
* Removed the free plugin's direct dependency on Kartverket's elevation API — it no longer queries any external elevation-calibration service on its own. The elevation profile still draws immediately from the GPX file's own data; calibrating those numbers against Kartverket's terrain model is now an optional refinement an add-on can provide (and only when a map actually uses a Kartverket layer, since that data is Norway-specific).

= 2.8.4 =
* The elevation profile panel now appears immediately using the GPX file's own elevation data, instead of waiting several seconds for a round-trip to Kartverket's elevation API (used only to calibrate the numbers) before drawing anything. The chart quietly refines itself with the calibrated values once that request completes.

= 2.8.3 =
* Fixed a race condition that could silently prevent an add-on's GPX-download hook (used by PeakMaps Pro) from firing: on single-peak map views, the GPX track loads almost immediately, but the add-on script was only requested 800ms later — so by the time it was ready, the one-time "track loaded" hook had already fired and moved on. Added a proper load queue (matching the existing one used for the GPX parser itself) so the hook now always fires once the add-on script is ready, regardless of timing.

= 2.8.2 =
* Fixed the "free version uses a single standard marker" notice on the Settings page still showing even when an add-on (like PeakMaps Pro) is active and actually providing a working marker style selector — it now only shows when nothing has hooked into that section.

= 2.8.1 =
* Fixed a bug from the option-name prefixing update: every field on the Settings page still submitted as `nu_kart_defaults[...]`, but the setting is registered as `peakmaps_kart_defaults` — so saving the form silently reset everything to defaults instead of storing your changes. Also fixed the automatic cache-purge-on-save hooks, which were listening for the old option names and so never fired.

= 2.8.0 =
* Added a small set of extension hooks (`peakmaps_map_settings`, `peakmaps_lazy_scripts`, `peakmaps_admin_columns`, `peakmaps_peak_form_fields`, `peakmaps_peak_save_data`, `peakmaps_sanitize_settings`, `peakmaps_table_column_labels`, and others) so a separately-distributed add-on can add optional features without any code being included in this free plugin. These hooks do nothing by default and change no behavior on their own.

= 2.7.3 =
* Pre-release readiness audit: removed the last leftovers from the 2.7.0 feature removal. `nu-admin.js` still contained the entire CSV-import parser/upload logic and extra-field (ex1–ex5) references, unreachable since their HTML and AJAX handler were removed, but not yet deleted; also removed a now-orphaned "Import page" section comment in the admin class, an unused `exLabels` script localization, and a stale mention of the deleted Geolet library in this readme's Source Code section.

= 2.7.2 =
* Confirmed Kartverket's topographic map layer (and raster/nautical variants) is fully removed from the free version — the map layer switcher only ever offers OpenTopoMap and OpenStreetMap now, matching the other Pro-only features. Removed the orphaned "Kartverket (topo)", "Kartverket raster", "Kartverket", "Nautical chart (Norway)", and related admin-layer-label strings left over in the language files from before that removal.

= 2.7.1 =
* Cleaned up the Gutenberg block editor JavaScript (`nu-kart-block.js`, `nu-topper-block.js`) to match the 2.7.0 changes: removed the now-dead marker style dropdown/preview, extra-field (ex1–ex5) filter inputs and column options, and the show-measure/show-position toggles from both blocks' Inspector Controls. Also simplified the marker-rendering function in the frontend script to drop its now-unused style/colour parameters.

= 2.7.0 =
* Major compliance update per WordPress.org reviewer feedback (Guideline 6, Serviceware/paid-unlock restrictions): removed the entire license-checking system and every feature it gated. PeakMaps is now 100% free with no locked features:
    * Removed the 40-peak limit — the database is unlimited.
    * Removed Kartverket's Norwegian map layers; the free map now uses OpenTopoMap and OpenStreetMap.
    * Removed marker style selection and custom marker upload — the free map now always uses a single standard green marker.
    * Removed the five extra (ex1–ex5) custom fields entirely, including their admin UI, settings, and shortcode/block parameters.
    * Removed the measuring/drawing tool and the "find my position" button, including their files (`nu_draw.js`, `geolet.js`).
    * Removed GPX track downloading (the track is still shown on the map, just not downloadable) and its download-terms dialog and download counter.
    * Removed CSV import entirely (peaks are added one at a time through the admin "New peak" form).
    * Deleted `includes/license/nu_license.php` and all `peakmaps_license_*` functions/constants/options.
  These are being developed as a separate PeakMaps Pro add-on, distributed outside wordpress.org, per the guidelines.

= 2.6.4 =
* Converted all remaining raw `<script>`/`<style>` tags in admin pages, the post-edit metabox, and the frontend table shortcode to `wp_add_inline_script()`/`wp_add_inline_style()`, per WordPress.org reviewer feedback. Registered a couple of small "virtual" handles (no source file, used only to attach inline code) for the admin pages, the metabox, and the frontend table's interaction script, and added the previously-unregistered "Shortcode help" admin page to the plugin's asset-loading list.

= 2.6.3 =
* Audited every AJAX handler, admin-post handler, and save_post hook for nonce and capability checks per WordPress.org reviewer feedback. All admin-facing handlers already had both, in the correct order. Added a nonce check to the one public, read-only elevation-lookup endpoint (it can't require a capability check since it's used by logged-out visitors, but now verifies the request originated from the page via a nonce). Reordered the two license admin-post handlers to check the nonce before capability, matching the standard pattern used throughout the rest of the plugin.

= 2.6.2 =
* Security/correctness fix per WordPress.org reviewer feedback (input sanitization): added the missing `sanitize_text_field()`+`wp_unslash()` step before a manual `wp_verify_nonce()` call, sanitized the arrays returned by `json_decode()` (which does not sanitize its output) before use, and added `wp_unslash()` ahead of `sanitize_text_field()`/`sanitize_key()`/`esc_url_raw()` throughout the plugin wherever it was missing — WordPress adds backslashes to `$_GET`/`$_POST` data before PHP sees it, and `sanitize_text_field()` does not remove them, so without `wp_unslash()` a submitted value like an apostrophe in a peak name could be stored with a stray backslash.

= 2.6.1 =
* Removed the legacy `[nu_topper]` shortcode alias entirely (no installations use it). Updated the Gutenberg table block's preview/render code, which previously generated `[nu_topper ...]` internally, to use `[peakmaps_table ...]` instead. The `[norgeskart]` map shortcode alias is unaffected and still works.

= 2.6.0 =
* Compliance fix per WordPress.org reviewer feedback (naming collisions / prefixing): renamed every unprefixed internal identifier to use a proper "peakmaps_"/"PEAKMAPS_" prefix — PHP functions (all `nu_license_*` and two post-type helper functions), constants, the custom database table (`nu_peaks` → `peakmaps_peaks`), the custom post type (`nu_item` → `peakmaps_item`), option names (`nu_kart_defaults`, `nu_ex_labels`, `nu_license`), transient/cache keys, nonce actions, AJAX actions, script/style handles, and the REST API namespace (`norgeskart/v1` → `peakmaps/v1`). A one-time migration runs automatically on update so existing installs keep their saved settings, license, and peak data (the peaks table is renamed in place; no data is copied or at risk). The legacy `[norgeskart]` shortcode alias is intentionally unchanged, since it exists specifically for backward compatibility with already-published content.

= 2.5.0 =
* Compliance fix per WordPress.org reviewer feedback (Powered By / Credit Links guideline): the "Powered by PeakMaps" credit was on by default and was force-shown regardless of the setting when a site had no valid license — this is not permitted. It is now off by default and only ever appears if the site administrator explicitly turns it on under Settings → Branding; the license status no longer affects it in any way.

= 2.4.99 =
* Added assets/src/nu_script.js, the human-readable source for the minified assets/js/nu_script.js, per WordPress.org reviewer feedback (Guideline #4, human-readable code). Documented this — and confirmed every other first-party JS/CSS file already ships unminified — in a new "Source Code" section in readme.txt.

= 2.4.98 =
* Expanded the "External services" section in readme.txt per WordPress.org reviewer feedback: added the previously-undocumented Geonorge/Kartverket elevation API (server-side) and the OpenStreetMap/OpenTopoMap tile layers (client-side), and added privacy-policy links alongside the existing terms-of-service links for every service.

= 2.4.97 =
* Reviewed permission_callback coverage on all four REST routes for the WordPress.org reviewer's follow-up note. Three already required a capability or nonce check; the remaining one (`/gpx`, a read-only GET proxy for a track already shown on the public map, with its own SSRF guard) intentionally keeps `__return_true` — expanded the code comment to document why this matches the documented "public endpoint" exception.

= 2.4.96 =
* Security: the public `/gpx-hit` REST endpoint (download counter) used `__return_true` as its permission_callback with no other safeguard, so anyone could repeatedly increment a peak's download count by posting a known GPX URL. It must stay usable by logged-out visitors, so it's now gated by a nonce embedded in the page instead, plus a per-IP/URL rate limit (max one counted hit per hour) in the callback as defense in depth.

= 2.4.95 =
* Removed the `load_plugin_textdomain()` call per WordPress.org reviewer feedback — translations are loaded automatically since WordPress 4.6 for plugins hosted on wordpress.org. The custom language-forcing filters (`plugin_locale`, `load_textdomain_mofile`) are unaffected and continue to work exactly as before; a small safety net that clears a stale translation when English is forced now runs on `init` instead.

= 2.4.94 =
* Updated the wordpress.org Contributors username in readme.txt to "consigno".

= 2.4.93 =
* Fixed the remaining 11 Plugin Check errors: several `phpcs:ignore` comments from the previous fix were placed one statement too early (they must sit directly above the exact line the scanner flags, not above an earlier line in the same multi-line statement) and so were not being honored. Also fixed one more unescaped `printf()` output for the extra-field label, and switched two example-text `printf()` calls to `wp_kses_post( sprintf( ... ) )` for consistency.

= 2.4.92 =
* Fixed all 50 errors reported by the WordPress.org Plugin Check scanner: added missing "translators:" comments on translatable strings with placeholders, escaped remaining unescaped output, replaced strip_tags() with wp_strip_all_tags() and parse_url() with wp_parse_url(), removed an external CDN-loaded stylesheet (Leaflet CSS now always loads from the bundled local copy), and documented/suppressed a set of SQL false-positives in the custom-table query builder (our own table name and pre-parameterized filter fragments interpolated ahead of $wpdb->prepare(), which the scanner cannot verify statically).

= 2.4.91 =
* Fixed the "Powered by" credit under maps rendering with the browser's default paragraph style (e.g. 16px) instead of the intended small/subtle style: the map's own asset loader never enqueued the stylesheet that contains the credit's CSS rule. Now enqueued on map pages too. Also hardened the rule with !important so theme content-typography styles can't override it.

= 2.4.90 =
* Changed the credit wording from "Presented by" to "Powered by" (Bokmål: "Levert av"). Changed the credit font-size to a relative unit (0.6em) instead of a fixed pixel size, so it scales with its surrounding context.

= 2.4.89 =
* Added the "Presented by PeakMaps" credit below the map as well, using the same rule as the table (toggleable under Settings → Branding, always shown without a valid license). Refactored the credit into a single shared helper used by both the map and the table.

= 2.4.88 =
* Adjusted the "Presented by PeakMaps" credit text size to 8px (readable but still subtle).

= 2.4.87 =
* Reduced the "Presented by PeakMaps" credit text below peak tables to half its previous size (10px → 5px).

= 2.4.86 =
* Fixed two WordPress.org Plugin Check errors (WordPress.WP.I18n.NonSingularStringLiteralText) in the metabox titles: a leftover duplicate `__()` wrapper around an already-translated string made the outer call's text argument non-literal. Removed the redundant wrapper.

= 2.4.85 =
* Updated all author/plugin-URI references from fjellturblogg.no to consigno.no (plugin header Plugin URI, Author, Author URI, plus two code comments).

= 2.4.84 =
* Translated the plugin header "Description" field (shown in the WordPress admin Plugins list) to English, with the Norwegian Bokmål translation kept in the language files so it still displays in Norwegian on nb_NO sites.

= 2.4.83 =
* Translated readme.txt from Norwegian to English (the standard language for the WordPress.org readme).

= 2.4.82 =
* Filled in the wordpress.org username (pmonstad) in readme.txt. Added missing license/attribution headers on bundled libraries (Leaflet.markercluster, Leaflet.fullscreen, Leaflet.UTM). Added a "Free vs. licensed" section and FAQ entry to readme.txt explaining the feature limits without a license.

= 2.4.81 =
* Security: fixed stored XSS in map popups — peak name/elevation text/link and GPX waypoint names were inserted as raw HTML without escaping. Added a missing capability check on an internal AJAX endpoint for filter preview. Added an X-Content-Type-Options header on the GPX proxy.

= 2.4.80 =
* Went through the entire codebase (PHP, JS, CSS, readme.txt, language files) and corrected all remaining Nynorsk text in code comments, documentation, and translations to Bokmål.

= 2.4.79 =
* Corrected Nynorsk text to Bokmål in code comments and translations related to the pagination and the "Presented by" credit. Made the credit text itself smaller.

= 2.4.78 =
* Added a small, subtly visible "Presented by PeakMaps WordPress plugin" credit below peak tables on the frontend, linking to consigno.no. Can be turned off under Settings → Branding, but always shows without a valid license.

= 2.4.77 =
* Removed the redundant "Page X of Y" text next to the pagination and the "Show … peaks" text around the per-page dropdown in the peak table on the frontend.

= 2.4.61 =
* Internal: global class, constant, and function names renamed from nu_/NU_ to a PeakMaps prefix (storage, block names, shortcodes, and AJAX unchanged).

= 2.4.60 =
* Added readme.txt, real header metadata, license headers on bundled libraries, and uninstall.php.

= 2.4.59 =
* Added minimum requirements to the header: WordPress 5.8 and PHP 7.4.

= 2.4.58 =
* Removed unused build sources (assets/src) and unused Leaflet libraries (assets/libs).

= 2.4.57 =
* Removed dead CSS: Highcharts leftovers, Polyline-Measure, and an unused Select2 library.

= 2.4.56 =
* Trimmed map data (data-peaks) down to just the fields the map actually uses.

= 2.4.55 =
* Moved table CSS from inline to a cacheable stylesheet.

= 2.4.54 =
* Row-number column in the table (English parameter `row_numbers`, default off).

= 2.4.52 =
* Automatic page-cache clearing when the map settings are saved.
