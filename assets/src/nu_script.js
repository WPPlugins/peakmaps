/**
 * PeakMaps — frontend map/table script (readable source).
 *
 * This is the human-readable source for assets/js/nu_script.js. The production
 * copy served to visitors (assets/js/nu_script.js) is a whitespace-minified
 * build of this exact file — same logic, same behaviour, just compacted for
 * smaller download size. No functionality differs between the two.
 *
 * To regenerate assets/js/nu_script.js from this file, run any standard JS
 * minifier (e.g. `npx terser assets/src/nu_script.js -o assets/js/nu_script.js
 * --compress --mangle`) or simply strip whitespace/newlines; no other build
 * step, bundler, or transpiler is involved.
 *
 * Handles: Leaflet map + marker-cluster setup, peak markers and popups,
 * GPX track loading/rendering, the Canvas elevation-profile chart, background
 * layer switching, the fullscreen/measure/geolocation controls, and the
 * frontend peak table AJAX filtering/pagination glue.
 */
/* Human-readable source: assets/src/nu_script.js (this file is a whitespace-minified build of it). */
function nuEscHtml(s) {
  return String(s == null ? "" : s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}
var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function(e) {
    return e
  },
  nu_loaded = 0,
  _nuGpxReady = !1,
  _nuGpxQueue = [],
  _nuProReady = !1,
  _nuProQueue = [];

/**
 * Localize Leaflet's OWN built-in control labels.
 *
 * Leaflet ships its button titles ("Zoom in" / "Zoom out") hardcoded in English inside
 * the library itself, so they are never touched by this plugin's translation file — which
 * is why they stayed English even with the plugin set to Norwegian, while every string
 * this plugin renders itself was translated. Overriding the control's prototype defaults
 * here (before any map is created) applies them to every map on the page, including maps
 * recreated by the fullscreen control. Leaflet copies `title` into `aria-label` too, so
 * this fixes the accessible name as well as the tooltip.
 */
function nuLocalizeLeaflet() {
  if (typeof L === 'undefined') { return; }
  if (L.Control && L.Control.Zoom && L.Control.Zoom.prototype.options) {
    L.Control.Zoom.prototype.options.zoomInTitle  = __('Zoom in', 'peakmaps');
    L.Control.Zoom.prototype.options.zoomOutTitle = __('Zoom out', 'peakmaps');
  }
}

function nuLoadGpxScripts(e) {
  if (_nuGpxReady) e();
  else if (_nuGpxQueue.push(e), !(_nuGpxQueue.length > 1)) {
    var t = "undefined" != typeof nu_lazy ? [nu_lazy.gpx] : [];
    ! function e(n) {
      if (n >= t.length) return _nuGpxReady = !0, _nuGpxQueue.forEach(function(e) {
        e()
      }), void(_nuGpxQueue = []);
      if (t[n]) {
        var o = document.createElement("script");
        o.src = t[n], o.async = !1, o.onload = function() {
          e(n + 1)
        }, o.onerror = function() {
          e(n + 1)
        }, document.head.appendChild(o)
      } else e(n + 1)
    }(0)
  }
}

function nuLoadProScript(e) {
  if (_nuProReady) e();
  else if (_nuProQueue.push(e), !(_nuProQueue.length > 1)) {
    if ("undefined" == typeof nu_lazy || !nu_lazy.pro) return _nuProReady = !0, _nuProQueue.forEach(function(e) {
      e()
    }), void(_nuProQueue = []);
    var n = document.createElement("script");
    n.src = nu_lazy.pro, n.async = !1;
    var o = function() {
      _nuProReady = !0, _nuProQueue.forEach(function(e) {
        e()
      }), _nuProQueue = []
    };
    n.onload = o, n.onerror = o, document.head.appendChild(n)
  }
}
jQuery(document).ready(function(e) {
  function t() {
    if (0 === nu_loaded) {
      var t = e(".nu-map-container");
      t.length && (nu_loaded = 1, t.each(function(t, n) {
        try {
          ! function(t) {
            var n = "nu-map-" + Math.floor(Date.now() * Math.random() * 1e3),
              o = "nu-graph-" + Math.floor(Date.now() * Math.random() * 100),
              a = e(t).find(".nu-map");
            a.attr("id", n), e(t).find(".nu-graph").attr("id", o);
            // Hide the elevation graph block until a track with real elevation data is
            // actually drawn (Y() shows it then). This keeps an empty graph box from sitting
            // under the map when the GPX has no elevation data, or when there is no track to
            // draw at all — in either case Y() never shows it, so it stays hidden.
            e(t).find(".nu-graph").hide();
            var r = JSON.parse(e(t).attr("data-settings") || "{}"),
              i = e(t).attr("data-loc") || "",
              l = "function" == typeof L.markerClusterGroup,
              s = "yes" !== r.cluster_mode;
            a.css({
              width: r.width || "100%",
              height: r.height || "400px"
            });
            var nz = parseInt(e(t).attr("data-zoom"), 10) || parseInt(r.zoom, 10) || 7;
            var c = [62, 10],
              p = e(t).attr("data-center") || r.center || "";
            if (p && "function" == typeof L.utm) try {
              var __nl = window.nuPosLL ? window.nuPosLL(p) : null;
              __nl && (c = __nl)
            } catch (e) {}
            var d = L.layerGroup(),
              f = L.layerGroup(),
              m = d;
            if (l) try {
              m = L.markerClusterGroup({
                chunkedLoading: !0,
                showCoverageOnHover: !1,
                spiderfyOnMaxZoom: !0,
                maxClusterRadius: parseInt(r.cluster_radius, 10) > 0 ? parseInt(r.cluster_radius, 10) : function(e) {
                  return e <= 4 ? 1e3 : e <= 6 ? 600 : e <= 8 ? 300 : e <= 10 ? 120 : e <= 12 ? 60 : 40
                }
              })
            } catch (e) {
              l = !1, m = d
            }
            var h = {},
              g = {},
              v = {},
              y = function() {},
              x = !1,
              _ = !1,
              b = null,
              k = [],
              _proAllMarkers = [],
              w = null,
              T = !(!window.matchMedia || !window.matchMedia("(pointer: coarse)").matches),
              M = {
                center: c,
                zoom: nz,
                layers: [d, f],
                dragging: !T,
                tap: !T
              };
            "yes" === r.fullscreen && "function" == typeof L.control.fullscreen && (M.fullscreenControl = !0, M.fullscreenControlOptions = {
              position: "topleft",
              title: __("Fullscreen", "peakmaps"),
              titleCancel: __("Exit fullscreen", "peakmaps")
            });
            nuLocalizeLeaflet();
            var C = L.map(n, M);
            C.dragging.enable();
            // Has the visitor moved or zoomed the map themselves? Then a track that finishes
            // loading afterwards must not yank the view away (see pmFitTrack()).
            var pmUserMoved = !1,
              pmFitting = !1;
            C.on("dragstart", function() {
              pmUserMoved = !0
            }), C.on("zoomstart", function() {
              pmFitting || (pmUserMoved = !0)
            });
            var E = {
                opentopo: {
                  name: __("OpenTopoMap", "peakmaps"),
                  url: "https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png",
                  subdomains: "abc",
                  attribution: __("Map data: &copy; OpenStreetMap contributors, SRTM | &copy; OpenTopoMap (CC-BY-SA)", "peakmaps"),
                  maxZoom: 17
                },
                osm: {
                  name: __("OpenStreetMap", "peakmaps"),
                  url: "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
                  subdomains: "abc",
                  attribution: __('&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors', "peakmaps"),
                  maxZoom: 19
                },
                satellite: {
                  name: __("Satellite", "peakmaps"),
                  url: "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}",
                  attribution: "Tiles &copy; Esri — Source: Esri, Maxar, Earthstar Geographics",
                  maxZoom: 19
                },
                esri_topo: {
                  name: __("Esri Topographic", "peakmaps"),
                  url: "https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}",
                  attribution: "Tiles &copy; Esri",
                  maxZoom: 19
                },
                carto_light: {
                  name: __("Light (CARTO)", "peakmaps"),
                  url: "https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}.png",
                  subdomains: "abcd",
                  attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a>',
                  maxZoom: 19
                },
                carto_dark: {
                  name: __("Dark (CARTO)", "peakmaps"),
                  url: "https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}.png",
                  subdomains: "abcd",
                  attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a>',
                  maxZoom: 19
                }
              },
              // PeakMaps Pro kan legge til ekstra kartlag (f.eks. Kartverket) via r.pro_layers.
              _proLayers = r.pro_layers && "object" == typeof r.pro_layers ? r.pro_layers : null;
            _proLayers && Object.keys(_proLayers).forEach(function(k) { E[k] = _proLayers[k]; });
            var G = r.base_layers && r.base_layers.length ? r.base_layers : ["opentopo", "osm"],
              P = r.default_layer || G[0] || "opentopo",
              S = {},
              O = null,
              z = null;
            G.forEach(function(e) {
              var t = E[e];
              if (t) {
                var n = {
                  attribution: t.attribution,
                  maxZoom: t.maxZoom || 18
                };
                t.subdomains && (n.subdomains = t.subdomains);
                var o = L.tileLayer(t.url, n);
                S[t.name] = o, O || (O = o), e === P && (z = o)
              }
            }), (z || O).addTo(C), l && (C.removeLayer(d), C.addLayer(m), m.on("spiderfied", function(e) {
              e.markers.forEach(function(e) {
                e._nuGpxUrl && !h[e._nuGpxUrl] && (h[e._nuGpxUrl] = !0, V(e._nuGpxUrl, pmIsLocUrl(e)))
              })
            }), y = function() {
              if (!x) {
                // Decided per GPX file, not per marker: several peaks can share one file (two
                // summits on one hike). The track shows when any of its markers stands on its
                // own; it is hidden only when none does and at least one is in a cluster.
                // (Per marker, the last one processed won, so a peak standing alone could lose
                // its track to another peak on the same file sitting in a cluster.)
                var e = C.getBounds(),
                  st = {};
                m.getLayers().forEach(function(t) {
                  if (t._nuGpxUrl) {
                    var u = t._nuGpxUrl,
                      n = m.getVisibleParent(t),
                      s0 = st[u] || (st[u] = {
                        own: 0,
                        clu: 0,
                        mk: t
                      });
                    n === t ? (s0.own = 1, s0.mk = t) : n && (s0.clu = 1)
                  }
                }), Object.keys(st).forEach(function(u) {
                  var s0 = st[u],
                    o = g[u];
                  // The track of the map's own peak (data-loc) can be pinned: always on the
                  // map, also while its marker is in a cluster (see pmLocPinned).
                  if (pmLocPinned() && pmIsLocUrl(s0.mk)) h[u] && o && !C.hasLayer(o) && C.addLayer(o);
                  else if (s0.own) h[u] ? o && !C.hasLayer(o) && C.addLayer(o) : (h[u] = !0, V(u, pmIsLocUrl(s0.mk)));
                  else if (s0.clu) o && C.hasLayer(o) && C.removeLayer(o);
                  else if (o && C.hasLayer(o)) {
                    var a = v[u];
                    a && a.isValid() && e.intersects(a) || C.removeLayer(o)
                  }
                })
              }
            }, C.on("zoomend moveend", y), m.on("animationend", y));

            function I(t) {
              if (x = t) {
                w && (w.innerHTML = '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><circle cx="8" cy="8" r="3"/><circle cx="2" cy="4" r="1.5"/><circle cx="14" cy="4" r="1.5"/><circle cx="2" cy="12" r="1.5"/><circle cx="14" cy="12" r="1.5"/><line x1="3.5" y1="5" x2="6" y2="7" stroke="currentColor" stroke-width="1.2"/><line x1="12.5" y1="5" x2="10" y2="7" stroke="currentColor" stroke-width="1.2"/><line x1="3.5" y1="11" x2="6" y2="9" stroke="currentColor" stroke-width="1.2"/><line x1="12.5" y1="11" x2="10" y2="9" stroke="currentColor" stroke-width="1.2"/></svg>'), w && (w.title = __("Return to cluster mode", "peakmaps")), w && e(w).addClass("nu-showall-active"), C.removeLayer(m), b = L.layerGroup();
                var n = function(e) {
                  e.forEach(function(e) {
                    b.addLayer(e), R(e)
                  }), b.addTo(C)
                };
                if (k.length) n(k);
                else var o = setInterval(function() {
                  k.length && (clearInterval(o), n(k))
                }, 200)
              } else w && (w.innerHTML = '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><circle cx="2.5" cy="2.5" r="2"/><circle cx="13.5" cy="2.5" r="2"/><circle cx="8" cy="8" r="2"/><circle cx="2.5" cy="13.5" r="2"/><circle cx="13.5" cy="13.5" r="2"/></svg>'), w && (w.title = __("Show all peaks and GPX tracks", "peakmaps")), w && e(w).removeClass("nu-showall-active"), b && (b.clearLayers(), C.removeLayer(b), b = null), k.forEach(function(e) {
                // Only tracks that belong to a marker: y() puts back the ones whose marker is
                // on show. Tracks of peaks without a marker have nothing to bring them back,
                // so they stay (they used to vanish until the page was reloaded).
                var o = e._nuGpxUrl && g[e._nuGpxUrl];
                o && C.hasLayer(o) && C.removeLayer(o)
              }), C.addLayer(m), m.once("animationend", function() {
                y()
              }), setTimeout(y, 600)
            }

            function U() {
              I(!x)
            }

            function R(e) {
              e._nuGpxUrl && (h[e._nuGpxUrl] ? g[e._nuGpxUrl] && !C.hasLayer(g[e._nuGpxUrl]) && C.addLayer(g[e._nuGpxUrl]) : (h[e._nuGpxUrl] = !0, V(e._nuGpxUrl, pmIsLocUrl(e))))
            }
            if (l && "no" !== r.show_cluster_btn) {
              var W = L.Control.extend({
                options: {
                  position: "topleft"
                },
                onAdd: function() {
                  var e = L.DomUtil.create("div", "leaflet-bar leaflet-control"),
                    t = L.DomUtil.create("a", "nu-showall-btn", e);
                  return t.href = "#", w = t, t.title = __("Show all peaks and GPX tracks", "peakmaps"), t.innerHTML = '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><circle cx="2.5" cy="2.5" r="2"/><circle cx="13.5" cy="2.5" r="2"/><circle cx="8" cy="8" r="2"/><circle cx="2.5" cy="13.5" r="2"/><circle cx="13.5" cy="13.5" r="2"/></svg>', t.setAttribute("role", "button"), t.setAttribute("aria-label", __("Show all peaks and GPX tracks", "peakmaps")), L.DomEvent.on(t, "click", function(e) {
                    L.DomEvent.preventDefault(e), L.DomEvent.stopPropagation(e), U()
                  }), e
                }
              });
              C.addControl(new W)
            }
            var A = "no" !== r.show_ruter && "null" !== r.show_ruter,
              Z = "no" !== r.show_punkter && "null" !== r.show_punkter;
            A || C.removeLayer(f);
            Z ? j(m) : C.removeLayer(m);
            "hide" !== (r.scale_unit || "metric") && L.control.scale({
              metric: "imperial" !== (r.scale_unit || "metric"),
              imperial: "metric" !== (r.scale_unit || "metric"),
              maxWidth: 200
            }).addTo(C), Object.keys(S).length > 1 && L.control.layers(S, null, {
              position: "topright"
            }).addTo(C);
            "undefined" != typeof nu_lazy && setTimeout(function() {
              function loadScript(src, cb) {
                var el = document.createElement("script");
                el.src = src, el.async = !1, el.onload = cb || function() {}, el.onerror = cb || function() {}, document.head.appendChild(el);
              }
              "no" !== r.show_measure && nu_lazy.draw && loadScript(nu_lazy.draw, function() {
                window.NUDrawTool && window.NUDrawTool.attach(C, {
                  i18n: function(s) { return "function" == typeof __ ? __(s, "peakmaps") : s; }
                });
              });
              "no" !== r.show_geolet && nu_lazy.geolet && loadScript(nu_lazy.geolet, function() {
                "function" == typeof L.geolet && L.geolet({ position: "topleft", title: __("Find position", "peakmaps") }).addTo(C);
              });
              nuLoadProScript(function() {
                if ("function" == typeof window.peakmapsProMarker) {
                  // Catch-up pass, for the case where an add-on's script only became available
                  // after the markers were already drawn. When it loaded in time (the normal
                  // case), every marker is flagged _pmStyled and this loop does nothing —
                  // no re-icon, and so no visible colour change after the map appears.
                  for (var pmi = 0; pmi < _proAllMarkers.length; pmi++) {
                    (function(mk) {
                      if (mk._pmStyled) return;
                      var ll = mk.getLatLng ? mk.getLatLng() : null;
                      if (!ll) return;
                      var newIcon = window.peakmapsProMarker(ll, r);
                      if (newIcon && newIcon.options && newIcon.options.icon) {
                        mk.setIcon(newIcon.options.icon);
                      }
                    })(_proAllMarkers[pmi]);
                  }
                }
                "function" == typeof window.peakmapsProMapReady && window.peakmapsProMapReady(C, r, e(t));
              });
            }, 800);
            var F, N = e("<div>").css({
              position: "absolute",
              top: "50%",
              left: "50%",
              transform: "translate(-50%,-50%)",
              background: "rgba(0,0,0,0.65)",
              color: "#fff",
              padding: "8px 18px",
              borderRadius: "4px",
              fontSize: "14px",
              pointerEvents: "none",
              zIndex: 1e3,
              opacity: 0,
              transition: "opacity 0.25s",
              whiteSpace: "nowrap"
            });

            function D(e) {
              N.text(e || __("Use Ctrl + scroll to zoom", "peakmaps")), N.css("opacity", 1), clearTimeout(F), F = setTimeout(function() {
                N.css("opacity", 0)
              }, 2e3)
            }
            a.parent().css("position", "relative").append(N), C.scrollWheelZoom.disable(), a[0].addEventListener("wheel", function(e) {
              document.fullscreenElement || document.webkitFullscreenElement ? C.scrollWheelZoom.enable() : e.ctrlKey || e.metaKey ? (e.preventDefault(), e.stopPropagation(), C.scrollWheelZoom.enable(), clearTimeout(F), F = setTimeout(function() {
                C.scrollWheelZoom.disable()
              }, 1e3)) : (C.scrollWheelZoom.disable(), D())
            }, {
              passive: !1
            }), T && (a[0].style.setProperty("touch-action", "pan-x pan-y", "important"), C.touchZoom.enable(), C.dragging.disable(), a[0].addEventListener("touchstart", function(e) {
              e.touches.length >= 2 ? (C.dragging.enable(), N.css("opacity", 0)) : (C.dragging.disable(), D(__("Use two fingers to move the map", "peakmaps")))
            }, {
              passive: !0
            }), a[0].addEventListener("touchend", function(e) {
              e.touches.length < 2 && setTimeout(function() {
                C.dragging.disable()
              }, 0)
            }, {
              passive: !0
            }));

            function H(e, t) {
              var __r = (void 0 === t || null === t || "" === t) ? e : (e + "," + t);
              return window.nuPosLL ? window.nuPosLL(__r) : null
            }

            function B(e) {
              if ("function" == typeof window.peakmapsProMarker) {
                var pm = window.peakmapsProMarker(e, r);
                // Already drawn with the add-on's own icon — flag it so the catch-up loop
                // below doesn't pointlessly re-apply the same icon to it later.
                if (pm) { pm._pmStyled = true; return pm; }
              }
              var o = '<svg width="26" height="38" viewBox="0 0 26 38" xmlns="http://www.w3.org/2000/svg"><path d="M13 0C5.82 0 0 5.82 0 13c0 9.75 13 25 13 25s13-15.25 13-25C26 5.82 20.18 0 13 0z" fill="#2d8a4f" stroke="#fff" stroke-width="1.5"/><circle cx="13" cy="13" r="5" fill="#fff"/></svg>';
              return L.marker(e, {
                icon: L.divIcon({
                  html: o,
                  className: "nu-svg-pin",
                  iconSize: [26, 38],
                  iconAnchor: [13, 38],
                  popupAnchor: [0, -34]
                })
              })
            }

            function j(n) {
              var o = e(t).attr("data-peaks");
              if (o) {
                var a;
                try {
                  a = JSON.parse(o)
                } catch (e) {
                  return void console.error("[PeakMaps] data-peaks parse error:", e)
                }
                // Distinct GPX files, not peaks with a file: two summits on one hike share a
                // track, and that is still a single-track map.
                a && a.length && (pmTracks = Object.keys(a.reduce(function(o, e) {
                  return e.gpx_url && (o[e.gpx_url] = 1), o
                }, {})).length, _ = 1 === pmTracks,
                // A hike map: the peaks chosen for it (view=) with at most seven tracks (a hike
                // over several days, a track per day), or one track and only a few peaks.
                // Its peaks are shown each on its own, never gathered in a cluster — a hike
                // over three summits shouldn't show a "3" bubble that has to be clicked open —
                // and all its tracks show from the start.
                pmHike = pmTracks >= 1 && ("1" === e(t).attr("data-view") ? pmTracks <= 7 : 1 === pmTracks && a.length <= 15),
                Q(a, n))
              }
            }

            // The drawn segments of a parsed GPX file: its tracks, or its routes if it has none.
            function pmTrackSegs(gpx) {
              var segs = [];
              (gpx.tracks.length ? gpx.tracks : gpx.routes).forEach(function(tr) {
                (tr.segments && tr.segments.length ? tr.segments : [tr.points || []]).forEach(function(sg) {
                  sg.length && segs.push(sg)
                })
              });
              return segs
            }

            // Map → profile: an invisible, wider copy of the map's own track catches the
            // pointer (the visible 3 px line is too thin to hover comfortably). Moving over
            // it shows that spot in the elevation profile, with the dot on the map snapped
            // to the track; a tap on a phone does the same.
            function pmTrackHit(gpx, layer) {
              var segs = pmTrackSegs(gpx);
              if (!segs.length || !e("#" + o).length) return;
              var prof = function() {
                  return e("#" + o).data("pmElev")
                },
                hit = L.polyline(segs.map(function(sg) {
                  return sg.map(function(p) {
                    return [p.lat, p.lon]
                  })
                }), {
                  weight: 18,
                  opacity: 0,
                  className: "nu-track-hit",
                  // Let clicks continue to the map, so the measuring tool can still place a
                  // point right on the track.
                  bubblingMouseEvents: !0
                });
              hit.on("mousemove click", function(ev) {
                var st = prof();
                st && st.showAt && st.showAt(ev.latlng)
              }).on("mouseout", function() {
                var st = prof();
                st && st.hideAt && st.hideAt()
              }), layer.addLayer(hit)
            }

            // Distance markers (every 1 km — 0.5 / 2 / 5 / 10 km depending on the length) and
            // arrows in the walking direction halfway between them, on the map's own track.
            // Off by default; a "km" button on the map switches them on and off, and the
            // visitor's choice is remembered in this browser.
            var pmDecor = null;
            function pmTrackDecor(gpx) {
              // Only on a map with a single GPX track: on an overview map with many tracks the
              // centre peak's markers (and the "km" button) would be clutter — also when a
              // visitor switched them on elsewhere, which is remembered for this browser.
              if (pmDecor || pmTracks > 1) return;
              var segs = pmTrackSegs(gpx);
              if (!segs.length) return;
              var pts = [],
                cum = 0;
              segs.forEach(function(sg) {
                sg.forEach(function(p, k) {
                  k > 0 && (cum += ee(sg[k - 1].lat, sg[k - 1].lon, p.lat, p.lon)), pts.push({
                    lat: p.lat,
                    lon: p.lon,
                    d: cum,
                    first: 0 === k
                  })
                })
              });
              if (!(cum > 0)) return;
              var step = cum < 3e3 ? 500 : cum <= 15e3 ? 1e3 : cum <= 4e4 ? 2e3 : cum <= 1e5 ? 5e3 : 1e4,
                j = 0,
                at = function(D) {
                  for (; j < pts.length - 2 && pts[j + 1].d < D;) j++;
                  var a = pts[j],
                    b = pts[j + 1] || a,
                    f = b.d > a.d && !b.first ? (D - a.d) / (b.d - a.d) : 0;
                  return L.latLng(a.lat + (b.lat - a.lat) * f, a.lon + (b.lon - a.lon) * f)
                },
                col = r.line_color || "#d93025",
                grp = L.layerGroup(),
                labels = [],
                arrows = [];
              for (var D = step; D < cum - step * .25; D += step) {
                var km = D / 1e3;
                grp.addLayer(labels[labels.length] = L.marker(at(D), {
                  interactive: !1,
                  keyboard: !1,
                  zIndexOffset: -1e3,
                  icon: L.divIcon({
                    className: "",
                    iconSize: [0, 0],
                    html: '<div class="nu-km-label" style="border-color:' + col + '">' + nuNum(km, 1) + " km</div>"
                  })
                }))
              }
              j = 0;
              for (var A = step / 2; A < cum; A += step) {
                // Direction from ~25 m before to ~25 m after, in map (Web Mercator) space,
                // which is conformal — so the angle on screen is the same at every zoom.
                j = 0;
                var p0 = L.CRS.EPSG3857.project(at(Math.max(0, A - 25)));
                j = 0;
                var p1 = L.CRS.EPSG3857.project(at(Math.min(cum, A + 25))),
                  ang = Math.atan2(p1.x - p0.x, p1.y - p0.y) * 180 / Math.PI;
                j = 0;
                grp.addLayer(arrows[arrows.length] = L.marker(at(A), {
                  interactive: !1,
                  keyboard: !1,
                  zIndexOffset: -2e3,
                  icon: L.divIcon({
                    className: "",
                    iconSize: [0, 0],
                    html: '<svg class="nu-dir-arrow" width="18" height="18" viewBox="0 0 16 16" style="transform:translate(-9px,-9px) rotate(' + ang.toFixed(1) + 'deg)"><path d="M8 1.5 13.5 14 8 10.8 2.5 14Z" fill="' + col + '" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg>'
                  })
                }))
              }
              pmDecor = grp;
              // Hide whatever would collide on screen — labels first (in order), then arrows —
              // so a zoomed-out map or an out-and-back track (where the way back runs on top
              // of the way out) doesn't turn into a pile of overlapping tags. Re-done on zoom.
              var declutter = function() {
                if (!on) return;
                // Labels are ~50 × 20 px boxes, arrows ~16 px: compare boxes, not circles.
                // Items are placed in order along the track. On a collision the earlier item
                // wins — so on an out-and-back hike the way out keeps its markers and the way
                // back gives way — except that a label beats an arrow from the same stretch
                // (within one interval of it), so distance labels never lose to arrows.
                var kept = [];
                order.forEach(function(it) {
                  var pt = C.latLngToLayerPoint(it.m.getLatLng()),
                    hw = it.label ? 25 : 8,
                    hh = it.label ? 10 : 8,
                    hits = kept.filter(function(k) {
                      return Math.abs(k.x - pt.x) < k.hw + hw && Math.abs(k.y - pt.y) < k.hh + hh
                    }),
                    ok = !hits.length || it.label && hits.every(function(k) {
                      return !k.label && it.d - k.d <= step
                    });
                  ok && hits.forEach(function(k) {
                    k.m.setOpacity(0), kept.splice(kept.indexOf(k), 1)
                  }), it.m.setOpacity(ok ? 1 : 0), ok && kept.push({
                    x: pt.x,
                    y: pt.y,
                    hw: hw,
                    hh: hh,
                    d: it.d,
                    label: it.label,
                    m: it.m
                  })
                })
              };
              var order = labels.map(function(m, k) {
                return { m: m, d: (k + 1) * step, label: 1 }
              }).concat(arrows.map(function(m, k) {
                return { m: m, d: step / 2 + k * step, label: 0 }
              })).sort(function(x, y) {
                return x.d - y.d
              });
              C.on("zoomend", declutter);
              var on = !1;
              try {
                on = "1" === window.localStorage.getItem("peakmaps_km")
              } catch (x) {}
              var btn, set = function(v) {
                  on = v, on ? (grp.addTo(C), declutter()) : C.removeLayer(grp);
                  if (btn) {
                    var t = on ? __("Hide distance markers and direction", "peakmaps") : __("Show distance markers and direction", "peakmaps");
                    btn.title = t, btn.setAttribute("aria-label", t), btn.setAttribute("aria-pressed", on ? "true" : "false"), L.DomUtil[on ? "addClass" : "removeClass"](btn, "nu-km-active")
                  }
                },
                Ctl = L.Control.extend({
                  options: {
                    position: "topleft"
                  },
                  onAdd: function() {
                    var box = L.DomUtil.create("div", "leaflet-bar leaflet-control");
                    return btn = L.DomUtil.create("a", "nu-km-btn", box), btn.href = "#", btn.setAttribute("role", "button"), btn.innerHTML = "km", L.DomEvent.disableClickPropagation(box), L.DomEvent.on(btn, "click", function(ev) {
                      L.DomEvent.preventDefault(ev), set(!on);
                      try {
                        window.localStorage.setItem("peakmaps_km", on ? "1" : "0")
                      } catch (x) {}
                    }), box
                  }
                });
              C.addControl(new Ctl), set(on)
            }

            // Start and finish of the map's own peak's track, as small round markers on the
            // line (green = start, red = finish; one marker when the hike is a round trip,
            // i.e. it ends within 50 m of where it began). Routes are used when the file has no
            // track. They sit in the track's own layer group, so they show and hide with it.
            // Only on maps with a single GPX track: on an overview map they would be clutter.
            function pmStartFinish(gpx, layer) {
              var segs = pmTrackSegs(gpx);
              if (!segs.length) return;
              var a = segs[0][0],
                b = segs[segs.length - 1][segs[segs.length - 1].length - 1],
                mk = function(p, col, label) {
                  return L.circleMarker([p.lat, p.lon], {
                    radius: 7,
                    color: "#fff",
                    weight: 2.5,
                    fillColor: col,
                    fillOpacity: 1,
                    bubblingMouseEvents: !1
                  }).bindTooltip(label, {
                    direction: "top",
                    offset: [0, -6]
                  })
                };
              if (ee(a.lat, a.lon, b.lat, b.lon) < 50) layer.addLayer(mk(a, "#2e7d32", __("Start and finish", "peakmaps")));
              else layer.addLayer(mk(b, "#c62828", __("Finish", "peakmaps"))), layer.addLayer(mk(a, "#2e7d32", __("Start", "peakmaps")))
            }

            // Zoom the map so the whole track of the map's own peak is in view. The map first
            // opens centred on the peak at the configured zoom; on a long hike that could leave
            // most of the track outside the frame. The peak itself is kept in the frame too
            // (when it is near the track). Not done if the visitor has already moved/zoomed
            // the map, or with fit="no" on the shortcode. A map that is hidden when the track
            // loads (a tab, an accordion) is fitted the moment it gets a size.
            // Only on a map with a single GPX track (a peak's own page). On a map with many
            // peaks/tracks the configured centre peak and zoom level are what the site owner
            // chose and are kept — fit="yes" on the shortcode zooms to the centre peak's
            // track there too, fit="no" never zooms.
            // No initializers: this line runs after j() has set them (see pmLoc below).
            var pmTracks, pmHike;
            // Is the centre peak's track pinned to the map (always loaded, never hidden in a
            // cluster)? Yes on a map with a single GPX track, on a map with an elevation
            // profile (the profile belongs to that track, so both show from the start), or
            // with fit="yes"; no on an overview map with several tracks and no profile.
            // Is this marker's GPX file the map's own peak's track? Also true for another peak
            // that shares the file, so the track gets its profile and km markers whichever
            // marker loads it.
            function pmIsLocUrl(mk) {
              return !!(mk && (mk._nuIsLoc || pmLoc && pmLoc.gpx && mk._nuGpxUrl === pmLoc.gpx))
            }

            function pmLocPinned() {
              return !(pmTracks > 1) || "yes" === r.fit_track || !!e("#" + o).length
            }
            // All the tracks loaded so far, together (a hike over several days: the map shows
            // the whole hike, not just the centre peak).
            function pmAllTracks() {
              var u = null;
              Object.keys(v).forEach(function(k) { v[k] && v[k].isValid() && (u ? u.extend(v[k]) : u = L.latLngBounds(v[k].getSouthWest(), v[k].getNorthEast())) });
              return u
            }

            function pmFitTrack(b) {
              if ("no" === r.fit_track || "yes" !== r.fit_track && pmTracks > 1 && !pmHike || pmUserMoved || !b || !b.isValid()) return;
              var ll = pmLoc && pmLoc.latlng;
              ll && b.pad(1).contains(ll) && (b = L.latLngBounds(b.getSouthWest(), b.getNorthEast()).extend(ll));
              var go = function() {
                pmUserMoved || (pmFitting = !0, C.fitBounds(b, {
                  padding: [24, 24],
                  maxZoom: 16,
                  animate: !1
                }), pmFitting = !1)
              };
              var sz = C.getSize();
              if (sz.x > 0 && sz.y > 0) go();
              else if ("function" == typeof window.ResizeObserver) {
                var ro = new ResizeObserver(function() {
                  C.getContainer().clientWidth > 0 && C.getContainer().clientHeight > 0 && (ro.disconnect(), C.invalidateSize(), go())
                });
                ro.observe(C.getContainer())
              }
            }

            // The peak whose track gets the elevation profile (the map's data-loc peak), with
            // its registered height and position, so an add-on can relate the profile to it.
            // Declared without an initializer on purpose: this line runs AFTER Q() has
            // already been called during map setup, and "= null" here would wipe the value.
            // pmPeaks: every peak on the map with its registered height and position (for the
            // same add-on: the hike's highest summit may be another peak than the centre one).
            // pmMarks: the peaks shown with a marker (name and position), for marking them in
            // the elevation profile where the track passes them.
            var pmLoc, pmPeaks, pmMarks;

            function Q(e, t) {
              var n = null;
              if (i)
                for (var o = 0; o < e.length; o++)
                  if (e[o].slug && e[o].slug === i || e[o].name && e[o].name.toLowerCase() === i.toLowerCase()) {
                    n = e[o];
                    break
                  } if (n && (pmLoc = {
                  name: n.name || "",
                  gpx: n.gpx_url || "",
                  hoyde_m: null == n.hoyde_m || "" === n.hoyde_m ? null : parseFloat(n.hoyde_m),
                  latlng: n.position ? H(n.position) : null
                }), n && n.position) {
                var c = H(n.position);
                if (c) {
                  C.setView(c, nz)
                }
              }
              pmPeaks = e.map(function(p) {
                var hm = null == p.hoyde_m || "" === p.hoyde_m ? NaN : parseFloat(p.hoyde_m), ll = p.position ? H(p.position) : null;
                return isFinite(hm) && hm > 0 && ll ? { name: p.name || "", hoyde_m: hm, latlng: ll } : null
              }).filter(Boolean);
              pmMarks = e.map(function(p) {
                var ll = p.position ? H(p.position) : null;
                return ll && !(p.vis_markor === 0 || p.vis_markor === "0") ? { name: p.name || "", latlng: ll } : null
              }).filter(Boolean);
              // The map's own track: the centre peak's, or — when the map shows a single track
              // that belongs to another of its peaks (or the map has no centre peak) — that
              // one. It loads up front and gets the elevation profile, start and finish.
              var pmMainUrl = n && n.gpx_url ? n.gpx_url : (1 === pmTracks ? ((e.filter(function(p) { return p.gpx_url })[0] || {}).gpx_url || "") : ""),
                pmIsMain = function(p) { return !!pmMainUrl && p.gpx_url === pmMainUrl };
              for (var u = 0; u < e.length; u++) {
                var d = e[u];
                if (d.position) {
                  var m = H(d.position);
                  if (m) {
                    // Per-peak "show marker" flag. When it's 0, we still draw this peak's GPX
                    // track, but place no marker for it — for tracks that aren't really a
                    // summit. Default is on: only an explicit "0" turns it off.
                    if (d.vis_markor != null && (d.vis_markor === 0 || d.vis_markor === "0")) {
                      var xNoMk = d.gpx_url || "";
                      if (xNoMk && !h[xNoMk]) { h[xNoMk] = !0; V(xNoMk, pmIsMain(d)); }
                      continue;
                    }
                    var g = '<div class="l-popup">' + (d.link_url ? '<label><a href="' + nuEscHtml(d.link_url) + '">' + nuEscHtml(d.name) + "</a></label>" : "<label>" + nuEscHtml(d.name) + "</label>") + "<br><span>" + nuEscHtml(d.hoyde_tekst || "") + "</span></div>",
                      v = B(m).bindPopup(g),
                      x = d.gpx_url || "",
                      _ = pmIsMain(d);
                    _proAllMarkers.push(v);
                    v.on("mouseover", function() {
                      this.openPopup()
                    }), l ? (v._nuGpxUrl = x, v._nuIsLoc = _, k.push(v), function(e, t, n) {
                      e.on("click", function() {
                        t && !h[t] && (h[t] = !0, V(t, n))
                      })
                    }(v, x, _)) : (x && !h[x] && (h[x] = !0, V(x, _)), function(e, t, n) {
                      e.on("click", function() {
                        t && !h[t] && (h[t] = !0, V(t, n))
                      })
                    }(v, x, _)), t.addLayer(v)
                  }
                }
              }
              // The map's own track is loaded up front, except on a clustered overview map,
              // where it loads when its marker is shown on its own (like the others). A hike
              // map starts with every peak shown (the cluster button still gathers them).
              pmMainUrl && !h[pmMainUrl] && (!l || pmLocPinned()) && (h[pmMainUrl] = !0, V(pmMainUrl, !0)), l && (setTimeout(y, 300), (s || pmHike) && I(!0))
            }

            function q(n, o, a) {
              var r = n;
              try {
                if (new URL(n, window.location.href).origin !== window.location.origin) {
                  var i = e(t).attr("data-proxy");
                  i && (r = i + (i.indexOf("?") > -1 ? "&" : "?") + "url=" + encodeURIComponent(n))
                }
              } catch (e) {}
              // Fetched as plain text: the GPX parser does its own DOMParser pass, so letting
              // jQuery parse the XML first (and then serializing it back to a string) only
              // doubled the work on large files.
              e.ajax({ url: r, dataType: "text" }).done(o).fail(a)
            }

            function J(n, o) {
              var pr = r, pc = e(t), pl = _;
              nuLoadProScript(function() {
                "function" == typeof window.peakmapsProOnGpxLoaded && window.peakmapsProOnGpxLoaded(n, o, pr, pc, pl);
              });
            }

            function V(t, n) {
              if (t) {
                var a = t;
                // The detailed «F» variant (aksla.gpx → akslaF.gpx) on single-track maps — not when the
                // link already points to one (no "akslaFF.gpx" request).
                "yes" === r.hires_gpx && _ && !/F\.gpx(\?|#|$)/.test(t) && (a = t.replace(/(\.gpx)(\?|#|$)/i, "F$1$2")), nuLoadGpxScripts(function() {
                  var i = L.layerGroup().addTo(C);

                  function l(a, l) {
                    var s = a && a.documentElement ? a.documentElement.outerHTML : a;
                    if (s) {
                      var c = new gpxParser;
                      c.parse(s);
                      // The high-resolution «F» variant answered, but with something that has no
                      // track or route in it (a web page, a broken file): use the normal file
                      // instead of drawing nothing. (Only a missing file fell back before.)
                      if (!c.tracks.length && !c.routes.length && l !== t) {
                        q(t, function(e) {
                          pmParseGpx(e, t)
                        }, function() {
                          console.error("[PeakMaps] Could not load GPX:", t)
                        });
                        return
                      }
                      c.waypoints.forEach(function(e) {
                        // Waypoints from inside the GPX file go through B() like every other
                        // marker, so they use the map's configured marker style. They used to
                        // be created with a bare L.marker(), which gave them Leaflet's own
                        // default blue pin — so a map whose GPX track contained waypoints
                        // showed those in blue next to the peaks' green/configured pins.
                        i.addLayer(B([e.lat, e.lon]).bindPopup(nuEscHtml(e.name || "")))
                      });
                      var p = [];
                      c.tracks.forEach(function(e) {
                        $(e, i), e.points.forEach(function(e) {
                          p.push([e.lat, e.lon])
                        })
                      }), c.routes.forEach(function(e) {
                        $(e, i), e.points.forEach(function(e) {
                          p.push([e.lat, e.lon])
                        })
                      }), n && pmTrackHit(c, i), n && pmTrackDecor(c), n && "no" !== r.show_start_end && !(pmTracks > 1) && pmStartFinish(c, i), pmSlopeOn(n) && pmSlopeTrack(c, i, n), p.length && (v[t] = L.latLngBounds(p)), p.length && (pmHike && pmTracks > 1 ? pmFitTrack(pmAllTracks()) : n && pmFitTrack(v[t])), n && (c.tracks.length || c.routes.length) && e("#" + o).length && Y(e("#" + o), c.tracks, r.graph_color || r.line_color || "#e74c3c", r, c.routes), J(l, t)
                    }
                  }
                  // Own name for l(): inside it, "l" is the URL parameter.
                  var pmParseGpx = l;
                  g[t] = i, q(a, function(e) {
                    l(e, a)
                  }, function() {
                    a !== t ? q(t, function(e) {
                      l(e, t)
                    }, function() {
                      console.error("[PeakMaps] Could not load GPX:", t)
                    }) : console.error("[PeakMaps] Could not load GPX:", t)
                  })
                })
              }
            }

            // ── The track coloured by steepness (Settings → Map: "Steepness button") ─────
            // A button among the map's controls on the left switches it on and off (the
            // visitor's choice is remembered in the browser). On: the map's own track (and
            // every track of a hike map) in the same six gradient classes as the profile, over
            // the plain line, with a small legend in the corner. Gradient: the same smoothing
            // and 100 m window as the profile, so map and profile agree; with an elevation
            // profile the line is redrawn from the profile's own points (heights calibrated by
            // an add-on included). Not clickable: the plain line under it keeps the hover link
            // to the profile.
            var pmMainSlope, pmSlopeLegend, pmSlopeAll, pmSlopeOnNow, pmSlopeBtn;

            function pmSlopeOn(main) {
              return "yes" === r.line_slope && (main || pmHike)
            }

            // Gradient (rise/run) for points {ele, dist}, as in the elevation profile.
            function pmAddSlopes(e) {
              var N = e.length;
              if (N < 2) return e;
              var sp = [];
              for (var _i = 1; _i < N; _i++) sp.push(e[_i].dist - e[_i - 1].dist);
              sp.sort(function(x, y) { return x - y });
              var half = Math.max(25, (sp[Math.floor(sp.length / 2)] || 0) * 2), sm = new Array(N), lo = 0, hi = -1, sum = 0;
              for (var _j = 0; _j < N; _j++) {
                var dd = e[_j].dist;
                while (hi + 1 < N && e[hi + 1].dist <= dd + half) { hi++; sum += e[hi].ele }
                while (e[lo].dist < dd - half) { sum -= e[lo].ele; lo++ }
                sm[_j] = sum / (hi - lo + 1)
              }
              var halfS = Math.max(50, half), s0 = 0, s1 = 0;
              for (var _g = 0; _g < N; _g++) {
                var dg = e[_g].dist;
                while (s1 + 1 < N && e[s1 + 1].dist <= dg + halfS) s1++;
                while (e[s0].dist < dg - halfS) s0++;
                var run = e[s1].dist - e[s0].dist;
                e[_g].sl = run > 0 ? (sm[s1] - sm[s0]) / run : 0
              }
              return e
            }

            // Points of parsed tracks with height: {lat, lon, ele, dist, seg}.
            function pmSlopePoints(list) {
              var out = [], dist = 0, segNo = 0;
              (list || []).forEach(function(trk) {
                (trk.segments && trk.segments.length ? trk.segments : [trk.points || []]).forEach(function(sg) {
                  var prev = null;
                  segNo++;
                  sg.forEach(function(p) {
                    prev && (dist += ee(prev.lat, prev.lon, p.lat, p.lon)), prev = p;
                    "number" == typeof p.ele && isFinite(p.ele) && out.push({ lat: p.lat, lon: p.lon, ele: p.ele, dist: dist, seg: segNo })
                  })
                })
              });
              return out
            }

            // Draw points that carry `sl` (and `seg`) as coloured runs into `layer`.
            function pmSlopeDraw(pts, layer) {
              if (!pts || pts.length < 2 || "number" != typeof pts[1].sl) return;
              var w = parseInt(r.line_width, 10) || 3, runs = [], from = 0, cls = pmSlopeClass(pts[1].sl);
              for (var q = 1; q < pts.length; q++) {
                var cq = pmSlopeClass(pts[q].sl), brk = pts[q].seg !== pts[q - 1].seg;
                (cq !== cls || brk) && (runs.push([from, brk ? q - 1 : q, cls]), from = brk ? q : q, cls = cq)
              }
              runs.push([from, pts.length - 1, cls]);
              // Runs shorter than 40 m take the class of the run before them (same segment),
              // so the line doesn't flicker between colours every few metres.
              for (var rr = 1; rr < runs.length; rr++) {
                var a = runs[rr], b = runs[rr - 1];
                pts[a[1]].dist - pts[a[0]].dist < 40 && pts[a[0]].seg === pts[b[1]].seg && (a[2] = b[2])
              }
              for (rr = 1; rr < runs.length; rr++) {
                runs[rr][2] === runs[rr - 1][2] && pts[runs[rr][0]].seg === pts[runs[rr - 1][1]].seg && (runs[rr - 1][1] = runs[rr][1], runs.splice(rr, 1), rr--)
              }
              runs.forEach(function(r0) {
                if (r0[1] <= r0[0]) return;
                for (var ll = [], _k = r0[0]; _k <= r0[1]; _k++) ll.push([pts[_k].lat, pts[_k].lon]);
                L.polyline(ll, { color: PM_SLOPE_COLORS[r0[2]], weight: w, opacity: 1, lineCap: "round", lineJoin: "round", interactive: !1 }).addTo(layer)
              })
            }

            // Show or hide every coloured track, the legend and the button's state.
            function pmSlopeSet(on) {
              pmSlopeOnNow = !!on;
              (pmSlopeAll || []).forEach(function(x) { on ? x.group.hasLayer(x.layer) || x.group.addLayer(x.layer) : x.group.removeLayer(x.layer) });
              on ? pmSlopeLegendAdd() : pmSlopeLegend && (C.removeControl(pmSlopeLegend), pmSlopeLegend = null);
              if (pmSlopeBtn) {
                var tt = on ? __("Hide steepness on the track", "peakmaps") : __("Show steepness on the track", "peakmaps");
                pmSlopeBtn.title = tt, pmSlopeBtn.setAttribute("aria-label", tt), pmSlopeBtn.setAttribute("aria-pressed", on ? "true" : "false"), L.DomUtil[on ? "addClass" : "removeClass"](pmSlopeBtn, "nu-slope-active")
              }
            }

            // The button, once per map, when the first coloured track is ready.
            function pmSlopeButton() {
              if (pmSlopeBtn || "function" != typeof L.Control) return;
              var on = !1;
              try { on = "1" === window.localStorage.getItem("peakmaps_slope") } catch (x) {}
              var Ctl = L.Control.extend({
                options: { position: "topleft" },
                onAdd: function() {
                  var box = L.DomUtil.create("div", "leaflet-bar leaflet-control");
                  pmSlopeBtn = L.DomUtil.create("a", "nu-slope-btn", box), pmSlopeBtn.href = "#", pmSlopeBtn.setAttribute("role", "button");
                  pmSlopeBtn.innerHTML = '<svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path d="M2 17 L18 17 L18 3 Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M6 17 L6 13.5 M10 17 L10 10 M14 17 L14 6.5" stroke="currentColor" stroke-width="1.4"/><path d="M2.6 16.4 L8 12" stroke="' + PM_SLOPE_COLORS[0] + '" stroke-width="2.4" stroke-linecap="round"/><path d="M8 12 L13 7.6" stroke="' + PM_SLOPE_COLORS[3] + '" stroke-width="2.4" stroke-linecap="round"/><path d="M13 7.6 L17.4 3.8" stroke="' + PM_SLOPE_COLORS[5] + '" stroke-width="2.4" stroke-linecap="round"/></svg>';
                  L.DomEvent.disableClickPropagation(box), L.DomEvent.on(pmSlopeBtn, "click", function(ev) {
                    L.DomEvent.preventDefault(ev), pmSlopeSet(!pmSlopeOnNow);
                    try { window.localStorage.setItem("peakmaps_slope", pmSlopeOnNow ? "1" : "0") } catch (x) {}
                  });
                  return box
                }
              });
              C.addControl(new Ctl), pmSlopeOnNow = on
            }

            function pmSlopeLegendAdd() {
              if (pmSlopeLegend || "function" != typeof L.Control) return;
              var Lg = L.Control.extend({
                options: { position: "bottomleft" },
                onAdd: function() {
                  var d = L.DomUtil.create("div", "nu-slope-legend"), lb = ["0–5", "5–10", "10–15", "15–25", "25–35", "35+ %"];
                  d.setAttribute("style", "background:rgba(255,255,255,.88);padding:3px 6px;border-radius:4px;font:10px/1.4 system-ui,sans-serif;color:#444;box-shadow:0 1px 3px rgba(0,0,0,.25)");
                  d.innerHTML = lb.map(function(t, k) { return '<span style="display:inline-block;margin-right:6px;white-space:nowrap"><i style="display:inline-block;width:10px;height:6px;margin-right:3px;vertical-align:1px;background:' + PM_SLOPE_COLORS[k] + '"></i>' + t + "</span>" }).join("");
                  return d
                }
              });
              pmSlopeLegend = new Lg, pmSlopeLegend.addTo(C)
            }

            // A track just drawn: its coloured line, from the GPX file's own heights.
            // (Kept off the map until the button switches it on.)
            function pmSlopeTrack(c, group, main) {
              var pts = pmAddSlopes(pmSlopePoints(c.tracks && c.tracks.length ? c.tracks : c.routes)),
                layer = L.layerGroup();
              main && (pmMainSlope = layer), pmSlopeDraw(pts, layer);
              (pmSlopeAll = pmSlopeAll || []).push({ layer: layer, group: group });
              pmSlopeButton(), pmSlopeSet(pmSlopeOnNow)
            }

            // Draws one track or route. `e` is the parsed track/route object: each <trkseg>
            // becomes its own part of a single multi-polyline, so a gap in the recording
            // (GPS lost in a tunnel, a paused watch) is not bridged by a straight line.
            function $(e, t) {
              var segs = e.segments && e.segments.length ? e.segments : [e.points];
              L.polyline(segs.map(function(sg) {
                return sg.map(function(p) {
                  return [p.lat, p.lon]
                })
              }), {
                color: r.line_color || "#d93025",
                weight: parseInt(r.line_width, 10) || 3
              }).addTo(t || f)
            }

            // Builds and draws the elevation profile under the map. `t` is the .nu-graph
            // element, `n` the parsed tracks, `routes` the parsed routes (used only when no
            // track carries elevation — route planners often export <rte> with heights).
            function Y(t, n, o, mapSettings, routes) {
              var a = t.find(".nu-elev-canvas");
              if (!a.length) return;

              // One continuous distance axis across ALL tracks and segments of the file. It
              // used to restart at 0 for every <trk>, so a two-day file (one <trk> per day)
              // showed only the last day's length, drew day 2 on top of day 1, and broke the
              // ascent smoothing (which assumes distance only grows). Distance is accumulated
              // over every point, with or without elevation, so the axis stays true to the
              // ground covered even where a recording has no height for a stretch. A gap
              // between two segments or tracks (recording paused, GPS lost) is not counted:
              // it isn't drawn on the map either, and its straight line is not where anyone
              // walked — it used to appear as a long flat stretch in the profile.
              function collect(list) {
                var out = [], dist = 0, prev = null, segNo = 0;
                (list || []).forEach(function(trk) {
                  (trk.segments && trk.segments.length ? trk.segments : [trk.points || []]).forEach(function(sg) {
                   prev = null;
                   segNo++;
                   sg.forEach(function(p) {
                    if (prev) dist += ee(prev.lat, prev.lon, p.lat, p.lon);
                    prev = p;
                    "number" == typeof p.ele && isFinite(p.ele) && out.push({
                      lat: p.lat,
                      lon: p.lon,
                      ele: p.ele,
                      dist: dist,
                      seg: segNo
                    })
                   })
                  })
                });
                if (out.length) {
                  var d0 = out[0].dist;
                  out.forEach(function(p) { p.dist -= d0 });
                }
                out.total = dist;
                return out;
              }
              var rt = collect(n),
                r = rt;
              r.length < 2 && (r = collect(routes));
              var i = r.length ? r[r.length - 1].dist : 0,
                // 📏 shows the whole track's length (every point, within segments) — the same
                // figure PeakMaps stores for the peaks table — not just the stretch that has
                // elevation data. Tracks if the file has any, otherwise its routes.
                totalLen = (n && n.length ? rt.total : r.total) || i;

              // Fewer than two points with elevation, or a recording that never moved (all
              // points at one spot — the x axis would divide by zero): no profile to show.
              // Hide the whole block (t === .nu-graph) so it doesn't sit empty under the map.
              if (r.length < 2 || !(i > 0)) {
                t.hide();
                return;
              }
              t.show(), s(r), nuLoadProScript(function() {
                "function" == typeof window.peakmapsProCalibrateElevation && window.peakmapsProCalibrateElevation(r, mapSettings, function(calibrated) {
                  calibrated && calibrated.length && (r = calibrated, s(r));
                });
              });

              function s(e) {
                // Plain loop: Math.min.apply()/Math.max.apply() with one argument per point
                // throws "Maximum call stack size exceeded" from roughly 130 000 points.
                var n = 1 / 0,
                  o = -1 / 0,
                  a = 0,
                  r = 0;
                for (var _m = 0; _m < e.length; _m++) {
                  e[_m].ele < n && (n = e[_m].ele), e[_m].ele > o && (o = e[_m].ele)
                }
                // Cumulative ascent/descent. The naive sum of every point-to-point rise
                // massively overcounts on noisy GPS elevation, and the denser the track the
                // worse it gets (a watch logging every second can read several times the real
                // ascent). Instead: smooth the elevation over a window measured in METRES —
                // widened on sparse tracks so it always spans enough points — then integrate
                // with a 2 m dead zone so small wiggles don't accumulate. Min/max stay the raw
                // lowest/highest point. (Validated against known-gain profiles; see changelog.)
                (function() {
                  var N = e.length;
                  if (N < 2) { return; }
                  var sp = [];
                  for (var _i = 1; _i < N; _i++) { sp.push(e[_i].dist - e[_i - 1].dist); }
                  sp.sort(function(x, y) { return x - y; });
                  var half = Math.max(25, (sp[Math.floor(sp.length / 2)] || 0) * 2);
                  var sm = new Array(N), lo = 0, hi = -1, sum = 0;
                  for (var _j = 0; _j < N; _j++) {
                    var dd = e[_j].dist;
                    while (hi + 1 < N && e[hi + 1].dist <= dd + half) { hi++; sum += e[hi].ele; }
                    while (e[lo].dist < dd - half) { sum -= e[lo].ele; lo++; }
                    sm[_j] = sum / (hi - lo + 1);
                  }
                  // Gradient at each point (rise/run, signed in walking direction), measured on
                  // the smoothed heights across a window of at least 100 m — the scale hiking
                  // apps use — so GPS/terrain-model noise doesn't paint the profile with false
                  // steep bits every few metres. Used to colour the profile by steepness.
                  var halfS = Math.max(50, half), s0 = 0, s1 = 0;
                  for (var _g = 0; _g < N; _g++) {
                    var dg = e[_g].dist;
                    while (s1 + 1 < N && e[s1 + 1].dist <= dg + halfS) s1++;
                    while (e[s0].dist < dg - halfS) s0++;
                    var run = e[s1].dist - e[s0].dist;
                    e[_g].sl = run > 0 ? (sm[s1] - sm[s0]) / run : 0;
                  }
                  var dead = 2, anchor = sm[0], peak = sm[0], dir = 0;
                  for (var _k = 1; _k < N; _k++) {
                    var el = sm[_k];
                    if (dir === 0) {
                      if (el >= anchor + dead) { dir = 1; peak = el; }
                      else if (el <= anchor - dead) { dir = -1; peak = el; }
                    } else if (dir === 1) {
                      if (el > peak) { peak = el; }
                      else if (el <= peak - dead) { a += peak - anchor; anchor = peak; dir = -1; peak = el; }
                    } else {
                      if (el < peak) { peak = el; }
                      else if (el >= peak + dead) { r += anchor - peak; anchor = peak; dir = 1; peak = el; }
                    }
                  }
                  if (dir === 1) { a += peak - anchor; }
                  else if (dir === -1) { r += anchor - peak; }
                })();
                c(e, n, o, a, r)
              }

              // Draws (or redraws) the chart. The canvas handlers, the resize hooks and the
              // hover marker are set up ONCE per graph and kept in `st`; a later call — the
              // Pro calibration delivering refined heights — only swaps the data and redraws.
              // (Each call used to add another ResizeObserver and another window-resize
              // handler, all still holding the previous data.)
              function c(n, r, l, s, c) {
                // An add-on may supply the value shown as ▲ (PeakMaps Pro: the summit's
                // registered height when the track passes close to the summit). The chart
                // itself always draws the track's own heights.
                var topShown = l, topTitle = "";
                if ("function" == typeof window.peakmapsProElevSummit) {
                  try {
                    var _sm = window.peakmapsProElevSummit(n, pmLoc, mapSettings, l, pmPeaks || []);
                    _sm && "number" == typeof _sm.ele && isFinite(_sm.ele) && (topShown = _sm.ele, topTitle = _sm.title || "")
                  } catch (x) {}
                }
                // Each figure can be switched off under Settings → Below the map (walking time is
                // off unless switched on). With none left, the line is hidden — unless an add-on
                // has put something of its own on it (PeakMaps Pro's GPX download link).
                var on = function(k) { return "no" !== mapSettings[k] },
                  figs = (on("stat_min") ? "<span>▼ <b>" + r.toFixed(0) + " m</b></span>" : "") +
                  (on("stat_max") ? "<span" + (topTitle ? ' title="' + nuEscHtml(topTitle) + '"' : "") + ">▲ <b>" + topShown.toFixed(0) + " m</b></span>" : "") +
                  (on("stat_up") ? "<span>↑ <b>+" + s.toFixed(0) + " m</b></span>" : "") +
                  (on("stat_down") ? "<span>↓ <b>" + (Math.round(c) > 0 ? "-" : "") + c.toFixed(0) + " m</b></span>" : "") +
                  (on("stat_len") ? "<span>📏 <b>" + tk(totalLen) + "</b></span>" : "") +
                  ("yes" === mapSettings.graph_time ? '<span title="' + nuEscHtml(pmWalkTitle(mapSettings)) + '">⏱ <b>' + pmHikeTime(totalLen, s, mapSettings) + "</b></span>" : "");
                t.find(".nu-elev-stats").html(figs);
                t.find(".nu-elev-header").toggleClass("nu-elev-nofigs", !figs);
                var st = t.data("pmElev");
                st || (st = {}, t.data("pmElev", st), pmElevSetup(st));
                st.n = n, st.min = r, st.max = l, st.span = i, st.marks = pmProfilePeaks(n), st.draw();
                // The coloured track on the map, redrawn from the profile's points (the same
                // gradients, heights calibrated by an add-on included).
                "yes" === mapSettings.line_slope && pmMainSlope && n.length > 1 && "number" == typeof n[1].sl && (pmMainSlope.clearLayers(), pmSlopeDraw(n, pmMainSlope));
              }

              // The map's peaks that the track passes (within 150 m of the track), each at the
              // profile point nearest to it — marked in the profile with ▲ and its name. Off
              // with "Peaks in the elevation profile" under Settings → Below the map.
              function pmProfilePeaks(n) {
                if ("no" === mapSettings.graph_peaks || !pmMarks || !pmMarks.length || !n || n.length < 2) return [];
                var la0 = 90, la1 = -90, lo0 = 180, lo1 = -180, out = [], R = 150;
                for (var _b = 0; _b < n.length; _b++) {
                  var pb = n[_b];
                  pb.lat < la0 && (la0 = pb.lat), pb.lat > la1 && (la1 = pb.lat), pb.lon < lo0 && (lo0 = pb.lon), pb.lon > lo1 && (lo1 = pb.lon)
                }
                var dLa = R / 110540, dLo = R / (111320 * Math.cos((la0 + la1) / 2 * Math.PI / 180));
                pmMarks.forEach(function(pk) {
                  var y0 = pk.latlng.lat, x0 = pk.latlng.lng;
                  if (y0 < la0 - dLa || y0 > la1 + dLa || x0 < lo0 - dLo || x0 > lo1 + dLo) return;
                  var kx = 111320 * Math.cos(y0 * Math.PI / 180), best = 1 / 0, bi = -1;
                  for (var _p = 0; _p < n.length; _p++) {
                    var dx = (n[_p].lon - x0) * kx, dy = (n[_p].lat - y0) * 110540, d2 = dx * dx + dy * dy;
                    d2 < best && (best = d2, bi = _p)
                  }
                  bi >= 0 && best <= R * R && !out.some(function(m) { return m.name === pk.name && Math.abs(m.dist - n[bi].dist) < 50 }) && out.push({ name: pk.name, dist: n[bi].dist, ele: n[bi].ele })
                });
                return out.sort(function(a, b) { return a.dist - b.dist })
              }

              function pmElevSetup(st) {
                var cv = a[0],
                  base = document.createElement("canvas"),
                  raf = 0,
                  lastEv = null;

                // "Nice" tick step (1, 2, 2.5 or 5 × 10^n) so axis labels land on round
                // numbers (100, 200, 300 m; 2, 4, 6 km) instead of arbitrary fifths.
                function nice(x) {
                  if (!(x > 0)) return 1;
                  var m = Math.pow(10, Math.floor(Math.log(x) / Math.LN10)),
                    q = x / m;
                  return (q <= 1 ? 1 : q <= 2 ? 2 : q <= 2.5 ? 2.5 : q <= 5 ? 5 : 10) * m;
                }

                st.draw = function() {
                  var n = st.n, span = st.span;
                  if (!n || !n.length || !(span > 0)) return;
                  var ctx = cv.getContext("2d"),
                    dpr = window.devicePixelRatio || 1,
                    hdr = (t.find(".nu-elev-header")[0] || {}).offsetHeight || 34,
                    // Measure the canvas's own CSS box (flex:1 inside .nu-graph). The backing
                    // store is sized × devicePixelRatio and everything is drawn in CSS pixels
                    // through the transform, so the chart is sharp on retina screens instead
                    // of being stretched 2× and blurry. The CSS box doesn't follow the
                    // attribute size (flex:1; width:100%), so this can't feed back into layout.
                    W = Math.max(100, cv.clientWidth || t[0].offsetWidth),
                    H = Math.max(50, cv.clientHeight || t[0].offsetHeight - hdr);
                  cv.width = Math.round(W * dpr), cv.height = Math.round(H * dpr), ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                  var PL = 48,
                    PR = 12,
                    PT = 10,
                    plotW = W - PL - PR,
                    plotH = H - PT - 22,
                    pad = Math.max(.12 * (st.max - st.min), 15),
                    // Axis floor: never below 0 for a track that stays above sea level, but
                    // follow the data down when it really goes below 0 (fjord shore, Dutch
                    // polder, GPS noise at sea level) — it used to be clamped to 0, so those
                    // points were drawn underneath the plot area, over the distance labels.
                    lo = st.min >= 0 ? Math.max(0, st.min - pad) : st.min - pad,
                    hi = st.max + pad,
                    yStep = nice((hi - lo) / 4),
                    xOf = function(d) {
                      return PL + d / span * plotW
                    },
                    yOf = function(e) {
                      return PT + (1 - (e - lo) / (hi - lo)) * plotH
                    };
                  ctx.clearRect(0, 0, W, H), ctx.fillStyle = "#fff", ctx.fillRect(0, 0, W, H), ctx.lineWidth = 1, ctx.font = "10px system-ui,sans-serif";
                  // Grid lines on round heights inside the (tight) axis range.
                  for (var yv = Math.ceil(lo / yStep - 1e-9) * yStep; yv <= hi + 1e-9; yv += yStep) {
                    var yy = Math.round(yOf(yv)) + .5;
                    ctx.strokeStyle = "#ececec", ctx.beginPath(), ctx.moveTo(PL, yy), ctx.lineTo(W - PR, yy), ctx.stroke(), ctx.fillStyle = "#999", ctx.textAlign = "right", ctx.fillText(nuNum(yv, 0), PL - 4, yy + 3.5)
                  }
                  // At least one interval even on a very narrow canvas (0 used to give NaN).
                  var maxTicks = Math.max(1, Math.min(6, Math.floor(plotW / 70))),
                    xStep = nice(span / maxTicks);
                  ctx.fillStyle = "#999", ctx.textAlign = "center";
                  for (var xv = 0; xv <= span + 1e-6; xv += xStep) {
                    ctx.fillText(te(xv), xOf(xv), H - 5)
                  }
                  // Decimate for DRAWING ONLY (hover still reads the full `n`): keep at most
                  // two points — the min and max elevation — per pixel column, so a dense
                  // track doesn't rasterize tens of thousands of lineTo into ~1000px, while a
                  // sharp spike still reaches full height. Distance only grows along `n`, so
                  // columns arrive in order. Endpoints preserved.
                  var nDraw = n;
                  if (n.length > plotW * 2) {
                    nDraw = [];
                    var cx = null, mn = null, mx = null;
                    var flush = function() {
                      if (mn) mn.dist <= mx.dist ? (nDraw.push(mn), mx !== mn && nDraw.push(mx)) : (nDraw.push(mx), nDraw.push(mn))
                    };
                    for (var _d = 0; _d < n.length; _d++) {
                      var px = Math.round(xOf(n[_d].dist));
                      px !== cx ? (flush(), cx = px, mn = mx = n[_d]) : (n[_d].ele < mn.ele && (mn = n[_d]), n[_d].ele > mx.ele && (mx = n[_d]))
                    }
                    flush(), nDraw[0] !== n[0] && nDraw.unshift(n[0]), nDraw[nDraw.length - 1] !== n[n.length - 1] && nDraw.push(n[n.length - 1])
                  }
                  var path = function() {
                    ctx.beginPath(), ctx.moveTo(xOf(nDraw[0].dist), yOf(nDraw[0].ele));
                    for (var _p = 1; _p < nDraw.length; _p++) ctx.lineTo(xOf(nDraw[_p].dist), yOf(nDraw[_p].ele))
                  };
                  var useSlope = "yes" === mapSettings.graph_slope && nDraw.length > 1 && "number" == typeof nDraw[1].sl;
                  if (useSlope) {
                    // Coloured by steepness: each run of segments in the same gradient class
                    // gets its own light fill down to the baseline and its own line colour.
                    var bottom = PT + plotH, runs = [], from = 1, cls = pmSlopeClass(nDraw[1].sl);
                    for (var q = 2; q < nDraw.length; q++) {
                      var cq = pmSlopeClass(nDraw[q].sl);
                      cq !== cls && (runs.push([from - 1, q - 1, cls]), from = q, cls = cq)
                    }
                    runs.push([from - 1, nDraw.length - 1, cls]);
                    // Fold slivers narrower than 3 px into the run before them, so short
                    // wobbles don't turn the profile into a barcode.
                    for (var rr = 1; rr < runs.length; rr++) {
                      if (xOf(nDraw[runs[rr][1]].dist) - xOf(nDraw[runs[rr][0]].dist) < 3) {
                        runs[rr - 1][1] = runs[rr][1], runs.splice(rr, 1), rr--
                      }
                    }
                    for (rr = 1; rr < runs.length; rr++) {
                      runs[rr][2] === runs[rr - 1][2] && (runs[rr - 1][1] = runs[rr][1], runs.splice(rr, 1), rr--)
                    }
                    var seg = function(r0) {
                      ctx.moveTo(xOf(nDraw[r0[0]].dist), yOf(nDraw[r0[0]].ele));
                      for (var _q = r0[0] + 1; _q <= r0[1]; _q++) ctx.lineTo(xOf(nDraw[_q].dist), yOf(nDraw[_q].ele))
                    };
                    runs.forEach(function(r0) {
                      ctx.beginPath(), ctx.moveTo(xOf(nDraw[r0[0]].dist), bottom), ctx.lineTo(xOf(nDraw[r0[0]].dist), yOf(nDraw[r0[0]].ele));
                      for (var _q = r0[0] + 1; _q <= r0[1]; _q++) ctx.lineTo(xOf(nDraw[_q].dist), yOf(nDraw[_q].ele));
                      ctx.lineTo(xOf(nDraw[r0[1]].dist), bottom), ctx.closePath(), ctx.fillStyle = ne(PM_SLOPE_COLORS[r0[2]], .22), ctx.fill()
                    });
                    ctx.lineWidth = 2.5, ctx.lineJoin = "round", ctx.lineCap = "round";
                    runs.forEach(function(r0) {
                      ctx.beginPath(), seg(r0), ctx.strokeStyle = PM_SLOPE_COLORS[r0[2]], ctx.stroke()
                    });
                    // Legend, top right, when there is room for it.
                    if (plotW >= 380) {
                      ctx.font = "9px system-ui,sans-serif", ctx.textAlign = "left";
                      var labels = ["0–5", "5–10", "10–15", "15–25", "25–35", "35+ %"],
                        widths = labels.map(function(lb) { return ctx.measureText(lb).width }),
                        total = widths.reduce(function(x, y) { return x + y + 18 }, 0),
                        lx = W - PR - total - 4,
                        ly = PT + 2;
                      ctx.fillStyle = "rgba(255,255,255,.85)", ctx.fillRect(lx - 4, ly - 1, total + 8, 13);
                      labels.forEach(function(lb, li) {
                        ctx.fillStyle = PM_SLOPE_COLORS[li], ctx.fillRect(lx, ly + 3, 10, 6), ctx.fillStyle = "#666", ctx.fillText(lb, lx + 13, ly + 9.5), lx += widths[li] + 18
                      })
                    }
                  } else {
                    var grad = ctx.createLinearGradient(0, PT, 0, PT + plotH);
                    grad.addColorStop(0, ne(o, .5)), grad.addColorStop(1, ne(o, .04)), path(), ctx.lineTo(xOf(nDraw[nDraw.length - 1].dist), PT + plotH), ctx.lineTo(xOf(nDraw[0].dist), PT + plotH), ctx.closePath(), ctx.fillStyle = grad, ctx.fill(), path(), ctx.strokeStyle = o, ctx.lineWidth = 2, ctx.lineJoin = "round", ctx.stroke()
                  }
                  // The peaks the track passes: a ▲ on the line and the name above it. Names
                  // that would overlap go up a row (at most three rows); one that still has no
                  // room is left out — its ▲ stays, and hovering there names it.
                  if (st.marks && st.marks.length) {
                    var rows = [[], [], []];
                    ctx.save(), ctx.font = "600 10px system-ui,sans-serif", ctx.textAlign = "center", ctx.lineJoin = "round";
                    st.marks.forEach(function(m) {
                      var mx = xOf(m.dist), my = yOf(m.ele);
                      m.x = mx;
                      ctx.strokeStyle = "rgba(0,0,0,.18)", ctx.lineWidth = 1, ctx.setLineDash([2, 3]), ctx.beginPath(), ctx.moveTo(Math.round(mx) + .5, my), ctx.lineTo(Math.round(mx) + .5, PT + plotH), ctx.stroke(), ctx.setLineDash([]);
                      ctx.beginPath(), ctx.moveTo(mx - 5, my - 3), ctx.lineTo(mx + 5, my - 3), ctx.lineTo(mx, my - 12), ctx.closePath(), ctx.fillStyle = "#333", ctx.strokeStyle = "#fff", ctx.lineWidth = 1.5, ctx.stroke(), ctx.fill();
                      var w = ctx.measureText(m.name).width, cx0 = Math.min(Math.max(mx, PL + w / 2), W - PR - w / 2), a0 = cx0 - w / 2 - 3, a1 = cx0 + w / 2 + 3;
                      m.labelled = !1;
                      for (var _r = 0; _r < rows.length; _r++) {
                        if (rows[_r].some(function(iv) { return a0 < iv[1] && a1 > iv[0] })) continue;
                        var ly = Math.max(PT + 1, my - 15 - 12 * _r);
                        rows[_r].push([a0, a1]), ctx.strokeStyle = "rgba(255,255,255,.9)", ctx.lineWidth = 3, ctx.strokeText(m.name, cx0, ly), ctx.fillStyle = "#333", ctx.fillText(m.name, cx0, ly), m.labelled = !0;
                        break
                      }
                    });
                    ctx.restore()
                  }
                  // Keep a copy of the finished chart: hover only paints this back and adds
                  // the crosshair, instead of re-running the whole draw on every mouse move.
                  base.width = cv.width, base.height = cv.height, base.getContext("2d").drawImage(cv, 0, 0);
                  st.geo = {
                    xOf: xOf,
                    yOf: yOf,
                    W: W,
                    PL: PL,
                    PR: PR,
                    PT: PT,
                    plotW: plotW,
                    plotH: plotH,
                    dpr: dpr,
                    slope: useSlope
                  };
                };

                function restore() {
                  if (!st.geo || !base.width) return null;
                  var ctx = cv.getContext("2d");
                  return ctx.setTransform(1, 0, 0, 1, 0, 0), ctx.drawImage(base, 0, 0), ctx.setTransform(st.geo.dpr, 0, 0, st.geo.dpr, 0, 0), ctx
                }

                function clear() {
                  raf && (cancelAnimationFrame(raf), raf = 0), st.marker && C.hasLayer(st.marker) && C.removeLayer(st.marker), restore()
                }

                // The profile point under the pointer, or null when it is outside the plot.
                function pick(ev) {
                  var g = st.geo,
                    n = st.n;
                  if (!ev || !g || !n || !n.length) return null;
                  var rect = cv.getBoundingClientRect(),
                    x = (ev.clientX - rect.left) * (g.W / rect.width);
                  if (x < g.PL || x > g.W - g.PR) return null;
                  // Nearest point by distance — binary search, `n` is sorted by distance.
                  var want = (x - g.PL) / g.plotW * st.span,
                    l0 = 0,
                    h0 = n.length - 1;
                  while (h0 - l0 > 1) {
                    var mid = l0 + h0 >> 1;
                    n[mid].dist < want ? l0 = mid : h0 = mid
                  }
                  return Math.abs(n[l0].dist - want) <= Math.abs(n[h0].dist - want) ? n[l0] : n[h0]
                }

                function hover() {
                  raf = 0;
                  var c = pick(lastEv);
                  c ? paint(c) : clear()
                }

                // Crosshair, dot and info box in the profile, plus the dot on the map, for one
                // profile point — used both when the pointer is over the profile and when it
                // is over the track on the map.
                function paint(c) {
                  var g = st.geo,
                    h = restore();
                  if (!h || !g) return;
                  var gx = g.xOf(c.dist),
                    gy = g.yOf(c.ele);
                  h.save(), h.strokeStyle = "rgba(0,0,0,.15)", h.lineWidth = 1, h.setLineDash([4, 4]), h.beginPath(), h.moveTo(gx, g.PT), h.lineTo(gx, g.PT + g.plotH), h.stroke(), h.restore(), h.beginPath(), h.arc(gx, gy, 5, 0, 2 * Math.PI), h.fillStyle = o, h.fill(), h.strokeStyle = "#fff", h.lineWidth = 2, h.stroke();
                  // Hovering at a peak's ▲: its name on top of the box.
                  var pkName = "";
                  (st.marks || []).forEach(function(m) { !pkName && "number" == typeof m.x && Math.abs(m.x - gx) <= 6 && (pkName = m.name) });
                  var off = pkName ? 15 : 0,
                    bw = 130,
                    bh = (g.slope ? 58 : 44) + off,
                    bx = gx + 10,
                    by = gy - bh / 2;
                  if (pkName) {
                    h.save(), h.font = "600 11px system-ui,sans-serif";
                    bw = Math.max(bw, Math.ceil(h.measureText("▲ " + pkName).width) + 16), h.restore()
                  }
                  bx + bw > g.W - g.PR && (bx = gx - bw - 10), by < g.PT && (by = g.PT), by + bh > g.PT + g.plotH && (by = g.PT + g.plotH - bh), h.save(), h.fillStyle = "rgba(255,255,255,.96)", oe(h, bx, by, bw, bh, 5), h.fill(), h.strokeStyle = "#ddd", h.lineWidth = 1, h.stroke(), h.textAlign = "left", pkName && (h.fillStyle = "#222", h.font = "600 11px system-ui,sans-serif", h.fillText("▲ " + pkName, bx + 8, by + 16)), h.fillStyle = "#222", h.font = "11px system-ui,sans-serif", h.fillText(c.ele.toFixed(0) + __(" m a.s.l.", "peakmaps"), bx + 8, by + 16 + off), h.fillStyle = "#888", h.font = "10px system-ui,sans-serif", h.fillText(te(c.dist), bx + 8, by + 32 + off), g.slope && (h.fillStyle = PM_SLOPE_COLORS[pmSlopeClass(c.sl)], h.fillText((c.sl >= 0 ? "↗ +" : "↘ −") + Math.round(Math.abs(c.sl) * 100) + " %", bx + 8, by + 47 + off)), h.restore();
                  // One marker, moved — not a new Leaflet marker created per mouse move.
                  st.marker || (st.marker = L.marker([c.lat, c.lon], {
                    icon: L.divIcon({
                      html: '<div style="width:12px;height:12px;border-radius:50%;background:' + o + ';border:2px solid #fff;box-shadow:0 0 6px rgba(0,0,0,.8);margin:-6px 0 0 -6px"></div>',
                      iconSize: [0, 0],
                      iconAnchor: [0, 0],
                      className: ""
                    }),
                    interactive: !1
                  })), st.marker.setLatLng([c.lat, c.lon]), C.hasLayer(st.marker) || st.marker.addTo(C)
                }

                // Pointer events cover mouse, pen and touch: on a phone, dragging a finger
                // sideways along the profile now scrubs it (vertical swipes still scroll the
                // page). At most one redraw per animation frame.
                function move(ev) {
                  lastEv = ev, raf || (raf = requestAnimationFrame(hover))
                }

                // From the map: the profile point nearest to a position on the track (planar
                // distance in metres around it — exact enough at this scale).
                var mapRaf = 0,
                  mapLL = null;
                st.showAt = function(ll) {
                  mapLL = ll, mapRaf || (mapRaf = requestAnimationFrame(function() {
                    mapRaf = 0;
                    var n = st.n;
                    if (!mapLL || !n || !n.length) return;
                    var k = Math.cos(mapLL.lat * Math.PI / 180),
                      best = null,
                      bd = 1 / 0;
                    for (var _s = 0; _s < n.length; _s++) {
                      var dy = n[_s].lat - mapLL.lat,
                        dx = (n[_s].lon - mapLL.lng) * k,
                        dd = dx * dx + dy * dy;
                      dd < bd && (bd = dd, best = n[_s])
                    }
                    best && paint(best)
                  }))
                };
                st.hideAt = function() {
                  mapLL = null, mapRaf && (cancelAnimationFrame(mapRaf), mapRaf = 0), clear()
                };
                // A click (or tap) in the profile zooms the map to that spot on the track.
                cv.addEventListener("click", function(ev) {
                  var c = pick(ev);
                  c && C.setView([c.lat, c.lon], Math.max(C.getZoom(), 15), {
                    animate: !0
                  })
                });
                cv.style.touchAction = "pan-y";
                var usePointer = "PointerEvent" in window;
                cv.addEventListener(usePointer ? "pointermove" : "mousemove", move), usePointer && cv.addEventListener("pointerdown", move), cv.addEventListener(usePointer ? "pointerleave" : "mouseleave", clear), usePointer && cv.addEventListener("pointercancel", clear);

                // Redraw when the canvas's box changes size — including the moment a graph
                // first drawn while hidden or not yet laid out (0 px wide) gets real
                // dimensions, which a window resize alone never reports. The window resize
                // hook (unique per graph) also catches a devicePixelRatio change, e.g. the
                // window moving to a screen with different scaling.
                var lastW = cv.clientWidth,
                  lastH = cv.clientHeight;
                "function" == typeof window.ResizeObserver && new ResizeObserver(function() {
                  var w = cv.clientWidth,
                    hh = cv.clientHeight;
                  w > 0 && hh > 0 && (w !== lastW || hh !== lastH) && (lastW = w, lastH = hh, st.draw())
                }).observe(cv);
                e(window).on("resize.pmElev-" + (t.attr("id") || ""), function() {
                  st.draw()
                })
              }
            }

            function ee(e, t, n, o) {
              var a = 6371e3,
                r = (n - e) * Math.PI / 180,
                i = (o - t) * Math.PI / 180,
                l = Math.sin(r / 2) * Math.sin(r / 2) + Math.cos(e * Math.PI / 180) * Math.cos(n * Math.PI / 180) * Math.sin(i / 2) * Math.sin(i / 2);
              return 2 * a * Math.atan2(Math.sqrt(l), Math.sqrt(1 - l))
            }

            // Number with the site language's decimal separator (nb/nn: comma, en: point).
            // The total length in the header already used a comma while the axis and the
            // hover box used a point — on an English site the header now uses a point too.
            function nuNum(e, d) {
              var s = e.toFixed(d);
              return d > 0 && (s = s.replace(/\.?0+$/, "")), "," === nuDecSep() ? s.replace(".", ",") : s
            }

            function nuDecSep() {
              if (void 0 === nuDecSep.v) {
                nuDecSep.v = ".";
                try {
                  var l = window.wp && wp.i18n && wp.i18n.getLocaleData && (wp.i18n.getLocaleData("peakmaps") || {})[""],
                    lang = (l && l.lang || document.documentElement.lang || "").replace("_", "-");
                  lang && (nuDecSep.v = (1.5).toLocaleString(lang).indexOf(",") > -1 ? "," : ".")
                } catch (x) {}
              }
              return nuDecSep.v
            }

            // Steepness classes for colouring the profile: 0–5, 5–10, 10–15, 15–25, 25–35 and
            // 35 %+ (uphill and downhill alike), from green to dark red.
            var PM_SLOPE_COLORS = ["#3a9a4d", "#9cbd3a", "#e8b923", "#f08c2e", "#de4a2f", "#8e1d3c"];

            function pmSlopeClass(sl) {
              var a = Math.abs(sl || 0);
              return a < .05 ? 0 : a < .1 ? 1 : a < .15 ? 2 : a < .25 ? 3 : a < .35 ? 4 : 5
            }

            // Estimated walking time (Naismith's rule): 5 km/h on the flat plus 1 hour per
            // 600 m of ascent, rounded to 5 minutes — "3 h 25 min" / "45 min". An add-on can
            // set its own rule through the map settings (walk_kmh, walk_climb_m — PeakMaps Pro).
            function pmWalkRule(ms) {
              var k = parseFloat(ms && ms.walk_kmh), c = parseFloat(ms && ms.walk_climb_m);
              return [k >= 1 ? k : 5, c >= 100 ? c : 600]
            }

            function pmWalkTitle(ms) {
              var w = pmWalkRule(ms);
              if (5 === w[0] && 600 === w[1]) return __("Estimated walking time without breaks: 5 km/h plus 1 hour per 600 m of ascent (Naismith’s rule).", "peakmaps");
              var f = function(v) { return nuNum(v, 1) };
              return __("Estimated walking time without breaks: %1$s km/h plus 1 hour per %2$s m of ascent (Naismith’s rule).", "peakmaps").replace("%1$s", f(w[0])).replace("%2$s", f(w[1]))
            }

            function pmHikeTime(m, asc, ms) {
              var w = pmWalkRule(ms),
                min = Math.max(5, Math.round((m / (w[0] * 1e3) * 60 + (asc || 0) / w[1] * 60) / 5) * 5),
                h = Math.floor(min / 60),
                r = min % 60;
              return h ? h + " " + __("h", "peakmaps") + (r ? " " + r + " min" : "") : r + " min"
            }

            // Distance on the axis and in the hover box: metres below 1 km, else km with up
            // to two decimals (trailing zeros dropped, so ticks read "2 km", not "2.00 km").
            function te(e) {
              return e >= 1e3 ? nuNum(e / 1e3, 2) + " km" : Math.round(e) + " m"
            }

            // Total length in the header: one decimal in km (metres under 1 km) — the same
            // rounding as the Length column in the peaks table, so both show e.g. "10,4 km".
            function tk(e) {
              var v = (Math.round(e / 100) / 10).toFixed(1);
              return e < 1e3 ? Math.round(e) + " m" : ("," === nuDecSep() ? v.replace(".", ",") : v) + " km"
            }

            // Colour + alpha for the fill gradient. Accepts #rgb / #rrggbb; anything else
            // (a named colour, rgb()) used to give "rgba(NaN,…)", which the canvas ignores,
            // leaving the area under the curve unfilled.
            function ne(e, t) {
              var h = String(e || "").replace("#", "");
              return 3 === h.length && (h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]), /^[0-9a-f]{6}$/i.test(h) || (h = "d93025"), "rgba(" + parseInt(h.slice(0, 2), 16) + "," + parseInt(h.slice(2, 4), 16) + "," + parseInt(h.slice(4, 6), 16) + "," + t + ")"
            }

            function oe(e, t, n, o, a, r) {
              e.beginPath(), e.moveTo(t + r, n), e.lineTo(t + o - r, n), e.quadraticCurveTo(t + o, n, t + o, n + r), e.lineTo(t + o, n + a - r), e.quadraticCurveTo(t + o, n + a, t + o - r, n + a), e.lineTo(t + r, n + a), e.quadraticCurveTo(t, n + a, t, n + a - r), e.lineTo(t, n + r), e.quadraticCurveTo(t, n, t + r, n), e.closePath()
            }
          }(n)
        } catch (e) {
          console.error("[PeakMaps] Map error:", e.message, e)
        }
      }))
    }
  }
  t(), jQuery(window).on("scroll.peakmaps", function() {
    0 === nu_loaded && t()
  })
});