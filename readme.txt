=== PeakMaps ===
Contributors: consigno
Tags: maps, leaflet, hiking, gpx, peaks
Requires at least: 6.2
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 2.9.62
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Leaflet map with GPX tracks, markers, elevation profile, and its own filterable peak database with table and Gutenberg blocks.

== Description ==

Turn your list of summits, trails, and viewpoints into a beautiful, interactive map — no coding required.

PeakMaps is a WordPress plugin built for hiking blogs, outdoor clubs, tourism sites, and anyone who wants to showcase peaks, trails, and points of interest on a real, interactive map. Add a searchable database of locations, complete with GPX tracks and elevation profiles — then drop it into any page or post with a Gutenberg block or shortcode.

PeakMaps is **completely free**, with no peak-count cap, no expiring features, and no upgrade popups. **PeakMaps Pro** is a separate, optional add-on for sites that want Norwegian topographic maps (Kartverket), custom marker styles, extra data fields, on-map tools, GPX downloads, and bulk CSV import/export.

[See it in action: demo table](https://fjellturblogg.no/fjelltopper) | [demo map](https://fjellturblogg.no/kart)

= What PeakMaps does =

Add peaks to your own dedicated database, attach GPX tracks, and PeakMaps takes care of the rest: rendering them on interactive Leaflet maps, generating a sortable and filterable table, calculating elevation profiles — all without a single line of code. Place as many maps and tables as you like, anywhere on your site, each with its own filters and settings.

= 🗺️ Interactive map =

* Built on **Leaflet** — fast, lightweight, and mobile-friendly.
* **Marker clustering** keeps busy maps clean at lower zoom levels.
* Background layers: **OpenStreetMap** and **OpenTopoMap**, with an easy switcher for visitors.
* **Fullscreen mode** for an immersive map view.
* Smooth touch and pinch-zoom on mobile.

= 🏔️ GPX tracks and elevation profiles =

* Attach a GPX track to any peak and it renders on the map automatically.
* **Elevation profile charts** with interactive hover tooltips — elevation and distance at any point along the track.
* Ascent/descent totals, min/max elevation, and total distance calculated automatically.
* **Secure GPX proxy** built in — tracks hosted anywhere load smoothly without CORS issues.

= 📊 Smart, filterable table =

* Fully **sortable and searchable** — sort by name, elevation, municipality, county, visited date, and more.
* **Live filtering** by municipality, county, elevation range, free-text search, and visited status — no page reload.
* **Pagination** with configurable results per page.
* Optional row-number column and configurable column selection per instance.

= 🗄️ Your own peak database =

* A dedicated, purpose-built database — not repurposed WordPress posts — for fast, clean querying at any scale, with no upper limit.
* **Visited/completed tracking** — doubles as a personal or club peak-bagging log.
* Show/hide individual peaks without deleting their data.
* Full admin interface: search, filter, sort, bulk-edit, bulk-delete, and duplicate entries.

= 🌍 Built for real-world use =

* Works via **Gutenberg blocks** (with live editor preview) or classic **shortcodes** (`[peakmaps]` and `[peakmaps_item]`).
* **Norwegian Bokmål translation** included; standard WordPress i18n for adding more languages.
* Automatic **cache clearing** on settings changes, compatible with WP Rocket, W3 Total Cache, WP Super Cache, LiteSpeed Cache, and WP-Optimize.
* Assets load only on pages that actually contain a map or table.

= PeakMaps Pro =

[PeakMaps Pro](https://consigno.no/peakmaps) is a separate, optional add-on that extends the free plugin without removing anything from it. Pro adds:

**🇳🇴 Norwegian Kartverket maps**
Norway's official topographic map, raster map, and nautical chart as additional background layers. When a Kartverket layer is active, Pro also refines elevation profiles against Kartverket's own terrain model for extra accuracy.

**🎨 Custom marker styles**
Choose from circular, square, triangular, diamond, or star markers in any colour — or upload your own custom marker image.

**📝 Five custom extra fields**
Add up to five fields with labels you choose — difficulty, parking notes, permit info, or anything your project needs. Supports wildcards (`*`, `?`), exclusion (`!`), and numeric comparisons (`>`, `<`, `>=`, `<=`) in filters.

**🛠️ On-map tools**
A distance-measuring tool and a «find my position» GPS button for visitors browsing on mobile.

**⬇️ GPX download**
Let visitors download GPX files, with an optional terms/consent dialog.

**📥 CSV import and export**
Bulk-load or update peaks from a spreadsheet, with insert mode (add new entries) and update mode (fill in missing fields on existing ones). Export your full peak database to CSV at any time — perfect for backups or editing in Excel.

[Find out more about PeakMaps Pro →](https://consigno.no/peakmaps)

= Perfect for =

* Hiking and outdoor blogs documenting summits, trails, and viewpoints
* Tourism boards and destination sites showcasing regional attractions
* Hiking clubs maintaining a shared, browsable peak list
* Personal peak-bagging logs for trackers working through a summit list

= External services =

This plugin connects to external services to display maps, elevation profiles, and GPX tracks. Details for each service are below.

**Map tiles (loaded directly by the visitor's browser)**

When a map is shown, the visitor's browser requests map tile images (small square map images) directly from one or more of the following providers, depending on which background map is selected. Only standard tile-image requests are sent (map coordinates, zoom level, and the browser's normal request headers such as IP address and user agent) — no personal data, peak data, or site content is transmitted beyond what a normal image request contains.

* **OpenStreetMap** (tile.openstreetmap.org) — open, community-maintained world map. Terms: https://operations.osmfoundation.org/policies/tiles/ — Privacy: https://wiki.osmfoundation.org/wiki/Privacy_Policy
* **OpenTopoMap** (tile.opentopomap.org) — open topographic map based on OpenStreetMap and elevation data. Terms/usage: https://opentopomap.org/about#verwendung

**GPX file proxy (server-side request)**

The server also fetches GPX track files, via a proxy, from the URLs stored on each peak (so the file can be shown on a map without cross-origin browser restrictions). The proxy only fetches URLs that exactly match a `gpx_url` already saved on a peak in this site's own database; no other URL can be requested through it. Where a GPX file is hosted determines which third party (if any) receives that request — this is set by the site owner when adding a peak, not by this plugin's own servers.

== Source Code ==

This plugin's own frontend script, `assets/js/nu_script.js`, is shipped as a whitespace-minified build for faster loading. Its full human-readable source — same code, same behavior, just formatted — is included in this plugin at `assets/src/nu_script.js`. No bundler, transpiler, or other build step is used beyond whitespace minification; regenerating the minified file from the source is a single pass through any standard JS minifier.

All other JavaScript and CSS files written for this plugin (everything under `assets/js/` and `assets/css/` not listed below) are already shipped in their normal, unminified, human-readable form — no separate source is needed for those.

Bundled third-party libraries (Leaflet, Leaflet.markercluster, Leaflet.fullscreen, Leaflet.UTM, GPXParser.js) are minified as distributed upstream; each file includes a header comment with its name, license, and source repository URL.

== External services ==

This plugin's map displays background map tiles from a small set of publicly available tile providers, selectable per-site under PeakMaps → Settings → Background maps. Each provider's tiles are only loaded when the site owner has selected that specific layer to be shown on the map — no data is sent to any of them unless a map using that layer is actually displayed to a visitor. The data sent in every case is limited to what any map-tile request needs: the visitor's browser requests image tiles for the map area currently in view (an approximate geographic tile coordinate, not the visitor's precise location), the same as loading any other embedded map.

* **OpenStreetMap** — the default background map. Tiles are requested from `tile.openstreetmap.org`. [Terms of use](https://operations.osmfoundation.org/policies/tiles/) · [Privacy policy](https://wiki.osmfoundation.org/wiki/Privacy_Policy)
* **OpenTopoMap** — a topographic map style built on OpenStreetMap data. Tiles are requested from `tile.opentopomap.org`. [Usage policy](https://opentopomap.org/about) · [OpenStreetMap privacy policy](https://wiki.osmfoundation.org/wiki/Privacy_Policy) (OpenTopoMap does not publish a separate one)
* **Esri** — satellite and topographic map styles. Tiles are requested from `server.arcgisonline.com`. [Terms of use](https://www.esri.com/en-us/legal/terms/full-master-agreement) · [Privacy policy](https://www.esri.com/en-us/privacy/overview)
* **CARTO** — light and dark map styles. Tiles are requested from `basemaps.cartocdn.com`. [Terms of use](https://carto.com/legal/) · [Privacy policy](https://carto.com/privacy/)

== Installation ==

1. Upload the `peakmaps` folder to `/wp-content/plugins/`, or install the ZIP via Plugins > Add New > Upload Plugin.
2. Activate the plugin from the Plugins menu in WordPress.
3. Go to PeakMaps in the admin menu to set up map defaults and add peaks.
4. Add a map or table with the "PeakMaps" Gutenberg blocks, or the shortcodes `[peakmaps_map]` / `[peakmaps_table]`.

== Frequently Asked Questions ==

= How do I add peaks? =
Use the "New peak" button under the PeakMaps menu to add peaks one at a time — name, position, GPX track, and the other details.

= How do I display the map or table? =
Use the Gutenberg blocks, or the shortcodes `[peakmaps_map]` and `[peakmaps_table]`. Parameters are documented on the Help page in admin.

= The plugin uses a caching plugin — why don't my changes show up? =
The page cache may serve old HTML. PeakMaps clears the cache automatically when you save the map settings, but also remember to hard-refresh your browser.

= Do I have to pay to use PeakMaps? =
No. PeakMaps is completely free, with no locked features, limits, or license requirements.

== Screenshots ==

1. Interactive map with markers and elevation profile.
2. Sortable and filterable peak table.
3. Admin: map settings.

== Changelog ==

= 2.9.62 =
* Updated plugin description on WordPress.org with full feature overview, Pro add-on details, demo links, and map tile provider information.

= 2.9.61 =
* Cleared the remaining Plugin Check warnings on our own custom-table queries. The `DESCRIBE`/`SHOW INDEX`/`ALTER TABLE` block in the installer is now wrapped in a single scoped `phpcs:disable/enable` for `WordPress.DB.DirectDatabaseQuery`, and the remaining direct reads/writes (slug checks, single-row lookups, visibility toggle, the shortcode peak lookup, and the GPX-proxy allow-list check) carry a one-line justified ignore. Added `PluginCheck.Security.DirectDB.UnescapedDBParameter` to the three genuinely-dynamic query ignores (the variable-length `WHERE` in the list/count queries and the two-value column whitelist in the filter-options query), where every value is already bound through `%s`/`%f`/`%i` placeholders. No behavioural changes — comments only.

= 2.9.60 =
* **Fixed the last "unsafe SQL calls" flagged in review: table names are now bound through `wpdb::prepare()`'s `%i` identifier placeholder** (e.g. `$wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id )`), instead of being validated and interpolated into the query text ourselves as a bare, backtick-quoted identifier. `%i` requires WordPress 6.2+, so **"Requires at least" is now 6.2** (previously 5.8). Every query that touched the peaks table was rewritten — install/upgrade (`DESCRIBE`, `SHOW INDEX`, `ALTER TABLE`), the peak list/count/filter-option queries, slug uniqueness checks, single-peak lookups, bulk actions, duplication, visibility toggling, the map shortcode's peak lookup, and the GPX proxy's SSRF allow-list check. `PeakMaps_Database::table_sql()` (the old validate-and-quote helper) is removed; `PeakMaps_Database::table()` is now used directly as the `%i` argument everywhere.

= 2.9.59 =
* **Fixed: waypoints inside a GPX file were drawn in a different colour from the rest of the map.** They were created with a bare `L.marker()`, which gives them Leaflet's own default blue pin, while every other marker went through the plugin's marker function and got the configured style (the standard green pin, or whatever PeakMaps Pro is set to). A map whose GPX track contained waypoints therefore showed a mix of blue and green pins. Waypoints now go through the same marker function as everything else, so the whole map uses one consistent marker style.

= 2.9.58 =
* Markers created with an add-on's own icon are now flagged as already styled, so the catch-up pass that exists for add-on scripts arriving late no longer re-applies an icon that is already correct. Together with the matching change in PeakMaps Pro 1.8.9 (which now loads its script before the map is drawn rather than lazily afterwards), this removes the brief flash where every marker appeared in the default green pin before switching to its configured colour.

= 2.9.57 =
* **Fixed: a "Read more" column appeared in the peaks table without being selected.** The Gutenberg block registered different default columns in PHP (`…,gpx,lenke`) than in its editor script (`…,gpx`) — which Gutenberg requires to match — so the block rendered a column the editor never showed as checked. The `[peakmaps_table]` shortcode had the same default. All three now agree, and `link` is **off by default**: the Name column already links to the peak, so a separate "Read more" column only duplicated that link. It is now an explicit, opt-in choice — selectable in the block's Columns panel (where it previously wasn't offered at all) or via `columns="…,link"` in the shortcode.

= 2.9.56 =
* Updated the readme's `Contributors` list and the plugin header's `Author` field to `consigno`, matching the WordPress.org account the plugin is submitted from (username `consigno`, registered to an address on the consigno.no domain declared in `Author URI` / `Plugin URI`).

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

== Upgrade Notice ==

= 2.4.61 =
* Internal: global class, constant, and function names renamed from nu_/NU_ to a PeakMaps prefix (storage, block names, shortcodes, and AJAX unchanged).

= 2.4.60 =
Preparation for distribution: readme, metadata, licenses, and cleanup on uninstall. Remember to clear the cache after updating.
