/* Run: node tools/test-admin-staff.js   (no dependencies). Loads the REAL data.js + admin-core.js in a fake browser and checks
   Step 4c-3b: the audit log and the settings live on the server (queued + de-duplicated audit pushes, never under someone else's name; settings load/save/refusals). */
const fs = require("fs"), vm = require("vm"), path = require("path");
const js = (f) => fs.readFileSync(path.join(__dirname, "..", "artistcamp", "js", f), "utf8");
let fails = 0;
const ok = (c, m) => { console.log((c ? "PASS " : "FAIL ") + m); if (!c) fails++; };
function browser({ api, fetchImpl, store = {} }) {
  const calls = [], win = {}, events = [];
  const noop = () => {};
  const el = () => new Proxy(function () {}, { get: (t, k) => (k === "style" || k === "dataset" || k === "classList" ? new Proxy({}, { get: () => noop }) : noop), apply: () => el() });
  const ctx = vm.createContext(Object.assign(win, {
    window: win, console, URL, Object, Array, JSON, Date, Math, Error, Promise, Set, Map, RegExp, Number, String, parseInt, isNaN, setTimeout, setInterval: noop, clearTimeout: noop,
    localStorage: { getItem: (k) => (k in store ? store[k] : null), setItem: (k, v) => { store[k] = String(v); }, removeItem: (k) => { delete store[k]; } },
    document: { dispatchEvent: (e) => { events.push(e.type); }, currentScript: { src: "https://localhost/js/data.js" }, addEventListener: noop, readyState: "loading", cookie: "XSRF-TOKEN=tok%3D123", getElementById: () => null, querySelector: () => null, querySelectorAll: () => [], createElement: el, body: el(), documentElement: el() },
    indexedDB: {}, navigator: {}, location: { protocol: "https:", pathname: "/admin/login.html", replace: (u) => calls.push("replace:" + u) },
    fetch: (url, opt) => { calls.push(`${(opt && opt.method) || "GET"} ${url}`); return fetchImpl(url, opt || {}); },
    CustomEvent: function (t) { this.type = t; }, addEventListener: noop, matchMedia: () => ({ matches: false, addEventListener: noop }),
  }));
  if (api) win.US_ADMIN_API = api;
  vm.runInContext(js("catalog.boot.js"), ctx);
  vm.runInContext(js("data.js"), ctx);
  vm.runInContext(js("admin-core.js"), ctx);
  return { ctx, store, calls, events, get: (e) => vm.runInContext(e, ctx) };
}

const res = (status, body) => Promise.resolve({ status, ok: status >= 200 && status < 300, json: () => Promise.resolve(body) });
const me = { id: "usr-1", name: "Huzaifa", email: "h@example.com", role: "super_admin", status: "Active", sheikhId: null };
const signedIn = (extra = {}) => Object.assign({ us_admin_server_user: JSON.stringify(me), us_admin_session: JSON.stringify({ staffId: "usr-1", at: Date.now(), last: Date.now() }) }, extra);
let reqs = [], mode = "ok";
const SRV_SETTINGS = { security: { timeoutMin: 99, trashDays: 7, confirmDestructive: true, minPassword: 12 }, uploads: { maxAudioMB: 300, maxPdfMB: 60, maxImageMB: 5, audioFormats: ["mp3"], requireReview: false } };
const server = (url, o) => {
  const m = o.method || "GET"; reqs.push({ m, url, body: o.body ? JSON.parse(o.body) : null });
  if (mode === "offline") return Promise.reject(new Error("offline"));
  if (mode === "401") return res(401, {});
  if (mode === "403") return res(403, { message: "Only super admins can change settings." });
  if (mode === "422") return res(422, { message: "The password length must be a whole number from 8 to 64." });
  if (mode === "500") return res(500, {});
  if (m === "GET" && /\/settings$/.test(url)) return res(200, { settings: SRV_SETTINGS });
  if (m === "GET" && /\/audit$/.test(url)) return res(200, { audit: [{ id: "aud-old", at: "2026-12-04T08:00:00Z", by: "Huzaifa", role: "super_admin", action: "Created", kind: "artist", itemId: "x", label: "Sh", detail: "", undo: null }, { id: "srv-5", at: "2026-12-04T07:00:00Z", by: "Yusuf", role: "editor", action: "Edited", kind: "album", itemId: "y", label: "S", detail: "", undo: null }] });
  if (m === "POST" && /\/audit$/.test(url)) return res(200, { ok: true });
  if (m === "PUT" && /\/settings\//.test(url)) return res(200, { [url.split("/").pop()]: Object.assign({ timeoutMin: 30, trashDays: 30, confirmDestructive: true, minPassword: 10 }, JSON.parse(o.body)) });
  return res(200, { ok: true });
};
const auditCalls = () => reqs.filter((r) => r.m === "POST" && /\/audit$/.test(r.url));
const tick = () => new Promise((r) => setImmediate(r));
// wait until the audit/sync work started by the last action is finished (no timers: the fake server answers in microtasks)
const settle = async (b) => { for (let i = 0; i < 30; i++) { await tick(); if (!b.get("AuditApi._busy")) { await tick(); if (!b.get("AuditApi._busy")) return; } } };

(async () => {
  // ---- no server: everything stays in the browser
  reqs = []; mode = "ok";
  let b = browser({ api: null, fetchImpl: () => { throw new Error("no network expected"); } });
  b.get("Audit.log({ action: 'Created', kind: 'artist', id: 'a1', label: 'Test' })");
  ok(b.get("Audit.list().length") >= 1 && b.calls.length === 0, "no server: Audit.log stays local, nothing is requested");
  ok((await b.get("AdminSettings.save('security', { timeoutMin: 50 })")) === true && b.get("AdminSettings.get().security.timeoutMin") === 50 && b.calls.length === 0, "no server: settings save locally and say true, nothing requested");

  // ---- server mode: audit pushes
  b = browser({ api: "/api/admin", store: signedIn(), fetchImpl: server });
  const A = (e) => b.get(e);
  A("Audit.log({ action: 'Created', kind: 'artist', id: 'a1', label: 'Sheikh One', detail: 'x', undo: { type: 'restore', tid: 't1' } })");
  await settle(b);
  let c = auditCalls();
  ok(c.length === 1 && c[0].url === "/api/admin/audit" && c[0].body.entries.length === 1, "log -> POST /api/admin/audit with the entry");
  const e0 = c[0].body.entries[0];
  ok(e0.action === "Created" && e0.kind === "artist" && e0.itemId === "a1" && e0.label === "Sheikh One" && /^aud-/.test(e0.id), "the entry carries action, kind, item, label and its own id (for de-duplication)");
  ok(!("undo" in e0) && !("by" in e0 && false) && !JSON.stringify(e0).includes("t1"), "the local undo link is not sent");
  ok(A("AuditApi.pending()") === 0, "a stored entry leaves the queue");

  // offline: kept, retried, same id (so the server can de-duplicate)
  mode = "offline"; reqs = [];
  A("Audit.log({ action: 'Edited', kind: 'album', id: 'al1', label: 'Series' })"); await settle(b);
  ok(A("AuditApi.pending()") === 1, "offline: the entry waits in the queue");
  const waitingId = JSON.parse(b.store.us_admin_audit_pending)[0].e.id;
  mode = "ok"; reqs = []; await settle(b); await A("AuditApi.flush()");
  ok(auditCalls().length === 1 && auditCalls()[0].body.entries[0].id === waitingId && A("AuditApi.pending()") === 0, "back online: the same entry (same id) is sent once and the queue empties");

  // server trouble keeps entries; a refused entry is dropped
  mode = "500"; reqs = []; A("Audit.log({ action: 'Edited', kind: 'book', id: 'b1', label: 'B' })"); await settle(b);
  ok(A("AuditApi.pending()") === 1, "server error (500): kept for later");
  mode = "401"; await settle(b); await A("AuditApi.flush()");
  ok(A("AuditApi.pending()") === 1, "signed out (401): kept for later");
  mode = "422"; await settle(b); await A("AuditApi.flush()");
  ok(A("AuditApi.pending()") === 0, "refused (422): dropped, so one bad entry can never block the rest");
  mode = "ok";

  // never under someone else's name
  reqs = []; A("Audit.log({ action: 'Signed in', kind: 'session', label: 'Other', who: { id: 'usr-9', name: 'Other', role: 'editor' } })"); await settle(b);
  ok(auditCalls().length === 0 && A("AuditApi.pending()") === 1, "an entry made by another person is NOT sent while usr-1 is signed in (the server would stamp usr-1)");
  A("Audit.log({ action: 'Trash emptied automatically', kind: 'trash', who: { name: 'System', role: '' } })"); await settle(b);
  ok(auditCalls().length === 0 && A("AuditApi.pending()") === 1, "System entries (no person) are not sent");

  // reading the log
  reqs = []; mode = "ok";
  A("Audit.log({ action: 'Deleted', kind: 'artist', id: 'a9', label: 'Gone', undo: { type: 'restore', tid: 'tid-9' } })");
  const localId = A("Audit.list()[0].id");
  ok((await A("Audit.load()")) === true && reqs.some((r) => r.m === "GET" && r.url === "/api/admin/audit"), "load -> GET /api/admin/audit");
  ok(A("Audit.list().length") === 2 && A("Audit.list()[0].id") === "aud-old", "after load, the list is the server's list");
  b.get("AuditApi.srv.push({ id: '" + localId + "', at: '2026-12-04T09:00:00Z', by: 'Huzaifa', role: 'super_admin', action: 'Deleted', kind: 'artist', itemId: 'a9', label: 'Gone', detail: '', undo: null })");
  ok(A("Audit.list().find((x) => x.id === '" + localId + "').undo.tid") === "tid-9", "this browser's undo link is re-attached to the server's entry");
  mode = "offline"; ok((await A("Audit.load()")) === false && A("Audit.list().length") === 3, "offline: load says false and the last list stays");

  // ---- server mode: settings
  mode = "ok"; reqs = [];
  b = browser({ api: "/api/admin", store: signedIn({ us_admin_db: JSON.stringify({ v: 2, settings: { security: { timeoutMin: 5 } } }) }), fetchImpl: server });
  ok(b.get("AdminSettings.get().security.timeoutMin") === 30, "before the server answers: defaults, never this browser's old values");
  ok((await b.get("AdminSettings.load()")) === true && reqs[0].m === "GET" && reqs[0].url === "/api/admin/settings", "load -> GET /api/admin/settings");
  ok(b.get("AdminSettings.get().security.timeoutMin") === 99 && b.get("AdminSettings.get().security.trashDays") === 7 && b.get("AdminSettings.get().uploads.requireReview") === false && b.get("AdminSettings.get().branding.siteName") === "Ugandan Sheikhs", "get() = the server's values over the defaults");
  ok(b.events.includes("us-admin-settings"), "a change from what this browser had fires 'us-admin-settings' (the settings page repaints)");
  b.events.length = 0; await b.get("AdminSettings.load()");
  ok(!b.events.length, "same values again: no event (so the page does not reload in a loop)");

  reqs = []; let saved = await b.get("AdminSettings.save('security', { timeoutMin: 60, minPassword: 14 })");
  ok(saved === true && reqs[0].m === "PUT" && reqs[0].url === "/api/admin/settings/security" && reqs[0].body.minPassword === 14, "save -> PUT /api/admin/settings/security");
  ok(b.get("AdminSettings.get().security.timeoutMin") === 60 && b.get("AdminSettings.get().uploads.maxAudioMB") === 300, "after save: new value shown, other sections untouched");
  ok(b.get("AdminSettings.get().security.timeoutMin") === 60 && JSON.parse(b.store.us_admin_db).settings.security.timeoutMin === 5, "this browser's old demo settings (timeout 5) are still stored but never used");

  mode = "403"; saved = await b.get("AdminSettings.save('security', { timeoutMin: 1 })");
  ok(saved === false && b.get("AdminSettings.get().security.timeoutMin") === 60, "refused (403): false, and the screen's value is not changed");
  mode = "422"; saved = await b.get("AdminSettings.save('security', { minPassword: 3 })");
  ok(saved === false, "invalid (422): false");
  mode = "offline"; saved = await b.get("AdminSettings.save('security', { timeoutMin: 2 })");
  ok(saved === false && b.get("AdminSettings.get().security.timeoutMin") === 60, "offline: false, nothing pretends to be saved");
  mode = "401"; reqs = []; saved = await b.get("AdminSettings.save('security', { timeoutMin: 2 })");
  ok(saved === false && b.calls.some((x) => x.startsWith("replace:login.html?expired=1")), "expired session: back to sign-in");

  mode = "ok"; reqs = []; b = browser({ api: "/api/admin", store: signedIn(), fetchImpl: server });
  b.get("AdminSettings.set('moderation', { autoHideAfter: 3 })"); await settle(b);
  ok(reqs.some((r) => r.m === "PUT" && r.url === "/api/admin/settings/moderation") && !(JSON.parse(b.store.us_admin_db || "{}").settings), "AdminSettings.set (used by the Moderation page) also goes to the server, not to the browser copy");

  // ---- sign-out sends the person's audit entries BEFORE ending the session
  reqs = []; b = browser({ api: "/api/admin", store: signedIn(), fetchImpl: server });
  b.get("AdminAuth.logout()"); await settle(b);
  const order = reqs.map((r) => r.m + " " + r.url);
  ok(order.indexOf("POST /api/admin/audit") >= 0 && order.indexOf("POST /api/admin/audit") < order.indexOf("POST /api/admin/logout"), "sign-out: audit entries first, then POST /logout");

  console.log(fails ? `\n${fails} FAILED` : "\nAll good"); process.exit(fails ? 1 : 0);
})();
