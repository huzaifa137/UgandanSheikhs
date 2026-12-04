/* Run: node tools/test-admin-auth.js   (no dependencies). Loads the REAL data.js + admin-core.js in a fake browser
   and checks the sign-in: demo accounts without the server, real server sign-in with it. */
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

(async () => {
  // 1) no server: there are no demo accounts any more (Step 4c-3c)
  let b = browser({ api: null, fetchImpl: () => { throw new Error("no network expected"); } });
  ok(b.get("AdminAuth.staff().length") === 0 && b.get("AdminAuth.login('stf-1')") === false && b.get("AdminAuth.me()") === null, "no server: no demo staff, the old demo id cannot sign in, nobody is signed in");
  ok(b.get("AdminAuth.canPage('dashboard')") === false && b.get("AdminAuth.can('content.edit')") === false, "no server: a missing session gets no page and no permission");
  let threw = false; try { await b.get("AdminAuth.serverLogin('a@b.c','x')"); } catch (e) { threw = true; }
  ok(threw, "no server: serverLogin refuses");

  // 2) server mode: real login
  b = browser({ api: "/api/admin/", fetchImpl: (url, o) => (o.method === "POST" && url.endsWith("/login") ? (JSON.parse(o.body).password === "right-password" ? res(200, user) : res(422, { message: "x" })) : res(401, {})) });
  ok(b.get("AdminAuth.staff().length") === 0 && b.get("AdminAuth.me()") === null, "server mode: demo staff are gone, nobody signed in");
  const u = await b.get("AdminAuth.serverLogin('h@example.com','right-password')");
  ok(u.id === "usr-1" && b.get("AdminAuth.me().name") === "Huzaifa" && b.get("AdminAuth.role()") === "super_admin" && b.get("AdminAuth.can('content.edit')"), "right password: signed in as the server account with its role");
  const post = b.calls.find((c) => c.startsWith("POST"));
  ok(b.calls[0] === "GET /api/admin/me" && post === "POST /api/admin/login", "asks /me first (CSRF cookie), then posts the login");
  ok(b.store["us_admin_server_user"] && JSON.parse(b.store["us_admin_session"]).staffId === "usr-1", "account and session remembered locally");

  b = browser({ api: "/api/admin", fetchImpl: (url, o) => (o.method === "POST" ? res(422, { message: "x" }) : res(401, {})) });
  let msg = ""; try { await b.get("AdminAuth.serverLogin('h@example.com','nope')"); } catch (e) { msg = e.message; }
  ok(msg === "Wrong email or password." && b.get("AdminAuth.me()") === null, "wrong password: clear message, not signed in");
  b = browser({ api: "/api/admin", fetchImpl: () => Promise.reject(new Error("offline")) });
  msg = ""; try { await b.get("AdminAuth.serverLogin('h@example.com','x')"); } catch (e) { msg = e.message; }
  ok(/Can't reach the server/.test(msg), "server down: friendly message");
  b = browser({ api: "/api/admin", fetchImpl: (url, o) => (o.method === "POST" ? res(429, {}) : res(401, {})) });
  msg = ""; try { await b.get("AdminAuth.serverLogin('h@example.com','x')"); } catch (e) { msg = e.message; }
  ok(/Too many attempts/.test(msg), "rate limit: friendly message");

  // 2b) old prototype data in this browser is dropped at sign-in
  b = browser({ api: "/api/admin", store: { us_admin_db: JSON.stringify({ v: 2, staff: [{ id: "stf-1" }], settings: { security: { timeoutMin: 5 } }, audit: [] }) }, fetchImpl: (url, o) => res(200, user) });
  await b.get("AdminAuth.serverLogin('h@example.com','right-password')");
  const kept = JSON.parse(b.store.us_admin_db || "{}");
  ok(!("staff" in kept) && (!kept.settings || !Object.keys(kept.settings).length), "sign-in removes the old demo staff and settings stored in this browser");

  // 2c) the demo pieces really are gone from the pages
  const read = (f) => fs.readFileSync(path.join(__dirname, "..", f), "utf8");
  ok(!/Preview as another role|data-admin-switch/.test(read("artistcamp/js/shell.js")), "no 'preview as another role' menu");
  ok(!/id="roles"|role-card|Pick a demo account/.test(read("artistcamp/admin/login.html")), "login page has no demo account list");
  ok(!/seedStaff|stf-1/.test(read("artistcamp/js/admin-core.js")), "admin-core.js has no demo staff");
  ok(!/d-reset|d-export|Reset the admin to the demo data/.test(read("artistcamp/admin/settings.html")), "settings page has no browser backup/reset of demo data");
  ok(/rm -rf artistcamp\/admin artistcamp\/js\/admin-core\.js/.test(read(".github/workflows/android.yml")), "CI removes the admin console before building the APK");

  // 3) logout and expired server session
  b = browser({ api: "/api/admin", fetchImpl: (url, o) => (o.method === "POST" && url.endsWith("/login") ? res(200, user) : res(200, user)) });
  await b.get("AdminAuth.serverLogin('h@example.com','right-password')");
  b.get("AdminAuth.logout()");
  ok(b.get("AdminAuth.me()") === null && !b.store["us_admin_server_user"] && b.calls.includes("POST /api/admin/logout"), "logout clears the local session and tells the server");
  b = browser({ api: "/api/admin", store: { us_admin_server_user: JSON.stringify(user), us_admin_session: JSON.stringify({ staffId: "usr-1", at: Date.now(), last: Date.now() }) }, fetchImpl: (url, o) => res(401, {}) });
  ok(b.get("AdminCore.boot('dashboard')") === true, "page opens from the local session (works offline)");
  await new Promise((r) => setTimeout(r, 20));
  ok(b.calls.includes("replace:login.html?expired=1") && b.get("AdminAuth.me()") === null, "server says 401 -> signed out and sent to login");

  console.log(fails ? `\n${fails} FAILED` : "\nall passed");
  process.exit(fails ? 1 : 0);
})();
