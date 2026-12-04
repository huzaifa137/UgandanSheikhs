/* Run: node tools/test-admin-sync.js   (no dependencies). Loads the REAL data.js + admin-core.js in a fake browser and checks
   Step 4c-2b: edits made in the admin UI reach the server (and come back), queue when offline, and the server's "no" is honoured. */
const fs = require("fs"), vm = require("vm"), path = require("path");
const js = (f) => fs.readFileSync(path.join(__dirname, "..", "artistcamp", "js", f), "utf8");
let fails = 0;
const ok = (c, m) => { console.log((c ? "PASS " : "FAIL ") + m); if (!c) fails++; };
const tick = (ms = 15) => new Promise((r) => setTimeout(r, ms));

function browser({ api, fetchImpl, store = {} }) {
  const calls = [], win = {};
  const noop = () => {};
  const el = () => new Proxy(function () {}, { get: (t, k) => (k === "style" || k === "dataset" || k === "classList" ? new Proxy({}, { get: () => noop }) : noop), apply: () => el() });
  const ctx = vm.createContext(Object.assign(win, {
    window: win, console, URL, Object, Array, JSON, Date, Math, Error, Promise, Set, Map, RegExp, Number, String, parseInt, isNaN, setTimeout, setInterval: noop, clearTimeout: noop,
    localStorage: { getItem: (k) => (k in store ? store[k] : null), setItem: (k, v) => { store[k] = String(v); }, removeItem: (k) => { delete store[k]; } },
    document: { currentScript: { src: "https://localhost/js/data.js" }, addEventListener: noop, readyState: "loading", cookie: "XSRF-TOKEN=tok%3D123", getElementById: () => null, querySelector: () => null, querySelectorAll: () => [], createElement: el, body: el(), documentElement: el() },
    indexedDB: {}, navigator: {}, location: { protocol: "https:", pathname: "/admin/login.html", replace: (u) => calls.push("replace:" + u) },
    fetch: (url, opt) => { calls.push(`${(opt && opt.method) || "GET"} ${url}`); return fetchImpl(url, opt || {}); },
    addEventListener: noop, matchMedia: () => ({ matches: false, addEventListener: noop }),
  }));
  if (api) win.US_ADMIN_API = api;
  vm.runInContext(js("catalog.boot.js"), ctx);
  vm.runInContext(js("data.js"), ctx);
  vm.runInContext(js("admin-core.js"), ctx);
  return { ctx, store, calls, get: (e) => vm.runInContext(e, ctx) };
}
const res = (status, body) => Promise.resolve({ status, ok: status >= 200 && status < 300, json: () => Promise.resolve(body) });
const user = { id: "usr-1", name: "Huzaifa", email: "h@example.com", role: "super_admin", status: "Active", sheikhId: null };
const signedIn = () => ({ us_admin_server_user: JSON.stringify(user), us_admin_session: JSON.stringify({ staffId: "usr-1", at: Date.now(), last: Date.now() }) });
const reqs = []; let mode = "ok", serverList = [], seriesList = [], lectureList = [], bookList = [], topicList = [];
const server = (url, o) => {
  if (/\/audit$/.test(url)) return res(200, { ok: true });      // the audit log is its own channel (tools/test-admin-audit.js)
  reqs.push({ m: o.method || "GET", url, body: o.body ? JSON.parse(o.body) : null });
  if (mode === "offline") return Promise.reject(new Error("offline"));
  const lists = () => (/\/series$/.test(url) ? { series: seriesList } : /\/lectures$/.test(url) ? { lectures: lectureList } : /\/books$/.test(url) ? { books: bookList } : /\/topics$/.test(url) ? { topics: topicList } : { sheikhs: serverList });
  if (mode === "403") return (o.method || "GET") === "GET" ? res(200, lists()) : res(403, { message: "Only editors and super admins can delete sheikhs." });
  if (mode === "409") return (o.method || "GET") === "GET" ? res(200, lists()) : res(409, { message: "A sheikh with this name already exists." });
  if ((o.method || "GET") === "GET") return res(200, lists());
  return res(200, {});
};
const last = () => reqs[reqs.length - 1];

(async () => {
  // 0) no server: nothing is ever sent (and nobody can sign in)
  let b = browser({ api: null, fetchImpl: () => { throw new Error("no network expected"); } });
  ok(b.get("AdminAuth.login('stf-1')") === false, "no server: the old demo sign-in is gone");
  const id0 = b.get("ARTISTS[0].id");
  b.get(`Admin.patch('artist', '${id0}', { name: 'Edited locally' })`);
  ok(b.calls.length === 0 && b.get("AdminSync.pending()") === 0, "no server: edits stay in the browser, nothing sent or queued");

  // 1) server mode
  b = browser({ api: "/api/admin", store: signedIn(), fetchImpl: server });
  const A = (e) => b.get(e), id = A("ARTISTS[0].id");
  A(`Admin.patch('artist', '${id}', { name: 'New Name', status: 'Draft', featured: true })`); await tick();
  ok(last().m === "PATCH" && last().url === `/api/admin/sheikhs/${id}`, "edit -> PATCH /api/admin/sheikhs/<id>");
  ok(JSON.stringify(last().body) === JSON.stringify({ name: "New Name", status: "Draft" }), "only server-known fields are sent (featured stays in the browser)");
  ok(A("AdminSync.pending()") === 0, "queue is empty after success");

  const n = reqs.length;
  A(`Admin.patch('artist', '${id}', { img: 'data:image/jpeg;base64,AAAA' })`); await tick();
  ok(reqs.length === n, "an inline (data:) photo is never sent to the server");

  A(`Admin.setStatus('artist', ['${id}'], 'Published')`); await tick();
  ok(last().m === "PATCH" && last().body.status === "Published", "publish toggle -> PATCH status");

  A(`Admin.create('artist', { id: 'new-sheikh', name: 'New Sheikh', city: 'Gulu', country: 'Uganda', status: 'Draft', followers: '0', listeners: '0', genre: 'Islamic Studies', verified: false, featured: false, img: 'data:image/svg+xml;utf8,x', cover: '' })`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/sheikhs" && last().body.id === "new-sheikh" && last().body.name === "New Sheikh" && last().body.img === undefined, "create -> POST with the permanent id");

  const done = A(`Admin.remove('artist', ['new-sheikh']).map((t) => t.tid)`); await tick();
  ok(last().m === "DELETE" && last().url === "/api/admin/sheikhs/new-sheikh", "move to trash -> DELETE");
  A(`Admin.restore('${done[0]}')`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/sheikhs/new-sheikh/restore", "restore from trash -> POST .../restore");

  // series: create / edit / trash / restore reach /api/admin/series
  const sid = A("ALBUMS[0].id"), sh0 = A("ARTISTS[0].id");
  A(`Admin.patch('album', '${sid}', { title: 'New Title', year: 2020, featured: true, artist: 'X', tracks: ['trk-1'], bookIds: ['book-1'], art: 'data:image/png;base64,AA' })`); await tick();
  ok(last().m === "PATCH" && last().url === `/api/admin/series/${sid}`, "series edit -> PATCH /api/admin/series/<id>");
  ok(JSON.stringify(last().body) === JSON.stringify({ title: "New Title", year: 2020 }), "series: only server-known fields are sent (no featured, lecture list, books or inline artwork)");
  A(`Admin.create('album', { id: 'alb-900', title: 'Fresh Series', artistId: '${sh0}', artist: 'N', type: 'Short Series', genre: 'Fiqh', year: 2026, art: 'data:image/svg+xml;utf8,x', tracks: [], description: 'D', label: 'Ugandan Sheikhs', copyright: 'c', status: 'Draft', featured: false, bookIds: [] })`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/series" && last().body.id === "alb-900" && last().body.artistId === sh0 && last().body.art === undefined && last().body.tracks === undefined, "series create -> POST with permanent id and sheikh id");
  const sdone = A("Admin.remove('album', ['alb-900']).map((t) => t.tid)"); await tick();
  ok(last().m === "DELETE" && last().url === "/api/admin/series/alb-900", "series to trash -> DELETE");
  A(`Admin.restore('${sdone[0]}')`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/series/alb-900/restore", "series restore -> POST .../restore");

  // lectures: create / edit / schedule / trash / restore reach /api/admin/lectures
  const tid = A("TRACKS[0].id");
  A(`Admin.patch('track', '${tid}', { title: 'Lesson', duration: 90, featured: true, album: 'X', seriesId: 'alb-1', audioName: 'a.mp3', bookRef: { bookId: 'b' } })`); await tick();
  ok(last().m === "PATCH" && last().url === `/api/admin/lectures/${tid}` && JSON.stringify(last().body) === JSON.stringify({ title: "Lesson", duration: 90 }), "lecture edit -> PATCH, only server-known fields");
  const newId = A("Admin.nextId('track')");
  ok(/^trk-[a-z0-9]{8,}$/.test(newId) && newId !== A("Admin.nextId('track')"), "server mode: new ids are unique, not counted up from what this account can see");
  A(`Admin.create('track', { id: 'trk-new1', title: 'Fresh', artistId: '${sh0}', genre: 'Fiqh', status: 'Draft', duration: 60, art: 'data:image/svg+xml;utf8,x', plays: 5 })`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/lectures" && last().body.id === "trk-new1" && last().body.art === undefined && last().body.plays === undefined, "lecture create -> POST (no inline art, no counters)");
  A(`Admin.setLectureMeta('trk-new1', { publishAt: '2027-01-01T09:00:00.000Z' }); Admin.setStatus('track', ['trk-new1'], 'Scheduled')`); await tick();
  ok(last().m === "PATCH" && last().body.status === "Scheduled" && last().body.publishAt === "2027-01-01T09:00:00.000Z", "scheduling sends the publish date with the status");
  A(`Admin.placeLecture('trk-new1', '${sid}', 2)`); await tick();
  ok(last().m === "PUT" && last().url === `/api/admin/series/${sid}/lectures/trk-new1` && last().body.position === 2, "add / move in a series -> PUT series/<id>/lectures/<lecture> {position}");
  A(`Admin.unplaceLecture('trk-new1', '${sid}')`); await tick();
  ok(last().m === "DELETE" && last().url === `/api/admin/series/${sid}/lectures/trk-new1`, "remove from a series -> DELETE series/<id>/lectures/<lecture>");
  const tdone = A("Admin.remove('track', ['trk-new1']).map((t) => t.tid)"); await tick();
  ok(last().m === "DELETE" && last().url === "/api/admin/lectures/trk-new1", "lecture to trash -> DELETE");
  A(`Admin.restore('${tdone[0]}')`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/lectures/trk-new1/restore", "lecture restore -> POST .../restore");

  // books, a series' books, a lecture's pages in a book
  const bk = A("BOOKS[0].id");
  A(`Admin.patch('book', '${bk}', { title: 'Kitab', pages: 9, fileSize: 5, file: 'idb:${bk}', cover: 'data:image/png;base64,AA', coverMode: 'custom' })`); await tick();
  ok(last().m === "PATCH" && last().url === `/api/admin/books/${bk}` && JSON.stringify(last().body) === JSON.stringify({ title: "Kitab" }), "book edit -> PATCH; a PDF or image that only exists on this device is not sent (nor its size and pages)");
  A(`Admin.create('book', { id: 'book-new1', slug: 'new', title: 'New', sheikhId: '${sh0}', pages: 3, file: 'idb:book-new1', status: 'Draft', readers: 0 })`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/books" && last().body.slug === "new" && last().body.file === undefined && last().body.readers === undefined, "book create -> POST");
  const n1 = reqs.length;
  A(`Admin.setSeriesBooks('${sid}', ['book-new1'])`); await tick(40);
  ok(reqs.slice(n1).some((r) => r.m === "PUT" && r.url === `/api/admin/series/${sid}/books/book-new1`), "attach a book to a series -> PUT series/<id>/books/<book>");
  A(`Admin.setSeriesBooks('${sid}', [])`); await tick();
  ok(last().m === "DELETE" && last().url === `/api/admin/series/${sid}/books/book-new1`, "detach -> DELETE series/<id>/books/<book>");
  A(`Admin.linkLecture('${tid}', { bookId: '${bk}', from: 2, to: 4, sync: [{ t: 0, page: 2 }] })`); await tick();
  ok(last().m === "PATCH" && last().url === `/api/admin/lectures/${tid}` && last().body.bookRef.from === 2 && last().body.syncPoints.length === 1, "link a lecture to book pages -> PATCH bookRef + syncPoints");
  const n2 = reqs.length; A(`Admin.linkLecture('${tid}', { bookId: '${bk}', from: 2, to: 4, sync: [{ t: 0, page: 2 }] })`); await tick();
  ok(reqs.length === n2, "saving an unchanged link sends nothing");
  A(`Admin.linkLecture('${tid}', null)`); await tick();
  ok(last().body.bookRef === null && last().body.syncPoints === null, "unlink -> bookRef null");

  // topics: ONE request for a rename (the server rewrites the topic text on sheikhs, series, lectures and books in one transaction)
  const gid = A("GENRES[0].id"), gname = A("GENRES[0].name"), gcol = A("GENRES[0].color");
  const usedBy = (n) => A(`ARTISTS.filter((x) => x.genre === ${JSON.stringify(n)}).length + ALBUMS.filter((x) => x.genre === ${JSON.stringify(n)}).length + TRACKS.filter((x) => x.genre === ${JSON.stringify(n)}).length + BOOKS.filter((x) => x.topic === ${JSON.stringify(n)}).length`);
  const before = usedBy(gname), g0 = reqs.length;
  ok(before > 3, `test data: the first topic is used by ${before} items (a per-item sync would send that many requests)`);
  A(`Admin.renameTopicOnScreen(${JSON.stringify(gname)}, 'Islamic Law'); Admin.patch('genre', '${gid}', { name: 'Islamic Law', slug: '${gid}', color: '${gcol}' })`); await tick(40);
  const sent = reqs.slice(g0);
  ok(sent.length === 1 && sent[0].m === "PATCH" && sent[0].url === `/api/admin/topics/${gid}`, `topic rename -> exactly ONE request (PATCH /api/admin/topics/<id>), not ${before + 1}`);
  ok(JSON.stringify(sent[0].body) === JSON.stringify({ name: "Islamic Law", color: gcol }), "topic: only name and colour are sent (the address never changes)");
  ok(usedBy(gname) === 0 && usedBy("Islamic Law") === before, "topic rename: every item on screen shows the new name at once");
  ok(A("AdminSync.pending()") === 0, "topic rename: nothing left in the queue");
  A(`Admin.create('genre', { id: 'new-topic', slug: 'new-topic', name: 'New Topic', color: '#1D5FA8', status: 'Published' })`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/topics" && JSON.stringify(last().body) === JSON.stringify({ id: "new-topic", name: "New Topic", color: "#1D5FA8" }), "topic create -> POST with the permanent address as id");
  const gdone = A("Admin.remove('genre', ['new-topic']).map((t) => t.tid)"); await tick();
  ok(last().m === "DELETE" && last().url === "/api/admin/topics/new-topic", "topic to trash -> DELETE");
  A(`Admin.restore('${gdone[0]}')`); await tick();
  ok(last().m === "POST" && last().url === "/api/admin/topics/new-topic/restore", "topic restore -> POST .../restore");

  // a change made while the create is still on its way must not be lost with it
  const s0 = reqs.length;
  A(`Admin.create('track', { id: 'trk-race', title: 'Race', artistId: '${sh0}', status: 'Draft' }); Admin.setStatus('track', ['trk-race'], 'Published')`); await tick(40);
  ok(reqs.slice(s0).map((r) => r.m).join() === "POST,PATCH" && last().body.status === "Published" && A("AdminSync.pending()") === 0, "publish pressed while the create is in flight is sent after it");

  // 2) offline: queued, kept, retried, merged
  mode = "offline"; const m1 = reqs.length;
  A(`Admin.patch('artist', '${id}', { city: 'Mbale' })`); await tick();
  A(`Admin.patch('artist', '${id}', { bio: 'Hello' })`); await tick();
  ok(A("AdminSync.pending()") === 1 && JSON.parse(b.store["us_admin_pending"])[0].body.city === "Mbale" && JSON.parse(b.store["us_admin_pending"])[0].body.bio === "Hello", "server unreachable: changes are queued, two edits of one row merge into one");
  ok(reqs.length - m1 >= 1 && A(`ARTISTS.find((x) => x.id === '${id}').city`) === "Mbale", "the screen keeps the edit while it waits");
  const g = reqs.length; await A("AdminSync.pull()");
  ok(!reqs.slice(g).some((r) => r.m === "GET"), "pull never overwrites the screen while changes are still waiting");
  mode = "ok"; await A("AdminSync.flush()"); await tick();
  ok(A("AdminSync.pending()") === 0 && last().m === "PATCH" && last().body.city === "Mbale", "back online: the queue is sent and cleared");

  // 3) the server says no: person is told, queue drops it, list is pulled again
  mode = "403"; serverList = [{ id, name: "Server Name", city: "Kampala", country: "Uganda", status: "Published", verified: false, deleted: false }];
  A(`Admin.patch('artist', '${id}', { name: 'Hacked' })`); await tick(40);
  ok(A("AdminSync.pending()") === 0, "refused change is not retried forever");
  ok(A(`ARTISTS.find((x) => x.id === '${id}').name`) === "Server Name", "after a refusal the screen shows what the server really has");

  // 4) duplicate id on create: the phantom local row is removed
  mode = "409"; serverList = [];
  A(`Admin.create('artist', { id: 'dup', name: 'Dup', status: 'Draft' })`); await tick(40);
  ok(!A("ARTISTS.some((x) => x.id === 'dup')") && A("AdminSync.pending()") === 0, "refused create (409): local row removed");

  // 5) pull: server rows replace local ones, new rows appear, deleted ones are hidden, stale overlays are cleared
  mode = "ok";
  serverList = [{ id, name: "From Server", bio: "B", city: "Jinja", country: "Uganda", status: "Published", verified: true, followers: "10", listeners: "20", genre: "Fiqh", deleted: false },
    { id: "other-sheikh", name: "Other Sheikh", city: "Arua", status: "Draft", deleted: false },
    { id: A("ARTISTS[1].id"), name: "Gone", status: "Published", deleted: true }];
  A(`Admin.patch('artist', '${id}', { name: 'stale local' }, { sync: false })`);
  A("AdminSync.pull()"); await tick(40);
  ok(A(`ARTISTS.find((x) => x.id === '${id}').name`) === "From Server" && A(`ARTISTS.find((x) => x.id === '${id}').city`) === "Jinja", "pull: server values win");
  ok(A("ARTISTS.find((x) => x.id === 'other-sheikh').name") === "Other Sheikh" && A("ARTISTS.find((x) => x.id === 'other-sheikh').followers") === "0", "pull: sheikh created elsewhere appears (with defaults)");
  ok(A(`ARTISTS.find((x) => x.id === ARTISTS[1].id)._del`) === true && A("Admin.visible('artist').every((x) => x.name !== 'Gone')"), "pull: sheikh deleted on the server is hidden");
  ok(!(JSON.parse(b.store["us_admin_db"]).ent.artist[id] || {}).name, "pull: stale local overlay of a synced field is cleared");
  ok(A(`ARTISTS.find((x) => x.id === '${id}').featured`) === true, "pull: browser-only fields (featured) are kept");

  // 5b) series pull: server rows win, new ones appear with the sheikh's name, lecture list + featured stay local, deleted hidden
  const own = A("ALBUMS[1].id"), gone = A("ALBUMS[2].id"), keepTracks = A("ALBUMS[1].tracks.length");
  A("ARTISTS.find((x) => x.id === 'other-sheikh') || 1");
  seriesList = [{ id: own, title: "Server Title", artistId: "other-sheikh", type: "Compilation", genre: "Fiqh", year: 2019, status: "Draft", deleted: false },
    { id: "alb-777", title: "Made Elsewhere", artistId: "other-sheikh", status: "Published", deleted: false },
    { id: gone, title: "Gone", artistId: "other-sheikh", status: "Published", deleted: true }];
  A("AdminSync.pull()"); await tick(40);
  ok(A(`ALBUMS.find((x) => x.id === '${own}').title`) === "Server Title" && A(`ALBUMS.find((x) => x.id === '${own}').artist`) === "Other Sheikh", "series pull: server values win and the sheikh's name follows artistId");
  ok(A(`ALBUMS.find((x) => x.id === '${own}').tracks.length`) === keepTracks, "series pull: without trackIds the lecture list is left alone");
  ok(A("ALBUMS.find((x) => x.id === 'alb-777').title") === "Made Elsewhere" && Array.isArray(A("ALBUMS.find((x) => x.id === 'alb-777').tracks")) && A("ALBUMS.find((x) => x.id === 'alb-777').type") === "Series", "series pull: series created elsewhere appears with safe defaults");
  ok(A(`ALBUMS.find((x) => x.id === '${gone}')._del`) === true, "series pull: series deleted on the server is hidden");

  // 5c) lectures + series lists from the server, and they survive to the next page
  const store2 = signedIn();
  b = browser({ api: "/api/admin", store: store2, fetchImpl: server });
  const B = (e) => b.get(e), al = B("ALBUMS[0].id"), t1 = B("TRACKS[0].id"), t2 = B("TRACKS[1].id"), art = B("ARTISTS[0].id");
  B(`Admin.patch('track', '${t1}', { title: 'stale', seriesId: 'none' }, { sync: false })`);
  mode = "ok"; serverList = [];
  lectureList = [{ id: t1, title: "From Server", artistId: art, genre: "Fiqh", duration: 100, description: "D", status: "Published", plays: 7, deleted: false },
    { id: "trk-other", title: "Made Elsewhere", artistId: art, status: "Scheduled", publishAt: "2099-01-01T00:00:00Z", deleted: false },
    { id: t2, title: "Gone", artistId: art, status: "Published", deleted: true }];
  seriesList = [{ id: al, title: "S", artistId: art, status: "Published", deleted: false, trackIds: ["trk-other", t1] }];
  await B("AdminSync.pull()"); await tick(40);
  const order = () => b.get(`ALBUMS.find((x) => x.id === '${al}').tracks.map((t) => t.id).join()`);
  ok(B(`TRACKS.find((x) => x.id === '${t1}').title`) === "From Server" && B(`TRACKS.find((x) => x.id === '${t1}').plays`) === 7, "lecture pull: server values win");
  ok(order() === `trk-other,${t1}`, "series pull: lecture list and order come from the server");
  b = browser({ api: "/api/admin", store: store2, fetchImpl: server });           // next page load, before any pull
  ok(b.get(`TRACKS.find((x) => x.id === '${t1}').title`) === "From Server" && order() === `trk-other,${t1}`, "next page starts from the server's copy (lectures and series order)");
  ok(b.get("TRACKS.find((x) => x.id === 'trk-other').title") === "Made Elsewhere" && b.get("Admin.lectureMeta('trk-other').publishAt") === "2099-01-01T00:00:00Z", "lecture made elsewhere is there for the editor, with its schedule");
  ok(b.get(`TRACKS.find((x) => x.id === '${t2}')._del`) === true, "lecture deleted on the server stays hidden");

  // 5d) books from the server survive to the next page; a PDF chosen here is not forgotten
  const store3 = signedIn();
  b = browser({ api: "/api/admin", store: store3, fetchImpl: server });
  const bid = b.get("BOOKS[0].id"), ser = b.get("ALBUMS[0].id"), lec = b.get("TRACKS[0].id");
  b.get(`Admin.create('book', { id: 'book-mine', slug: 'm', title: 'Mine', pages: 7, fileSize: 70, file: 'idb:book-mine', status: 'Draft' }, null)`); await tick();
  b.get(`BookAdminStore.get().links['${lec}'] = { bookId: 'old', from: 1, to: 1 }; BookAdminStore.save()`);
  lectureList = [{ id: lec, title: "L", artistId: art, status: "Published", deleted: false, bookRef: { bookId: bid, from: 5, to: 6 }, syncPoints: null }];
  bookList = [{ id: bid, title: "Server Book", file: "books/x.pdf", pages: 40, cover: "img/c.jpg", status: "Published", deleted: false },
    { id: "book-mine", title: "Mine (server)", file: null, pages: null, fileSize: null, status: "Draft", deleted: false }];
  seriesList = [{ id: ser, title: "S", artistId: art, status: "Published", deleted: false, trackIds: [lec], bookIds: [bid] }];
  await b.get("AdminSync.pull()"); await tick(40);
  b = browser({ api: "/api/admin", store: store3, fetchImpl: server });
  ok(b.get(`bookById('${bid}').title`) === "Server Book" && b.get(`bookById('${bid}').cover`).startsWith("https://localhost/") && b.get(`ALBUMS.find((x) => x.id === '${ser}').bookIds.join()`) === bid, "next page: server books, resolved paths and series books");
  ok(b.get(`TRACKS.find((x) => x.id === '${lec}').bookRef.from`) === 5, "next page: the server's book link wins over an old browser one");
  ok(b.get("bookById('book-mine').file") === "idb:book-mine" && b.get("bookById('book-mine').pages") === 7 && b.get("bookById('book-mine').title") === "Mine (server)", "a PDF chosen on this device keeps its file and page count");
  lectureList = []; bookList = []; seriesList = [];

  // 5e) a refused create takes its follow-up requests with it; an expired session keeps the change
  mode = "offline";
  b.get(`Admin.create('track', { id: 'trk-bad', title: 'Bad', artistId: '${art}', status: 'Draft' })`); await tick();
  b.get(`Admin.placeLecture('trk-bad', '${al}', 0)`); await tick();
  mode = "409"; const r0 = reqs.length; await b.get("AdminSync.flush()"); await tick(40);
  ok(reqs.slice(r0).filter((r) => r.m !== "GET").length === 1 && b.get("AdminSync.pending()") === 0 && !b.get("TRACKS.some((x) => x.id === 'trk-bad')"), "refused lecture create: its queued series placement is dropped too");
  const expired = browser({ api: "/api/admin", store: signedIn(), fetchImpl: () => res(401, {}) });
  expired.get(`Admin.patch('track', TRACKS[0].id, { title: 'Keep me' })`); await tick(40);
  ok(expired.get("AdminSync.pending()") === 1, "session expired: the change is kept for after the next sign-in");

  // 5f) topics from the server: renamed / created elsewhere / deleted elsewhere; a refused rename goes back to the server's text
  mode = "ok"; serverList = []; seriesList = []; lectureList = []; bookList = [];
  b = browser({ api: "/api/admin", store: signedIn(), fetchImpl: server });
  const C = (e) => b.get(e), tg = C("GENRES[0].id"), tn = C("GENRES[0].name"), tg2 = C("GENRES[1].id");
  topicList = [{ id: tg, slug: tg, name: "Renamed Elsewhere", color: "#222222", deleted: false }, { id: "from-server", slug: "from-server", name: "From Server", color: "#333333", deleted: false }, { id: tg2, slug: tg2, name: "Gone", color: "#444444", deleted: true }];
  C(`Admin.patch('genre', '${tg}', { name: 'stale local' }, { sync: false })`);
  await C("AdminSync.pull()"); await tick(40);
  ok(C(`GENRES.find((x) => x.id === '${tg}').name`) === "Renamed Elsewhere" && C(`GENRES.find((x) => x.id === '${tg}').color`) === "#222222", "topic pull: server name and colour win over a stale local copy");
  ok(C("GENRES.find((x) => x.id === 'from-server').slug") === "from-server" && C("GENRES.find((x) => x.id === 'from-server').name") === "From Server", "topic pull: a topic created elsewhere appears, with its address");
  ok(C(`GENRES.find((x) => x.id === '${tg2}')._del`) === true && C("Admin.visible('genre').every((x) => x.name !== 'Gone')"), "topic pull: a topic deleted on the server is hidden");
  ok(!(JSON.parse(b.store["us_admin_db"]).ent.genre[tg] || {}).name, "topic pull: stale local overlay is cleared");

  b = browser({ api: "/api/admin", store: signedIn(), fetchImpl: server });
  const D = (e) => b.get(e), rg = D("GENRES[0].id"), rn = D("GENRES[0].name"), holder = D("ARTISTS[0].id"); D("ARTISTS[0].genre = GENRES[0].name");
  mode = "409"; topicList = [{ id: rg, slug: rg, name: rn, color: "#0E7F5C", deleted: false }];
  serverList = [{ id: holder, name: "Holder", status: "Published", genre: rn, deleted: false }];
  D(`Admin.renameTopicOnScreen(${JSON.stringify(rn)}, 'Taken Name'); Admin.patch('genre', '${rg}', { name: 'Taken Name', color: '#0E7F5C' })`); await tick(60);
  ok(D(`GENRES.find((x) => x.id === '${rg}').name`) === rn && D(`ARTISTS.find((x) => x.id === '${holder}').genre`) === rn && D("AdminSync.pending()") === 0, "refused topic rename (name taken): topic and sheikh go back to the server's text, nothing stays queued");
  mode = "ok"; topicList = []; serverList = [];

  // prototype mode never syncs topics
  const proto = browser({ api: null, fetchImpl: () => { throw new Error("no network expected"); } });
  ok(proto.get("AdminSync.synced('genre')") === false && proto.get("AdminSync.synced('album')") === false, "no server: topics are not synced (page keeps its old per-item rename)");

  // 6) export
  mode = "ok"; let msg = await A("AdminSync.exportCatalog()").catch((e) => "ERR " + e.message);
  ok(last().m === "POST" && last().url === "/api/admin/export", "Publish catalog -> POST /api/admin/export");

  console.log(fails ? `\n${fails} FAILED` : "\nall passed");
  process.exit(fails ? 1 : 0);
})();
