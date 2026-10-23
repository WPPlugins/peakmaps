/*!
 * GPXParser.js - GPX file parser
 * (c) 2018 Lucas Trebouet Voisin - MIT License
 * https://github.com/Luuka/GPXParser.js
 *
 * Modified for PeakMaps (MIT terms retained):
 *  - An elevation of exactly 0 m is kept as 0. The original `parseFloat(...) || null`
 *    turned sea-level points into null, so they vanished from the elevation profile.
 *  - Track segments (<trkseg>) are kept apart: every track point carries `seg`, and each
 *    track gets `segments` (one point array per <trkseg>), so a gap in the recording is
 *    not drawn as a straight line across the map.
 *  - Elevation statistics are computed with plain loops instead of Math.max.apply(),
 *    which threw "Maximum call stack size exceeded" on tracks of ~130 000+ points (so
 *    such a file drew nothing at all), and they skip points without elevation instead
 *    of turning the whole result into NaN.
 *  - Text values are read with textContent (not innerHTML), so a name such as
 *    "Fish & Chips" is returned as written rather than as "Fish &amp; Chips".
 *  - The accidental global variable `metadata` is now local.
 */
var gpxParser = function () {
	this.xmlSource = "";
	this.metadata = {};
	this.waypoints = [];
	this.tracks = [];
	this.routes = [];
};

gpxParser.prototype.parse = function (gpxstring) {
	var self = this;
	this.xmlSource = new DOMParser().parseFromString(gpxstring, "text/xml");

	var metadata = this.xmlSource.querySelector("metadata");
	if (metadata !== null) {
		this.metadata.name = this.getElementValue(metadata, "name");
		this.metadata.desc = this.getElementValue(metadata, "desc");
		this.metadata.time = this.getElementValue(metadata, "time");

		var author = {};
		var authorElem = metadata.querySelector("author");
		if (authorElem !== null) {
			author.name = this.getElementValue(authorElem, "name");
			author.email = {};
			var emailElem = authorElem.querySelector("email");
			if (emailElem !== null) {
				author.email.id = emailElem.getAttribute("id");
				author.email.domain = emailElem.getAttribute("domain");
			}
			var authorLink = {};
			var authorLinkElem = authorElem.querySelector("link");
			if (authorLinkElem !== null) {
				authorLink.href = authorLinkElem.getAttribute("href");
				authorLink.text = this.getElementValue(authorLinkElem, "text");
				authorLink.type = this.getElementValue(authorLinkElem, "type");
			}
			author.link = authorLink;
		}
		this.metadata.author = author;

		var linkElem = metadata.querySelector("link");
		if (linkElem !== null) {
			this.metadata.link = {
				href: linkElem.getAttribute("href"),
				text: this.getElementValue(linkElem, "text"),
				type: this.getElementValue(linkElem, "type")
			};
		}
	}

	var wpts = this.xmlSource.querySelectorAll("wpt");
	for (var w = 0; w < wpts.length; w++) {
		var wpt = wpts[w];
		this.waypoints.push({
			name: self.getElementValue(wpt, "name"),
			lat: parseFloat(wpt.getAttribute("lat")),
			lon: parseFloat(wpt.getAttribute("lon")),
			ele: self.getElevation(wpt),
			cmt: self.getElementValue(wpt, "cmt"),
			desc: self.getElementValue(wpt, "desc")
		});
	}

	var rtes = this.xmlSource.querySelectorAll("rte");
	for (var r = 0; r < rtes.length; r++) {
		var rte = rtes[r];
		var route = this.readHeader(rte);
		var routepoints = [];
		var rtepts = rte.querySelectorAll("rtept");
		for (var rp = 0; rp < rtepts.length; rp++) {
			routepoints.push(this.readPoint(rtepts[rp], 0));
		}
		route.distance = this.calculDistance(routepoints);
		route.elevation = this.calcElevation(routepoints);
		route.points = routepoints;
		route.segments = [routepoints];
		this.routes.push(route);
	}

	var trks = this.xmlSource.querySelectorAll("trk");
	for (var t = 0; t < trks.length; t++) {
		var trk = trks[t];
		var track = this.readHeader(trk);
		var trackpoints = [];
		var segments = [];
		var segElems = trk.querySelectorAll("trkseg");
		if (segElems.length) {
			for (var s = 0; s < segElems.length; s++) {
				var segPoints = [];
				var segPts = segElems[s].querySelectorAll("trkpt");
				for (var sp = 0; sp < segPts.length; sp++) {
					var pt = this.readPoint(segPts[sp], segments.length);
					segPoints.push(pt);
					trackpoints.push(pt);
				}
				if (segPoints.length) { segments.push(segPoints); }
			}
		} else {
			// Malformed but seen in the wild: <trkpt> directly under <trk>.
			var loose = trk.querySelectorAll("trkpt");
			for (var lp = 0; lp < loose.length; lp++) { trackpoints.push(this.readPoint(loose[lp], 0)); }
			if (trackpoints.length) { segments.push(trackpoints); }
		}
		track.distance = this.calculDistance(trackpoints);
		track.elevation = this.calcElevation(trackpoints);
		track.points = trackpoints;
		track.segments = segments;
		this.tracks.push(track);
	}
};

gpxParser.prototype.readHeader = function (elem) {
	return {
		name: this.getElementValue(elem, "name"),
		cmt: this.getElementValue(elem, "cmt"),
		desc: this.getElementValue(elem, "desc"),
		src: this.getElementValue(elem, "src"),
		number: this.getElementValue(elem, "number"),
		link: this.getElementValue(elem, "link"),
		type: this.getElementValue(elem, "type")
	};
};

gpxParser.prototype.readPoint = function (elem, seg) {
	return {
		lat: parseFloat(elem.getAttribute("lat")),
		lon: parseFloat(elem.getAttribute("lon")),
		ele: this.getElevation(elem),
		seg: seg
	};
};

// The point's <ele> as a number, or null when it is missing or not a number. 0 stays 0.
gpxParser.prototype.getElevation = function (elem) {
	var v = parseFloat(this.getElementValue(elem, "ele"));
	return isFinite(v) ? v : null;
};

gpxParser.prototype.getElementValue = function (parent, tag) {
	var elem = parent.querySelector(":scope > " + tag);
	return elem !== null ? elem.textContent : null;
};

gpxParser.prototype.calculDistance = function (points) {
	var total = 0, cumul = [];
	for (var i = 0; i < points.length - 1; i++) {
		total += this.calcDistanceBetween(points[i], points[i + 1]);
		cumul[i] = total;
	}
	cumul[points.length - 1] = total;
	return { total: total, cumul: cumul };
};

gpxParser.prototype.calcDistanceBetween = function (a, b) {
	var rad = Math.PI / 180,
		lat1 = a.lat * rad,
		lat2 = b.lat * rad,
		sinDLat = Math.sin((b.lat - a.lat) * rad / 2),
		sinDLon = Math.sin((b.lon - a.lon) * rad / 2),
		h = sinDLat * sinDLat + Math.cos(lat1) * Math.cos(lat2) * sinDLon * sinDLon;
	return 6371e3 * (2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h)));
};

gpxParser.prototype.calcElevation = function (points) {
	var pos = 0, neg = 0, sum = 0, count = 0, max = -Infinity, min = Infinity, prev = null, values = [];
	for (var i = 0; i < points.length; i++) {
		var e = points[i].ele;
		values.push(e);
		if (typeof e !== "number" || !isFinite(e)) { continue; }
		if (prev !== null) {
			var d = e - prev;
			if (d > 0) { pos += d; } else { neg += d; }
		}
		prev = e;
		sum += e;
		count++;
		if (e > max) { max = e; }
		if (e < min) { min = e; }
	}
	return {
		max: count ? max : null,
		min: count ? min : null,
		pos: count ? Math.abs(pos) : null,
		neg: count ? Math.abs(neg) : null,
		avg: count ? sum / count : null,
		elevation: values
	};
};

gpxParser.prototype.isEmpty = function (obj) {
	for (var k in obj) { if (Object.prototype.hasOwnProperty.call(obj, k)) { return false; } }
	return true;
};
