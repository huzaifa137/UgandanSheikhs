/* Run: node tools/validate-catalog.js <catalog.json>   Checks a catalog the way the app and the mirrors need it. */
const fs = require("fs");
const c = JSON.parse(fs.readFileSync(process.argv[2] || "tools/catalog-seed.json", "utf8"));
const errs = [], ids = (a) => new Set((a || []).map((x) => x.id));
const A = ids(c.artists), T = ids(c.tracks), AL = ids(c.albums), B = ids(c.books);
if (c.schema !== 1) errs.push("schema must be 1");
if (!Number.isFinite(c.version)) errs.push("version must be a number");
[["artists", A], ["tracks", T], ["albums", AL], ["books", B]].forEach(([n, s]) => { if (s.size !== (c[n] || []).length) errs.push(`duplicate or missing ids in ${n}`); });
(c.tracks || []).forEach((t) => { if (!A.has(t.artistId)) errs.push(`track ${t.id}: unknown artistId ${t.artistId}`); if (t.bookRef && !B.has(t.bookRef.bookId)) errs.push(`track ${t.id}: unknown book ${t.bookRef.bookId}`); });
(c.albums || []).forEach((a) => { if (!A.has(a.artistId)) errs.push(`album ${a.id}: unknown artistId`); (a.trackIds || []).forEach((id) => T.has(id) || errs.push(`album ${a.id}: unknown track ${id}`)); (a.bookIds || []).forEach((id) => B.has(id) || errs.push(`album ${a.id}: unknown book ${id}`)); });
(c.books || []).forEach((b) => { if (b.sheikhId && !A.has(b.sheikhId)) errs.push(`book ${b.id}: unknown sheikhId`); (b.seriesIds || []).forEach((id) => AL.has(id) || errs.push(`book ${b.id}: unknown series ${id}`)); });
const text = JSON.stringify(c); if (/<script|javascript:/i.test(text)) errs.push("catalog contains script-like text");
console.log(errs.length ? errs.join("\n") : `OK: ${c.artists.length} sheikhs, ${c.albums.length} series, ${c.tracks.length} lectures, ${c.books.length} books (version ${c.version})`);
process.exit(errs.length ? 1 : 0);
