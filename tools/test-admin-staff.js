/* Run: node tools/test-admin-staff.js   (no dependencies). Loads the REAL data.js + admin-core.js in a fake browser and checks
   Step 4c-3 (staff): the Staff & roles page talks to /api/admin/staff, shows the server's refusals, and never keeps a temporary password. */
const fs = require("fs"), vm = require("vm"), path = require("path");
const js = (f) => fs.readFileSync(path.join(__dirname, "..", "artistcamp", "js", f), "utf8");
let fails = 0;
const ok = (c, m) => { console.log((c ? "PASS " : "FAIL ") + m); if (!c) fails++; };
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


const me = { id: "usr-1", name: "Huzaifa", email: "h@example.com", role: "super_admin", status: "Active", sheikhId: null };
const signedIn = () => ({ us_admin_server_user: JSON.stringify(me), us_admin_session: JSON.stringify({ staffId: "usr-1", at: Date.now(), last: Date.now() }) });
const reqs = []; let mode = "ok";
const server = (url, o) => {
  const m = o.method || "GET"; reqs.push({ m, url, body: o.body ? JSON.parse(o.body) : null });
  if (mode === "offline") return Promise.reject(new Error("offline"));
  if (mode === "401") return res(401, {});
  if (mode === "409") return res(409, { message: "There must be at least one active super admin." });
  if (mode === "422") return res(422, { message: "The given data was invalid.", errors: { email: ["The email has already been taken."] } });
  if (m === "GET") return res(200, { staff: [me, { id: "usr-2", name: "Yusuf", email: "y@example.com", role: "editor", status: "Active", sheikhId: null }] });
  if (m === "POST" && /\/staff$/.test(url)) return res(201, { id: "usr-3", name: "New", email: "n@example.com", role: "moderator", status: "Active", sheikhId: null, tempPassword: "Abcd1234efgh56" });
  if (m === "POST" && /\/staff\/usr-2\/password$/.test(url)) return res(200, { ok: true, tempPassword: "Zzzz9999yyyy88" });
  if (m === "PATCH") return res(200, { id: "usr-2", name: "Yusuf K", email: "y@example.com", role: "moderator", status: "Active", sheikhId: null });
  return res(200, { ok: true });
};
const last = () => reqs[reqs.length - 1];

(async () => {
  let b = browser({ api: null, fetchImpl: () => { throw new Error("no network expected"); } });
  ok(b.get("AdminAuth.staff().length") === 0 && b.get("StaffApi.list") === null && b.calls.length === 0, "no server: no demo staff list and nothing is requested");

  b = browser({ api: "/api/admin", store: signedIn(), fetchImpl: server });
  const A = (e) => b.get(e);
  ok(A("AdminAuth.staff().length") === 1 && A("AdminAuth.me().id") === "usr-1", "before loading: only the signed-in account is known");
  let r = await A("StaffApi.load()");
  ok(last().m === "GET" && last().url === "/api/admin/staff" && r.ok && A("AdminAuth.staff().length") === 2, "load -> GET /api/admin/staff; the page now sees the server's list");
  ok(A("AdminAuth.me().id") === "usr-1" && A("AdminAuth.role()") === "super_admin", "the signed-in person is still recognised after the list loads");

  r = await A("StaffApi.create({ name: 'New', email: 'n@example.com', role: 'moderator', sheikhId: null })");
  ok(last().m === "POST" && last().url === "/api/admin/staff" && last().body.role === "moderator" && r.data.tempPassword === "Abcd1234efgh56", "create -> POST /staff; the temporary password reaches the caller once");
  ok(A("AdminAuth.staff().length") === 3 && !JSON.stringify(A("StaffApi.list")).includes("Abcd1234"), "the temporary password is NOT kept in the list or in storage");
  ok(!JSON.stringify(b.store).includes("Abcd1234"), "nothing with the password is written to localStorage");

  r = await A("StaffApi.update('usr-2', { role: 'moderator', status: 'Active' })");
  ok(last().m === "PATCH" && last().url === "/api/admin/staff/usr-2" && A("AdminAuth.staff().find((x) => x.id === 'usr-2').role") === "moderator", "edit -> PATCH /staff/<id>; the list shows the server's answer");
  r = await A("StaffApi.resetPassword('usr-2')");
  ok(last().m === "POST" && last().url === "/api/admin/staff/usr-2/password" && r.data.tempPassword === "Zzzz9999yyyy88", "reset password -> POST /staff/<id>/password");
  r = await A("StaffApi.changePassword('old-password', 'a-new-password')");
  ok(last().m === "POST" && last().url === "/api/admin/password" && last().body.current === "old-password" && last().body.password === "a-new-password", "change my password -> POST /password {current, password}");
  r = await A("StaffApi.remove('usr-3')");
  ok(last().m === "DELETE" && last().url === "/api/admin/staff/usr-3" && A("AdminAuth.staff().length") === 2, "remove -> DELETE /staff/<id>");

  mode = "409"; const n = A("AdminAuth.staff().length");
  r = await A("StaffApi.update('usr-1', { status: 'Disabled' })");
  ok(!r.ok && r.message === "There must be at least one active super admin." && A("AdminAuth.staff().length") === n && A("AdminAuth.staff().find((x) => x.id === 'usr-1').status") === "Active", "refused: the server's message is returned and the list is unchanged");
  mode = "422"; r = await A("StaffApi.create({ name: 'Dup', email: 'y@example.com', role: 'editor' })");
  ok(!r.ok && r.message === "The given data was invalid.", "validation error: the message is returned");
  mode = "offline"; r = await A("StaffApi.remove('usr-2')");
  ok(!r.ok && /reach the server/.test(r.message) && A("AdminAuth.staff().length") === n, "server unreachable: a clear message, nothing removed from the screen");
  mode = "401"; r = await A("StaffApi.load()");
  ok(!r.ok && b.calls.some((c) => c.startsWith("replace:login.html")), "session expired: sent back to sign in");

  console.log(fails ? `\n${fails} FAILED` : "\nall passed");
  process.exit(fails ? 1 : 0);
})();
