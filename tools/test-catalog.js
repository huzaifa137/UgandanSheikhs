/* Run: node tools/test-catalog.js   (no dependencies). Loads the REAL boot + data.js in a fake browser. */
const fs = require("fs"), vm = require("vm"), path = require("path");
const js = (f) => fs.readFileSync(path.join(__dirname, "..", "artistcamp", "js", f), "utf8");
let fails = 0;
const ok = (c, m) => { console.log((c ? "PASS " : "FAIL ") + m); if (!c) fails++; };

function run({ cached, bundle }) {
  const store = {};
  if (cached) store["us_catalog_v1"] = typeof cached === "string" ? cached : JSON.stringify(cached);
  const win = {};
  const ctx = vm.createContext(Object.assign(win, {
    window: win, console, URL, Object, Array, JSON, Date, Math, Error,
    localStorage: { getItem: (k) => (k in store ? store[k] : null), setItem: (k, v) => { store[k] = String(v); }, removeItem: (k) => { delete store[k]; } },
    document: { currentScript: { src: "https://localhost/js/data.js" }, addEventListener() {}, readyState: "loading" },
    indexedDB: {}, navigator: {}, location: { protocol: "https:" },
  }));
  if (bundle) ctx.window.US_CATALOG_BUNDLE = bundle;
  vm.runInContext(js("catalog.boot.js"), ctx);
  vm.runInContext(js("data.js"), ctx);
  return { ctx, store, get: (e) => vm.runInContext(e, ctx) };
}
const sample = JSON.parse(fs.readFileSync(path.join(__dirname, "catalog-sample.json"), "utf8"));

let r = run({});
ok(r.get("USCatalog.source") === "mock" && r.get("ARTISTS.length") === 10 && r.get("TRACKS.length") > 50, "no catalog -> mock data untouched");

r = run({ bundle: sample });
ok(r.get("USCatalog.applied") === true && r.get("ARTISTS.length") === 2 && r.get("TRACKS.length") === 2, "bundled catalog replaces mock arrays");
ok(r.get("ALBUMS[0].tracks[1].id") === "t-2" && r.get("seriesOf(TRACKS[0]).id") === "alb-1", "albums link to track objects (seriesOf works)");
ok(r.get("TRACKS[0].audio") === "https://localhost/audio/t-1.opus" && r.get("TRACKS[0].artist") === "Ssenjala", "relative audio resolved, artist name filled");
ok(!/[<>]/.test(r.get("ARTISTS[1].name")) && r.get("ARTISTS[1].img").startsWith("data:"), "angle brackets stripped; javascript: URL replaced by generated avatar");
ok(r.get("BOOKS.length") === 1 && r.get("PLAYLISTS.length") > 0 && r.get("STATE.currentTrack.id") === "t-1", "sample books kept when catalog has none; dependent data still builds");
ok(r.get("ALBUMS.length") === 1, "demo seeder skipped for real catalog");

r = run({ bundle: sample, cached: Object.assign({}, sample, { version: 5, artists: [Object.assign({}, sample.artists[0], { name: "Newer" })] }) });
ok(r.get("USCatalog.source") === "cache" && r.get("ARTISTS[0].name") === "Newer", "newer cached catalog beats bundled");
r = run({ bundle: Object.assign({}, sample, { version: 9 }), cached: Object.assign({}, sample, { version: 5 }) });
ok(r.get("USCatalog.source") === "bundle" && !r.store["us_catalog_v1"], "newer bundle (app update) beats stale cache and clears it");
r = run({ cached: "{not json" });
ok(r.get("USCatalog.source") === "mock" && r.get("ARTISTS.length") === 10, "corrupt cache ignored, mock fallback");
r = run({ bundle: Object.assign({}, sample, { schema: 2 }) });
ok(r.get("USCatalog.source") === "mock", "catalog with a newer schema is ignored by this app");
r = run({ bundle: Object.assign({}, sample, { tracks: [] }) });
ok(r.get("USCatalog.applied") === false && r.get("ARTISTS.length") === 10, "catalog without lectures does not half-replace the mock data");

const seed = JSON.parse(fs.readFileSync(path.join(__dirname, "catalog-seed.json"), "utf8"));
r = run({ bundle: seed });
ok(r.get("USCatalog.applied") && r.get("ARTISTS.length") === 10 && r.get("TRACKS.length") === 60 && r.get("ALBUMS.length") === 21 && r.get("BOOKS.length") === 1, "full seed catalog (what the Laravel export produces) loads: 10 sheikhs, 21 series, 60 lectures, 1 book");
ok(r.get("lecturesOfBook(BOOKS[0]).length") === 8 && r.get("booksOfSeries(ALBUMS.find((a) => a.id === 'alb-21')).length") === 1 && r.get("seriesOf(TRACKS[59]).id") === "alb-21", "book links, series books and lecture sync data survive the catalog");
ok(r.get("ARTISTS[0].img").endsWith("img/sheikhs/hamza-kayiira.jpg") && r.get("TRACKS[0].art").startsWith("data:"), "relative image paths resolved, missing artwork generated");

console.log(fails ? `\n${fails} FAILED` : "\nall passed");
process.exit(fails ? 1 : 0);
