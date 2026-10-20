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
                e._nuGpxUrl && !h[e._nuGpxUrl] && (h[e._nuGpxUrl] = !0, V(e._nuGpxUrl, e._nuIsLoc || !1))
              })
            }), y = function() {
              if (!x) {
                var e = C.getBounds();
                m.getLayers().forEach(function(t) {
                  if (t._nuGpxUrl) {
                    var n = m.getVisibleParent(t),
                      o = g[t._nuGpxUrl];
                    if (n === t) h[t._nuGpxUrl] ? o && !C.hasLayer(o) && C.addLayer(o) : (h[t._nuGpxUrl] = !0, V(t._nuGpxUrl, t._nuIsLoc || !1));
                    else if (n && n !== t) o && C.hasLayer(o) && C.removeLayer(o);
                    else if (o && C.hasLayer(o)) {
                      var a = v[t._nuGpxUrl];
                      a && a.isValid() && e.intersects(a) || C.removeLayer(o)
                    }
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
              } else w && (w.innerHTML = '<svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><circle cx="2.5" cy="2.5" r="2"/><circle cx="13.5" cy="2.5" r="2"/><circle cx="8" cy="8" r="2"/><circle cx="2.5" cy="13.5" r="2"/><circle cx="13.5" cy="13.5" r="2"/></svg>'), w && (w.title = __("Show all peaks and GPX tracks", "peakmaps")), w && e(w).removeClass("nu-showall-active"), b && (b.clearLayers(), C.removeLayer(b), b = null), Object.keys(g).forEach(function(e) {
                C.hasLayer(g[e]) && C.removeLayer(g[e])
              }), C.addLayer(m), m.once("animationend", function() {
                y()
              }), setTimeout(y, 600)
            }

            function U() {
              I(!x)
            }

            function R(e) {
              e._nuGpxUrl && (h[e._nuGpxUrl] ? g[e._nuGpxUrl] && !C.hasLayer(g[e._nuGpxUrl]) && C.addLayer(g[e._nuGpxUrl]) : (h[e._nuGpxUrl] = !0, V(e._nuGpxUrl, !1)))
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
                a && a.length && (_ = 1 === a.filter(function(e) {
                  return e.gpx_url
                }).length, Q(a, n))
              }
            }

            function Q(e, t) {
              var n = null;
              if (i)
                for (var o = 0; o < e.length; o++)
                  if (e[o].slug && e[o].slug === i || e[o].name && e[o].name.toLowerCase() === i.toLowerCase()) {
                    n = e[o];
                    break
                  } if (n && n.position) {
                var c = H(n.position);
                if (c) {
                  C.setView(c, nz)
                }
              }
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
                      if (xNoMk && !h[xNoMk]) { h[xNoMk] = !0; V(xNoMk, null !== n && n === d); }
                      continue;
                    }
                    var g = '<div class="l-popup">' + (d.link_url ? '<label><a href="' + nuEscHtml(d.link_url) + '">' + nuEscHtml(d.name) + "</a></label>" : "<label>" + nuEscHtml(d.name) + "</label>") + "<br><span>" + nuEscHtml(d.hoyde_tekst || "") + "</span></div>",
                      v = B(m).bindPopup(g),
                      x = d.gpx_url || "",
                      _ = null !== n && n === d;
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
              n && n.gpx_url && !h[n.gpx_url] && (h[n.gpx_url] = !0, V(n.gpx_url, !0)), l && (setTimeout(y, 300), s && I(!0))
            }

            function q(n, o, a) {
              var r = n;
              try {
                if (new URL(n, window.location.href).origin !== window.location.origin) {
                  var i = e(t).attr("data-proxy");
                  i && (r = i + (i.indexOf("?") > -1 ? "&" : "?") + "url=" + encodeURIComponent(n))
                }
              } catch (e) {}
              e.get(r).done(o).fail(a)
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
                "yes" === r.hires_gpx && _ && (a = t.replace(/(\.gpx)(\?|#|$)/i, "F$1$2")), nuLoadGpxScripts(function() {
                  var i = L.layerGroup().addTo(C);

                  function l(a, l) {
                    var s = a && a.documentElement ? a.documentElement.outerHTML : a;
                    if (s) {
                      var c = new gpxParser;
                      c.parse(s), c.waypoints.forEach(function(e) {
                        // Waypoints from inside the GPX file go through B() like every other
                        // marker, so they use the map's configured marker style. They used to
                        // be created with a bare L.marker(), which gave them Leaflet's own
                        // default blue pin — so a map whose GPX track contained waypoints
                        // showed those in blue next to the peaks' green/configured pins.
                        i.addLayer(B([e.lat, e.lon]).bindPopup(nuEscHtml(e.name || "")))
                      });
                      var p = [];
                      c.tracks.forEach(function(e) {
                        $(e.points, i), e.points.forEach(function(e) {
                          p.push([e.lat, e.lon])
                        })
                      }), c.routes.forEach(function(e) {
                        $(e.points, i), e.points.forEach(function(e) {
                          p.push([e.lat, e.lon])
                        })
                      }), p.length && (v[t] = L.latLngBounds(p)), n && c.tracks.length && e("#" + o).length && Y(e("#" + o), c.tracks, r.graph_color || r.line_color || "#e74c3c", r), J(l, t)
                    }
                  }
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

            function $(e, t) {
              L.polyline(e.map(function(e) {
                return [e.lat, e.lon]
              }), {
                color: r.line_color || "#d93025",
                weight: parseInt(r.line_width, 10) || 3
              }).addTo(t || f)
            }

            function Y(t, n, o, mapSettings) {
              var a = t.find(".nu-elev-canvas");
              if (a.length) {
                var r = [];
                if (n.forEach(function(e) {
                    if (e.points) {
                      var t = 0;
                      e.points.forEach(function(n, o) {
                        if (o > 0) {
                          var a = e.points[o - 1];
                          t += ee(a.lat, a.lon, n.lat, n.lon)
                        }
                        "number" != typeof n.ele || isNaN(n.ele) || r.push({
                          lat: n.lat,
                          lon: n.lon,
                          ele: n.ele,
                          dist: t
                        })
                      })
                    }
                  }), !(r.length < 2)) {
                  // The track has usable elevation data — make sure the graph block is shown
                  // (t is the .nu-graph element itself; it may have been hidden by a previous
                  // track that had none) and draw it.
                  t.show();
                  var i = r[r.length - 1].dist,
                    l = r[0];
                  r.forEach(function(e) {
                    e.ele > l.ele && (l = e)
                  }), s(r), nuLoadProScript(function() {
                    "function" == typeof window.peakmapsProCalibrateElevation && window.peakmapsProCalibrateElevation(r, mapSettings, function(calibrated) {
                      calibrated && calibrated.length && (r = calibrated, s(r));
                    });
                  });
                } else {
                  // No elevation data in this track (fewer than two points carry an ele value).
                  // Hide the whole graph block (t === .nu-graph) so it doesn't sit empty under
                  // the map.
                  t.hide();
                }
              }

              function s(e) {
                var t = e.map(function(e) {
                    return e.ele
                  }),
                  n = Math.min.apply(null, t),
                  o = Math.max.apply(null, t),
                  a = 0,
                  r = 0;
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

              function c(n, r, l, s, c) {
                t.find(".nu-elev-stats").html("<span>▼ <b>" + r.toFixed(0) + " m</b></span><span>▲ <b>" + l.toFixed(0) + " m</b></span><span>↑ <b>+" + s.toFixed(0) + " m</b></span><span>↓ <b>-" + c.toFixed(0) + " m</b></span><span>📏 <b>" + tk(i) + "</b></span>");
                var p = null,
                  u = null;

                function d() {
                  var e = a[0],
                    s = e.getContext("2d"),
                    c = (t.find(".nu-elev-header")[0] || {}).offsetHeight || 34;
                  e.width = Math.max(100, t[0].offsetWidth), e.height = Math.max(50, t[0].offsetHeight - c);
                  var p = e.width,
                    d = e.height,
                    f = 48,
                    m = 12,
                    h = 10,
                    g = p - f - m,
                    v = d - h - 22,
                    y = Math.max(.12 * (l - r), 15),
                    x = Math.max(0, r - y),
                    _ = l + y,
                    b = function(e) {
                      return f + e / i * g
                    },
                    k = function(e) {
                      return h + (1 - (e - x) / (_ - x)) * v
                    };
                  s.clearRect(0, 0, p, d), s.fillStyle = "#fff", s.fillRect(0, 0, p, d), s.strokeStyle = "#ececec", s.lineWidth = 1;
                  for (var w = 4, L = 0; L <= w; L++) {
                    var T = h + L / w * v,
                      M = _ - L * (_ - x) / w;
                    s.beginPath(), s.moveTo(f, T), s.lineTo(p - m, T), s.stroke(), s.fillStyle = "#999", s.font = "10px system-ui,sans-serif", s.textAlign = "right", s.fillText(M.toFixed(0), f - 4, T + 4)
                  }
                  for (var C = Math.min(6, Math.floor(g / 70)), E = 0; E <= C; E++) {
                    var G = f + E / C * g;
                    s.fillStyle = "#999", s.textAlign = "center", s.fillText(te(E / C * i), G, d - 5)
                  }
                  // Decimate for DRAWING ONLY (hover still reads the full `n` below): keep at
                  // most two points — the min and max elevation — per pixel column. A dense
                  // track otherwise rasterizes tens of thousands of lineTo into ~1000px, which
                  // the browser only composites on the next repaint — a one-time stall that
                  // made the first pan after load janky. Min/max per column keeps the envelope
                  // faithful, so a sharp spike still reaches full height. Endpoints preserved.
                  var nDraw = n;
                  if (n.length > g * 2) {
                    var _cols = {}, _ord = [];
                    for (var _d = 0; _d < n.length; _d++) {
                      var _cx = Math.round(b(n[_d].dist)), _cell = _cols[_cx];
                      if (!_cell) { _cols[_cx] = { mn: n[_d], mx: n[_d] }; _ord.push(_cx); }
                      else {
                        if (n[_d].ele < _cols[_cx].mn.ele) { _cols[_cx].mn = n[_d]; }
                        if (n[_d].ele > _cols[_cx].mx.ele) { _cols[_cx].mx = n[_d]; }
                      }
                    }
                    _ord.sort(function(x, y) { return x - y; });
                    nDraw = [];
                    for (var _o = 0; _o < _ord.length; _o++) {
                      var _cc = _cols[_ord[_o]];
                      if (_cc.mn.dist <= _cc.mx.dist) { nDraw.push(_cc.mn); if (_cc.mx !== _cc.mn) nDraw.push(_cc.mx); }
                      else { nDraw.push(_cc.mx); if (_cc.mx !== _cc.mn) nDraw.push(_cc.mn); }
                    }
                    if (nDraw[0] !== n[0]) { nDraw.unshift(n[0]); }
                    if (nDraw[nDraw.length - 1] !== n[n.length - 1]) { nDraw.push(n[n.length - 1]); }
                  }
                  var P = s.createLinearGradient(0, h, 0, h + v);
                  return P.addColorStop(0, ne(o, .5)), P.addColorStop(1, ne(o, .04)), s.beginPath(), s.moveTo(b(nDraw[0].dist), k(nDraw[0].ele)), nDraw.forEach(function(e) {
                    s.lineTo(b(e.dist), k(e.ele))
                  }), s.lineTo(b(nDraw[nDraw.length - 1].dist), h + v), s.lineTo(b(nDraw[0].dist), h + v), s.closePath(), s.fillStyle = P, s.fill(), s.beginPath(), s.moveTo(b(nDraw[0].dist), k(nDraw[0].ele)), nDraw.forEach(function(e) {
                    s.lineTo(b(e.dist), k(e.ele))
                  }), s.strokeStyle = o, s.lineWidth = 2, s.lineJoin = "round", s.stroke(), u = {
                    xOf: b,
                    yOf: k,
                    W: p,
                    H: d,
                    PL: f,
                    PR: m,
                    PT: h,
                    plotW: g,
                    plotH: v
                  }
                }

                function f() {
                  p && (C.removeLayer(p), p = null)
                }
                d(), a[0].onmousemove = function(e) {
                  if (u) {
                    var t = u,
                      r = a[0].getBoundingClientRect(),
                      l = (e.clientX - r.left) * (t.W / r.width);
                    if (l < t.PL || l > t.W - t.PR) f();
                    else {
                      var s = (l - t.PL) / t.plotW * i,
                        c = null,
                        m = 1 / 0;
                      if (n.forEach(function(e) {
                          var t = Math.abs(e.dist - s);
                          t < m && (m = t, c = e)
                        }), c) {
                        d();
                        var h = a[0].getContext("2d"),
                          g = t.xOf(c.dist),
                          v = t.yOf(c.ele);
                        h.save(), h.strokeStyle = "rgba(0,0,0,.15)", h.lineWidth = 1, h.setLineDash([4, 4]), h.beginPath(), h.moveTo(g, t.PT), h.lineTo(g, t.PT + t.plotH), h.stroke(), h.restore(), h.beginPath(), h.arc(g, v, 5, 0, 2 * Math.PI), h.fillStyle = o, h.fill(), h.strokeStyle = "#fff", h.lineWidth = 2, h.stroke();
                        var y = 130,
                          x = 44,
                          _ = g + 10,
                          b = v - x / 2;
                        _ + y > t.W - t.PR && (_ = g - y - 10), b < t.PT && (b = t.PT), h.save(), h.fillStyle = "rgba(255,255,255,.96)", oe(h, _, b, y, x, 5), h.fill(), h.strokeStyle = "#ddd", h.lineWidth = 1, h.stroke(), h.fillStyle = "#222", h.font = "11px system-ui,sans-serif", h.textAlign = "left", h.fillText(c.ele.toFixed(0) + __(" m a.s.l.", "peakmaps"), _ + 8, b + 16), h.fillStyle = "#888", h.font = "10px system-ui,sans-serif", h.fillText(te(c.dist), _ + 8, b + 32), h.restore(), p && C.removeLayer(p), p = L.marker([c.lat, c.lon], {
                          icon: L.divIcon({
                            html: '<div style="width:12px;height:12px;border-radius:50%;background:' + o + ';border:2px solid #fff;box-shadow:0 0 6px rgba(0,0,0,.8);margin:-6px 0 0 -6px"></div>',
                            iconSize: [0, 0],
                            iconAnchor: [0, 0],
                            className: ""
                          }),
                          interactive: !1
                        }).addTo(C)
                      } else f()
                    }
                  }
                }, a[0].onmouseleave = function() {
                  f()
                }, e(window).on("resize.elevChart", function() {
                  d()
                });
                // The canvas width is taken from the container's offsetWidth at draw time. If
                // the graph is first drawn while its container has no laid-out width yet (a
                // hidden tab, a not-yet-measured column, or Chrome/macOS drawing before layout
                // settles), offsetWidth is 0, Math.max(100, 0) locks the graph to a fixed 100px,
                // and it never corrects itself — the "window resize" binding above doesn't fire
                // because the window never resizes. A ResizeObserver on the container catches
                // exactly that: the moment its width goes from 0 to a real value, redraw once.
                if ("function" == typeof window.ResizeObserver) {
                  var _lastW = t[0].offsetWidth,
                    _ro = new ResizeObserver(function() {
                      var w = t[0].offsetWidth;
                      if (w > 0 && w !== _lastW) {
                        _lastW = w;
                        d()
                      }
                    });
                  _ro.observe(t[0])
                }
              }
            }

            function ee(e, t, n, o) {
              var a = 6371e3,
                r = (n - e) * Math.PI / 180,
                i = (o - t) * Math.PI / 180,
                l = Math.sin(r / 2) * Math.sin(r / 2) + Math.cos(e * Math.PI / 180) * Math.cos(n * Math.PI / 180) * Math.sin(i / 2) * Math.sin(i / 2);
              return 2 * a * Math.atan2(Math.sqrt(l), Math.sqrt(1 - l))
            }

            function te(e) {
              return e >= 1e3 ? (e / 1e3).toFixed(2) + " km" : Math.round(e) + " m"
            }

            function tk(e) {
              var k = Math.round(e / 500) / 2;
              return (k % 1 == 0 ? String(k) : String(k).replace(".", ",")) + " km"
            }

            function ne(e, t) {
              return 3 === (e = e.replace("#", "")).length && (e = e[0] + e[0] + e[1] + e[1] + e[2] + e[2]), "rgba(" + parseInt(e.slice(0, 2), 16) + "," + parseInt(e.slice(2, 4), 16) + "," + parseInt(e.slice(4, 6), 16) + "," + t + ")"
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