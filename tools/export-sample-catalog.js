/* Run: node tools/export-sample-catalog.js   -> writes tools/catalog-seed.json
   Turns the built-in SAMPLE data (artistcamp/js/data.js) into a schema-1 catalog. The Laravel seeder
   (backend/) loads this file so the new database starts with exactly what the UI shows today. */
const fs = require("fs"), vm = require("vm"), path = require("path");
const root = path.join(__dirname, "..", "artistcamp");
const store = {}, win = {};
const ctx = vm.createContext(Object.assign(win, {
  window: win, console, URL, Object, Array, JSON, Date, Math, Error,
  localStorage: { getItem: (k) => (k in store ? store[k] : null), setItem() {}, removeItem() {} },
  document: { currentScript: { src: "https://seed.invalid/js/data.js" }, addEventListener() {}, readyState: "loading" },
  indexedDB: {}, navigator: {}, location: { protocol: "https:", pathname: "/" },
}));
vm.runInContext(fs.readFileSync(path.join(root, "js", "data.js"), "utf8"), ctx);
const get = (e) => vm.runInContext(e, ctx);
const BASE = "https://seed.invalid/";
const rel = (u) => (typeof u === "string" && u.startsWith(BASE) ? u.slice(BASE.length) : u);
const keepArt = (u) => (u && !String(u).startsWith("data:") ? rel(u) : undefined);
const strip = (o) => { Object.keys(o).forEach((k) => o[k] === undefined && delete o[k]); return o; };

const ARTISTS = JSON.parse(JSON.stringify(get("ARTISTS"))), ALBUMS = get("ALBUMS"), TRACKS = get("TRACKS"), BOOKS = JSON.parse(JSON.stringify(get("BOOKS")));
const cat = {
  schema: 1, version: 1, generatedAt: "2026-12-04T00:00:00Z", complete: false, sample: true,
  genres: get("GENRES").map((g) => ({ slug: g.slug, name: g.name, color: g.color })),   // data.js adds admin flags (id, status, _del) to these: leave them out
  artists: ARTISTS.map((a) => strip({ id: a.id, name: a.name, followers: a.followers, listeners: a.listeners, genre: a.genre, country: a.country, city: a.city, verified: a.verified, img: rel(a.img), cover: rel(a.cover), bio: a.bio })),
  albums: ALBUMS.map((a) => strip({ id: a.id, title: a.title, artistId: a.artistId, type: a.type, genre: a.genre, year: a.year, art: keepArt(a.art), description: a.description, label: a.label, copyright: a.copyright, trackIds: a.tracks.map((t) => t.id), bookIds: a.bookIds && a.bookIds.length ? a.bookIds : undefined })),
  tracks: TRACKS.map((t) => strip({ id: t.id, title: t.title, artistId: t.artistId, genre: t.genre, duration: t.duration, plays: t.plays, downloads: t.downloads, likes: t.likes, explicit: t.explicit, downloadable: t.downloadable, art: keepArt(t.art), year: t.year, bookRef: t.bookRef, syncPoints: t.syncPoints })),
  books: BOOKS.map((b) => { const o = Object.assign({}, b, { file: rel(b.file), cover: rel(b.cover) }); delete o.status; delete o._del; return strip(o); }),   // _del is a runtime admin flag from data.js; status is not part of the catalog: only Published books are exported
};
fs.writeFileSync(path.join(__dirname, "catalog-seed.json"), JSON.stringify(cat, null, 1) + "\n");
console.log("wrote tools/catalog-seed.json:", cat.artists.length, "sheikhs,", cat.albums.length, "series,", cat.tracks.length, "lectures,", cat.books.length, "books");
