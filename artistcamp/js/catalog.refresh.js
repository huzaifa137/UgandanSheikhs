/* =====================================================================
   Ugandan Sheikhs — Catalog refresh (Step 3)    LOAD ORDER: after catalog.boot.js (any time, `defer` is fine).

   When online, quietly checks the mirrors for a NEWER catalog.json and caches it in localStorage.
   The new catalog is used from the next page load (never swapped under the user's feet).
   Never throws, never blocks the UI, never runs more than once every 6 hours, skips Data Saver.
   Mirrors are tried in order; add free static hosts here (Vercel, GitHub Pages, Cloudflare Pages…)
   or set window.US_CATALOG_MIRRORS before this file loads. NO domain should be the only entry.
   ===================================================================== */
(function () {
  "use strict";
  var U = window.USCatalog;
  if (!U) return;
  var MIRRORS = [
    // "https://YOUR-PROJECT.vercel.app/catalog.json",
    // "https://YOUR-USER.github.io/UgandanSheikhs/catalog.json",
    // "https://raw.githubusercontent.com/huzaifa137/UgandanSheikhs/main/catalog.json",
  ];
  var MIN_GAP_MS = 6 * 3600 * 1000, TIMEOUT_MS = 8000, MAX_BYTES = 6 * 1024 * 1024, MAX_TRIES = 4;
  var CHECKED_KEY = "us_catalog_checked";

  function native() { var C = window.Capacitor; return !!(C && C.isNativePlatform && C.isNativePlatform()); }
  function list() {
    var l = (window.US_CATALOG_MIRRORS || []).concat(MIRRORS);
    if (!native() && /^https?:$/.test(location.protocol)) l.push(new URL("catalog.json", document.baseURI).href); // web deploy: same-origin copy
    return l.filter(function (u, i) { return /^https:\/\//i.test(u) || (!native() && /^http:\/\/localhost/i.test(u)) ? l.indexOf(u) === i : false; });
  }
  function getJSON(url) {
    var ctl = window.AbortController ? new AbortController() : null;
    var timer = setTimeout(function () { if (ctl) ctl.abort(); }, TIMEOUT_MS);
    return fetch(url, { cache: "no-store", signal: ctl ? ctl.signal : undefined, credentials: "omit" })
      .then(function (r) { clearTimeout(timer); if (!r.ok) throw new Error("HTTP " + r.status); return r.text(); })
      .then(function (txt) { if (txt.length > MAX_BYTES) throw new Error("too big"); return JSON.parse(txt); });
  }
  function save(cat) {
    try { localStorage.setItem(U.KEY, JSON.stringify(cat)); return true; }
    catch (e) { try { localStorage.removeItem(U.KEY); } catch (e2) {} return false; }   // quota: keep using the bundled copy
  }
  function run() {
    var urls = list();
    if (!urls.length || navigator.onLine === false) return;
    if (navigator.connection && navigator.connection.saveData) return;
    var last = 0; try { last = +localStorage.getItem(CHECKED_KEY) || 0; } catch (e) {}
    if (Date.now() - last < MIN_GAP_MS) return;
    try { localStorage.setItem(CHECKED_KEY, String(Date.now())); } catch (e) {}

    var i = 0;
    (function next() {
      if (i >= urls.length || i >= MAX_TRIES) return;
      var url = urls[i++];
      getJSON(url).then(function (cat) {
        if (!U.valid(cat)) throw new Error("invalid catalog");
        if (cat.version <= U.version) return next();            // this mirror is not newer: ask the next one
        var ok = save(cat);
        try { window.dispatchEvent(new CustomEvent("us-catalog-updated", { detail: { version: cat.version, from: url, saved: ok } })); } catch (e) {}
      }).catch(function () { next(); });
    })();
  }
  function start() { setTimeout(run, 3000); }
  if (document.readyState === "complete") start(); else window.addEventListener("load", start);
  window.USCatalog.refreshNow = function () { try { localStorage.removeItem(CHECKED_KEY); } catch (e) {} run(); };   // for debugging
})();
