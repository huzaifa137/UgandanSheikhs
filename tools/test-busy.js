/* Step 4c-4: loading buttons (js/busy.js), the splash timing, screen transitions CSS, and that every page has the pieces.
   Needs jsdom (not part of the app): `npm i jsdom --no-save` once, then `node tools/test-busy.js`. */
const fs = require("fs"), path = require("path");
let JSDOM; try { ({ JSDOM } = require("jsdom")); } catch { console.log("SKIP: run `npm i jsdom --no-save` first"); process.exit(0); }
const root = path.join(__dirname, "..", "artistcamp");
const read = (f) => fs.readFileSync(path.join(root, f), "utf8");
let fails = 0; const ok = (c, m) => { console.log((c ? "PASS " : "FAIL ") + m); if (!c) fails++; };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const page = (html = "<body></body>") => { const d = new JSDOM(html, { pretendToBeVisual: true, runScripts: "outside-only", url: "https://app.test/" }); d.window.eval(read("js/busy.js")); d.window.Busy.minMs = 0; return d.window; };
const mkBtn = (w, attrs = {}, label = "Save") => { const b = w.document.createElement("button"); b.textContent = label; for (const k in attrs) b.setAttribute(k, attrs[k]); w.document.body.appendChild(b); return b; };
const deferred = () => { let res, rej; const p = new Promise((a, b) => { res = a; rej = b; }); return { p, res, rej }; };

(async () => {
  // ---- manual on/off
  let w = page(); let b = mkBtn(w);
  w.Busy.on(b, "Saving…");
  ok(b.disabled && b.classList.contains("is-busy") && b.getAttribute("aria-busy") === "true" && b.textContent === "Saving…" && b.querySelector(".busy-spin"), "Busy.on: spinner + label, disabled, aria-busy");
  w.Busy.on(b, "again"); ok(b.textContent === "Saving…", "Busy.on twice does not stack or lose the original");
  w.Busy.off(b);
  ok(!b.disabled && !b.classList.contains("is-busy") && b.textContent === "Save" && !b.hasAttribute("aria-busy") && !b.querySelector(".busy-spin"), "Busy.off: back exactly as it was");
  const keep = mkBtn(w, {}, "Keep"); keep.disabled = true; w.Busy.on(keep); w.Busy.off(keep); ok(keep.disabled === true, "a button that was disabled stays disabled afterwards");
  w.Busy.minMs = 120; const t0 = Date.now(); w.Busy.on(b); w.Busy.off(b); ok(b.disabled, "minimum busy time: still busy right after a fast answer");
  await sleep(160); ok(!b.disabled && Date.now() - t0 >= 110, "…and released after the minimum time");
  w.Busy.minMs = 0;

  // ---- data-busy + async handlers
  w = page(); b = mkBtn(w, { "data-busy": "Saving…" }); let d = deferred(), runs = 0;
  b.addEventListener("click", async () => { runs++; await d.p; });
  b.click(); await sleep(5);
  ok(b.classList.contains("is-busy") && b.textContent === "Saving…" && b.disabled, "async click handler: busy while pending, label from data-busy");
  b.click(); await sleep(5); ok(runs === 1, "a second click while busy does nothing");
  d.res(); await sleep(10); ok(!b.disabled && b.textContent === "Save" && runs === 1, "settled: button restored");
  d = deferred(); b.click(); await sleep(5); d.rej(new Error("boom")); await sleep(10);
  ok(!b.disabled && b.textContent === "Save", "a failing handler also restores the button");
  const plain = mkBtn(w, {}, "Plain"); let pd = deferred(); plain.addEventListener("click", async () => { await pd.p; }); plain.click(); await sleep(5);
  ok(!plain.classList.contains("is-busy") && !plain.disabled, "no data-busy: untouched (e.g. a button that waits for a confirm dialog)"); pd.res();
  const sync = mkBtn(w, { "data-busy": "x" }, "Sync"); let sc = 0; sync.addEventListener("click", () => { sc++; }); sync.click(); await sleep(5);
  ok(sc === 1 && !sync.classList.contains("is-busy"), "a handler that returns nothing: untouched");
  // remove works through the wrapper
  const rm = mkBtn(w, { "data-busy": "x" }, "Rm"); let rc = 0; const fn = () => { rc++; };
  rm.addEventListener("click", fn); rm.removeEventListener("click", fn); rm.click(); ok(rc === 0, "removeEventListener still removes the handler");
  const kd = mkBtn(w, {}, "Kd"); let kc = 0; const fn2 = () => { kc++; }; kd.addEventListener("keydown", fn2); kd.addEventListener("click", fn2); kd.removeEventListener("keydown", fn2);
  kd.dispatchEvent(new w.KeyboardEvent("keydown")); kd.click(); ok(kc === 1, "the same function used for another event type is not confused");
  const once = mkBtn(w, {}, "Once"); let oc = 0; once.addEventListener("click", () => { oc++; }, { once: true }); once.click(); once.click(); ok(oc === 1, "options (once) still pass through");
  const dc = mkBtn(w, {}, "Doc"); let cc = 0; w.document.addEventListener("click", () => { cc++; }); dc.click(); ok(cc === 1, "document/window listeners are not touched");

  // ---- forms
  w = page('<body><form id="f"><input name="a"><button type="submit" id="s" data-busy="Signing in…">Sign in</button></form></body>');
  w.Busy.minMs = 0; d = deferred(); w.document.getElementById("f").addEventListener("submit", (e) => { e.preventDefault(); return d.p; });
  w.document.getElementById("s").click(); await sleep(5);
  const sb = w.document.getElementById("s"); ok(sb.classList.contains("is-busy") && sb.textContent === "Signing in…", "form submit: the submit button is busy while the handler's promise is pending");
  d.res(); await sleep(10); ok(!sb.disabled && sb.textContent === "Sign in", "form submit: restored");
  w = page('<body><form id="f" data-busy="Sending…"><button type="submit" id="s">Send</button></form></body>'); w.Busy.minMs = 0; d = deferred();
  w.document.getElementById("f").addEventListener("submit", (e) => { e.preventDefault(); return d.p; }); w.document.getElementById("s").click(); await sleep(5);
  ok(w.document.getElementById("s").textContent === "Sending…", "data-busy on the <form>: its submit button shows that label"); d.res();

  // ---- prototype forms + toast
  w = page('<body><form id="f"><button type="submit" id="s">Create</button></form></body>');
  w.Busy.minMs = 0; const ev = new w.Event("submit", { cancelable: true, bubbles: true }); let r;
  w.document.getElementById("f").addEventListener("submit", (e) => { r = w.Busy.fake(e, "Creating…", { toast: "Done", then: () => { w.__then = 1; } }); });
  w.document.getElementById("f").dispatchEvent(ev);
  const sb2 = w.document.getElementById("s"); ok(r === false && ev.defaultPrevented && sb2.classList.contains("is-busy") && sb2.textContent === "Creating…", "Busy.fake: stops the real submit and shows the busy button straight away");
  await sleep(900);
  ok(w.__then === 1 && !sb2.disabled && /Done/.test(w.document.querySelector(".toast-stack .toast.success")?.textContent || ""), "Busy.fake: then the toast shows (even without app.js) and the step runs");
  w.toast = (m) => { w.__t = m; }; w.Busy.say("hello"); ok(w.__t === "hello", "Busy.say uses the app's toast() when the page has one");

  // ---- the pages
  const files = [].concat(fs.readdirSync(root).filter((f) => f.endsWith(".html")), fs.readdirSync(path.join(root, "admin")).filter((f) => f.endsWith(".html")).map((f) => "admin/" + f), fs.readdirSync(path.join(root, "errors")).map((f) => "errors/" + f));
  const bad = []; let withTheme = 0;
  for (const f of files) { const s = read(f), m = s.match(/<script src="((?:\.\.\/)?js\/)theme\.js"><\/script>/); if (!m) continue; withTheme++; if (!s.includes(`<script src="${m[1]}busy.js"></script>`)) bad.push(f); }
  ok(withTheme >= 50 && !bad.length, `every page that loads theme.js also loads busy.js (${withTheme} pages)` + (bad.length ? " MISSING: " + bad.join(", ") : ""));
  ok(/Busy\.fake\(event,'Signing in…'/.test(read("login.html")) && /Busy\.fake\(event,'Creating account…'/.test(read("register.html")) && !/onsubmit="event\.preventDefault\(\);toast/.test(read("login.html") + read("register.html") + read("reset-password.html")), "listener sign-in/register/reset use Busy.fake (they called toast() without loading app.js, so they did nothing)");
  ok(/data-busy="Signing in…"/.test(read("admin/login.html")) && /return AdminAuth\.serverLogin/.test(read("admin/login.html")), "admin sign-in button is busy while signing in");
  const st = read("admin/settings.html"); ok(["b-save", "u-save", "a-save", "m-save", "mt-save", "s-save"].every((i) => new RegExp(`id="${i}" data-busy="Saving…"`).test(st)), "every admin settings Save button has a busy label");
  const css = read("css/main.css");
  ok(/@view-transition\{navigation:auto;\}/.test(css) && /\.mobile-nav\{view-transition-name/.test(css) && /@supports not \(view-transition-name:none\)/.test(css) && /prefers-reduced-motion:reduce\)\{\s*::view-transition/.test(css) && /html\{background:var\(--bg-base\);\}/.test(css), "CSS: cross-document view transition, persistent chrome, fade fallback, reduced-motion, page background");

  // ---- splash timing (the inline script of index.html, with a native-app Capacitor stub)
  const idx = read("index.html"); const sp = idx.match(/<style id="us-splash-css">[\s\S]*?<\/style>\s*(<div id="us-splash"[\s\S]*?<\/div>)\s*<script>([\s\S]*?)<\/script>/);
  ok(sp && !/img\{[^}]*transition/.test(idx.match(/<style id="us-splash-css">[\s\S]*?<\/style>/)[0]), "splash: the logo itself has no transition (it just appears)");
  async function runSplash({ resizes = 0, imgDelay = 20 }) {
    const win = new JSDOM(`<!DOCTYPE html><html data-theme="ocean"><body>${sp[1]}<div class="app-shell"></div></body></html>`, { pretendToBeVisual: true, runScripts: "outside-only", url: "https://app.test/" }).window;
    win.Capacitor = { isNativePlatform: () => true }; const log = {}; const t0 = Date.now();
    win.document.addEventListener("us-splash-done", () => { log.done = Date.now() - t0; log.removed = !win.document.getElementById("us-splash"); });
    win.eval(sp[2]);
    const img = win.document.querySelector("#us-splash img"); win.document.getElementById("us-splash"); log.srcSet = /logo-mark-blue\.png$/.test(img.getAttribute("src") || "");
    setTimeout(() => img.dispatchEvent(new win.Event("load")), imgDelay);
    let n = 0; const iv = resizes ? setInterval(() => { win.dispatchEvent(new win.Event("resize")); if (++n >= resizes) clearInterval(iv); }, 20) : null;
    const poll = setInterval(() => { if (!log.shown && img.className === "ready") log.shown = Date.now() - t0; }, 5);
    win.dispatchEvent(new win.Event("load"));
    await sleep(2200); clearInterval(poll); win.close(); return log;
  }
  let L = await runSplash({});
  ok(L.srcSet && L.shown <= 150, `splash: logo is on screen ${L.shown} ms after the page starts (was 450 ms+), loading starts immediately`);
  ok(L.done >= 800 && L.removed, `splash: stays at least 0.8 s, and the native colour sync (us-splash-done) comes only AFTER the cover is removed (${L.done} ms)`);
  L = await runSplash({ resizes: 40 });
  ok(L.shown <= 650 && L.shown >= 450, `splash: if the window keeps resizing, the logo still appears after at most ~0.5 s (${L.shown} ms) and then does not move`);

  console.log(fails ? `\n${fails} FAILED` : "\nAll good"); process.exit(fails ? 1 : 0);
})();
