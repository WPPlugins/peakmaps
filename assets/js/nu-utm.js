/**
 * PeakMaps – UTM position helper.
 *
 * Converts a stored position string into a Leaflet L.LatLng, supporting an
 * optional per-entry UTM zone prefix in addition to a global default zone.
 *
 * Supported input formats:
 *   "423456, 6732886"        easting, northing in the GLOBAL default zone
 *   "32V 355200 6631132"     explicit zone (peakbook style) – band letter ignored
 *   "32 355200 6631132"      explicit zone, no band letter
 *   "33N 355200, 6731132"    explicit zone, comma between the two numbers
 *   "59.59036, 5.77685"      latitude, longitude in decimal degrees
 *
 * Norway is always northern hemisphere, so only the zone NUMBER affects the
 * projection (the band letter is parsed only to detect/skip the zone token).
 *
 * Exposes window.nuPosLL(raw) -> L.LatLng | null
 * Reads the global default zone from window.peakmapsUtm.utmZone (preferred) or
 * window.nuMapDefaults.utmZone, falling back to 33.
 */
(function () {
	function defaultZone() {
		var z;
		if (window.peakmapsUtm && window.peakmapsUtm.utmZone) {
			z = parseInt(window.peakmapsUtm.utmZone, 10);
		}
		if ((!z || isNaN(z)) && window.nuMapDefaults && window.nuMapDefaults.utmZone) {
			z = parseInt(window.nuMapDefaults.utmZone, 10);
		}
		return (z >= 1 && z <= 60) ? z : 33;
	}

	window.nuPosLL = function (raw) {
		if (typeof L === 'undefined' || typeof L.utm !== 'function') { return null; }

		var s = String(raw == null ? '' : raw).trim();
		if (!s) { return null; }

		// Latitude, longitude in decimal degrees ("59.59036, 5.77685", as copied from a
		// map app) — same rule as PeakMaps_Gpx_Stats::degrees_latlon(): both numbers need
		// a decimal point and must fit as degrees; longitude first is turned round.
		var dm = s.match(/^(-?\d{1,3}\.\d+)\s*[,;\s]\s*(-?\d{1,3}\.\d+)$/);
		if (dm) {
			var da = parseFloat(dm[1]), db = parseFloat(dm[2]), dt;
			if (Math.abs(da) > 90) {
				dt = da; da = db; db = dt;
			} else if (Math.abs(db) > Math.abs(da) && Math.abs(db) <= 90) {
				// Both fit as latitude: turn round only when that puts the point near the
				// site's UTM zone and the typed order doesn't (zone 33 → within 40° of 15°E).
				var cm = 6 * defaultZone() - 183;
				if (Math.abs(db - cm) > 40 && Math.abs(da - cm) <= 40) { dt = da; da = db; db = dt; }
			}
			if (Math.abs(da) <= 90 && Math.abs(db) <= 180) { return L.latLng(da, db); }
		}

		var zone = defaultZone();

		// Optional leading zone token: 1–2 digits + optional band letter (C–X),
		// followed by a space or comma. Glued-to-a-digit forms (e.g. "355200")
		// never match, so plain "easting, northing" data is untouched.
		var m = s.match(/^(\d{1,2})\s*([C-X])?(?=[\s,])[\s,]+(.*)$/i);
		if (m) {
			var z = parseInt(m[1], 10);
			if (z >= 1 && z <= 60) {
				zone = z;
				s = m[3];
			}
		}

		var nums = s.replace(/,/g, ' ').trim().split(/\s+/)
			.map(parseFloat)
			.filter(function (n) { return !isNaN(n); });
		if (nums.length < 2) { return null; }

		try {
			return L.utm({ x: nums[0], y: nums[1], zone: zone, band: 'N', southHemi: false }).latLng();
		} catch (e) {
			return null;
		}
	};
})();
