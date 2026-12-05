/* =====================================================================
   Ugandan Sheikhs — Busy buttons (loading state) + tiny toast fallback
   Loaded on EVERY page (right after theme.js), so it works on pages that do not load app.js.

   Mark a button (or a <form>) with  data-busy="Saving…"  and give it an async handler:
       btn.addEventListener("click", async () => { await save(); });
   While the promise is pending the button shows a spinner + the label and cannot be pressed again;
   when it settles the button goes back exactly as it was. Handlers that return nothing are untouched.
   Manual use:  Busy.on(btn, "Signing in…")  /  Busy.off(btn)  /  await Busy.run(btn, "Saving…", () => promise)
   Prototype forms:  onsubmit="return Busy.fake(event, 'Signing in…', { toast: '…', href: 'index.html' })"
   ===================================================================== */
(function () {
  var Busy = {
    minMs: 350,      // a busy state is shown at least this long, so a fast answer does not flash

    on: function (btn, label) {
      if (!btn || btn._busy) return;
      btn._busy = { html: btn.innerHTML, disabled: btn.disabled, minWidth: btn.style.minWidth, at: Date.now() };
      try { btn.style.minWidth = btn.offsetWidth + "px"; } catch (e) {}
      var text = label || btn.getAttribute("data-busy") || "Please wait…";
      btn.innerHTML = "";
      var spin = document.createElement("span"); spin.className = "busy-spin"; spin.setAttribute("aria-hidden", "true");
      var txt = document.createElement("span"); txt.textContent = text;
      btn.appendChild(spin); btn.appendChild(txt);
      btn.classList.add("is-busy"); btn.setAttribute("aria-busy", "true"); btn.disabled = true;
    },

    off: function (btn) {
      if (!btn || !btn._busy) return;
      var b = btn._busy, wait = Math.max(0, Busy.minMs - (Date.now() - b.at));
      var restore = function () {
        if (btn._busy !== b) return;
        btn._busy = null; btn.innerHTML = b.html; btn.disabled = b.disabled; btn.style.minWidth = b.minWidth;
        btn.classList.remove("is-busy"); btn.removeAttribute("aria-busy");
      };
      if (wait) setTimeout(restore, wait); else restore();
    },

    run: function (btn, label, fn) {
      Busy.on(btn, label);
      var done = function () { Busy.off(btn); };
      var p; try { p = Promise.resolve(fn()); } catch (e) { done(); throw e; }
      p.then(done, done); return p;
    },

    /* a message on screen; uses the app's own toast when this page has it */
    say: function (message, type) {
      if (typeof window.toast === "function") return window.toast(message, type || "info");
      var stack = document.querySelector(".toast-stack");
      if (!stack) { stack = document.createElement("div"); stack.className = "toast-stack"; document.body.appendChild(stack); }
      var el = document.createElement("div"); el.className = "toast " + (type || "info"); el.textContent = message; stack.appendChild(el);
      setTimeout(function () { el.style.opacity = "0"; setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 220); }, 2600);
    },

    /* the prototype listener forms (no server yet): show the busy state, wait a moment, then carry on.
       opt = { delay, toast, href, then } */
    fake: function (e, label, opt) {
      opt = opt || {};
      if (e && e.preventDefault) e.preventDefault();
      var form = e && e.target, btn = (e && e.submitter) || (form && form.querySelector && form.querySelector('[type="submit"]'));
      Busy.on(btn, label);
      setTimeout(function () {
        if (opt.toast) Busy.say(opt.toast, "success");
        if (opt.then) { try { opt.then(); } catch (x) {} Busy.off(btn); }
        if (opt.href) setTimeout(function () { location.href = opt.href; }, opt.toast ? 500 : 0);   // button stays busy until the page changes
        else if (!opt.then) Busy.off(btn);
      }, opt.delay || 800);
      return false;
    }
  };
  window.Busy = Busy;

  /* ---- data-busy on a button / form: busy while its handler's promise is pending ---- */
  function watch(e, el, p) {
    var btn = null;
    if (el.tagName === "FORM") {
      if (e.submitter && e.submitter.hasAttribute("data-busy")) btn = e.submitter;
      else if (el.hasAttribute("data-busy")) btn = el.querySelector('[type="submit"]');
      if (btn && !btn.hasAttribute("data-busy") && el.getAttribute("data-busy")) btn.setAttribute("data-busy", el.getAttribute("data-busy"));
    } else if (el.hasAttribute && el.hasAttribute("data-busy")) btn = el;
    if (!btn) return;
    Busy.on(btn);
    var done = function () { Busy.off(btn); };
    p.then(done, done);
  }
  var wrapped = new WeakMap(), add = EventTarget.prototype.addEventListener, rem = EventTarget.prototype.removeEventListener;
  EventTarget.prototype.addEventListener = function (type, fn, opts) {
    if ((type === "click" || type === "submit") && typeof fn === "function" && typeof Element !== "undefined" && this instanceof Element) {
      var w = wrapped.get(fn);
      if (!w) { w = function (e) { var r = fn.apply(this, arguments); if (r && typeof r.then === "function") watch(e, this, r); return r; }; wrapped.set(fn, w); }
      return add.call(this, type, w, opts);
    }
    return add.call(this, type, fn, opts);
  };
  EventTarget.prototype.removeEventListener = function (type, fn, opts) {
    var w = (type === "click" || type === "submit") && typeof fn === "function" && wrapped.get(fn);
    return rem.call(this, type, w || fn, opts);
  };
})();
