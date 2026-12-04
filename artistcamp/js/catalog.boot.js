/* =====================================================================
   Ugandan Sheikhs — Catalog boot (Step 3)       LOAD ORDER: before js/data.js, synchronous.

   Picks the NEWEST valid catalog between:
     - the cached copy (localStorage "us_catalog_v1", written by catalog.refresh.js), and
     - the bundled copy (window.US_CATALOG_BUNDLE, from js/catalog.bundle.js, shipped inside the APK).
   data.js then calls USCatalog.apply(...) so the real catalog replaces the mock arrays IN PLACE.
   If there is no usable catalog the mock data stays exactly as before (mock = fallback).

   Catalog shape (schema 1):
     { schema:1, version:<int, higher = newer>, generatedAt:"ISO date", complete:false,
       genres:[], artists:[], albums:[], tracks:[], books:[] }
   Field names are the ones the UI already reads (see data.js). Relative URLs ("img/…") are resolved
   against the app folder. NEVER put secrets in a catalog: it is public and cached on every phone.
   ===================================================================== */
(function () {
  "use strict";
  var KEY = "us_catalog_v1";
  var SUPPORTED_SCHEMA = 1;          // a catalog with a HIGHER schema is ignored by this (older) app
  var URL_FIELDS = { img: 1, cover: 1, art: 1, file: 1, src: 1, url: 1 };
  var OK_URL = /^(https?:|data:image\/|blob:|idb:|capacitor:|file:|[^:]*$)/i; // relative paths have no scheme

  function isArr(x) { return Object.prototype.toString.call(x) === "[object Array]"; }

  /* A catalog is usable only if it looks right. Anything else is ignored (never throws). */
  function valid(c) {
    return !!(c && typeof c === "object" && c.schema === SUPPORTED_SCHEMA &&
      typeof c.version === "number" && isFinite(c.version) &&
      isArr(c.artists) && isArr(c.tracks) && isArr(c.albums));
  }

  /* Text from a catalog is untrusted (a mirror could be hacked) and pages build HTML from it,
     so strip angle brackets and control characters, and refuse script-ish URLs. */
  function cleanStr(s, key) {
    s = String(s).replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, "");
    if (URL_FIELDS[key]) return OK_URL.test(s.replace(/^\s+/, "")) ? s : "";
    return s.replace(/[<>]/g, "");
  }
  function clean(v, key) {
    if (typeof v === "string") return cleanStr(v, key);
    if (isArr(v)) return v.map(function (x) { return clean(x, key); });
    if (v && typeof v === "object") {
      var o = {};
      for (var k in v) { if (Object.prototype.hasOwnProperty.call(v, k) && k !== "__proto__") o[k] = clean(v[k], k); }
      return o;
    }
    return v;
  }

  var cached = null, bundled = null;
  try { cached = JSON.parse(localStorage.getItem(KEY)); } catch (e) { cached = null; }
  if (cached && !valid(cached)) { cached = null; try { localStorage.removeItem(KEY); } catch (e) {} }
  bundled = valid(window.US_CATALOG_BUNDLE) ? window.US_CATALOG_BUNDLE : null;

  var pick = null, source = "mock";
  if (cached && bundled) {
    if (cached.version > bundled.version) { pick = cached; source = "cache"; }
    else { pick = bundled; source = "bundle"; if (cached.version < bundled.version) { try { localStorage.removeItem(KEY); } catch (e) {} } }
  } else if (cached) { pick = cached; source = "cache"; }
  else if (bundled) { pick = bundled; source = "bundle"; }

  var USCatalog = window.USCatalog = {
    KEY: KEY, SCHEMA: SUPPORTED_SCHEMA,
    data: pick, source: source, version: pick ? pick.version : 0,
    applied: false,          // true once real data replaced the mock arrays
    valid: valid, clean: clean,

    /* Called by data.js right after the mock arrays exist.
       t = { ARTISTS, GENRES, SERIES, ALBUMS, TRACKS, BOOKS, ART, AVATAR, base }
       Replaces the arrays IN PLACE (every page keeps the same references). All-or-nothing for the core
       set (artists + albums + tracks depend on each other); books/genres are replaced if the catalog has them. */
    apply: function (t) {
      var d = this.data;
      if (!d || !t) return false;
      try {
        d = clean(d);
        if (!d.artists.length || !d.tracks.length) return false;   // not enough to replace the core set
        var base = t.base || "";
        function res(u) { return !u || /^(https?:|data:|blob:|idb:|capacitor:|file:|\/\/)/i.test(u) ? u : base + String(u).replace(/^\.?\//, ""); }
        function swap(arr, next) { arr.splice.apply(arr, [0, arr.length].concat(next)); }

        var artists = d.artists.map(function (a) {
          return Object.assign({ followers: "0", listeners: "0", genre: "Islamic Studies", country: "Uganda", city: "", verified: false, bio: "" }, a, {
            img: a.img ? res(a.img) : t.AVATAR(a.name, 200), cover: a.cover ? res(a.cover) : base + "img/pattern-cover.svg" });
        });
        var byArtist = {}; artists.forEach(function (a) { byArtist[a.id] = a; });

        var albumOfTrack = {}, albumTitle = {};
        d.albums.forEach(function (al) { albumTitle[al.id] = al.title; (al.trackIds || []).forEach(function (id) { albumOfTrack[id] = al.id; }); });
        var tracks = d.tracks.map(function (x, i) {
          var ar = byArtist[x.artistId], alb = albumTitle[x.albumId || albumOfTrack[x.id]];
          var r = Object.assign({ plays: 0, downloads: 0, likes: 0, explicit: false, downloadable: true, duration: 0, year: new Date().getFullYear(), genre: "" }, x, {
            artist: x.artist || (ar ? ar.name : ""), album: x.album || alb || "",
            art: x.art ? res(x.art) : t.ART("lecture-" + (x.id || i), 500, 500) });
          if (typeof x.audio === "string") r.audio = res(x.audio);
          else if (isArr(x.audio)) r.audio = x.audio.map(res);
          return r;
        });
        var byTrack = {}; tracks.forEach(function (x) { byTrack[x.id] = x; });

        var albums = d.albums.map(function (al, i) {
          var ar = byArtist[al.artistId];
          var ids = al.trackIds || tracks.filter(function (x) { return x.albumId === al.id; }).map(function (x) { return x.id; });
          return Object.assign({ type: "Series", year: new Date().getFullYear(), description: "", label: "Ugandan Sheikhs", copyright: "" }, al, {
            artist: al.artist || (ar ? ar.name : ""), art: al.art ? res(al.art) : t.ART("series-" + (al.id || i), 700, 700),
            tracks: ids.map(function (id) { return byTrack[id]; }).filter(Boolean) });
        });

        swap(t.ARTISTS, artists); swap(t.TRACKS, tracks); swap(t.ALBUMS, albums);
        swap(t.SERIES, albums.map(function (a) { return { title: a.title, topic: a.genre }; }));
        if (isArr(d.genres) && d.genres.length) swap(t.GENRES, d.genres);
        if (isArr(d.books) && (d.books.length || d.complete)) {
          swap(t.BOOKS, d.books.map(function (b) {
            return Object.assign({ status: "Published", downloadable: true, pageOffset: 0, chapters: [], seriesIds: [], featured: false, readers: 0, downloads: 0 }, b, {
              file: res(b.file), cover: res(b.cover) });
          }));
        }
        this.applied = true;
        return true;
      } catch (e) {
        if (window.console) console.warn("[catalog] could not apply, using built-in sample data", e);
        return false;
      }
    }
  };
})();
