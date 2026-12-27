/* Listener account forms: <form data-ajax="address"> is sent as JSON with the CSRF token.
   The server answers with { redirect } or { message }, or field errors. */
(function () {
  "use strict";
  const token = () => document.querySelector('meta[name="csrf-token"]');
  const say = (text, type) => window.Busy.say(text, type);

  async function send(url, body) {
    const res = await fetch(url, { method: "POST", credentials: "same-origin", headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": token().content }, body: JSON.stringify(body) });
    if (res.status === 419 || res.status === 401) { location.reload(); return new Promise(() => {}); }
    return { res, data: await res.json().catch(() => ({})) };
  }

  function showError(form, name, text) {
    const input = form.elements[name];
    if (!input) return say(text, "warning");
    const box = input.closest(".field, .checkbox-row");
    const hint = document.createElement("span");
    hint.className = "field-hint field-err"; hint.setAttribute("role", "alert"); hint.textContent = text;
    box.classList.contains("field") ? box.appendChild(hint) : box.after(hint);
  }

  document.addEventListener("submit", async (e) => {
    const form = e.target.closest("form[data-ajax]");
    if (!form) return;
    e.preventDefault();
    form.querySelectorAll(".field-err").forEach((x) => x.remove());
    const body = {};
    [...form.elements].forEach((el) => { if (el.name) body[el.name] = el.type === "checkbox" ? el.checked : el.value; });
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;

    const button = form.querySelector('[type="submit"]');
    window.Busy.on(button, form.dataset.wait || "Please wait…");
    let out;
    try { out = await send(form.dataset.ajax, body); }
    catch { window.Busy.off(button); return say("No connection. Please try again.", "warning"); }
    const { res, data } = out;

    if (res.ok && data.redirect) return location.assign(data.redirect);
    window.Busy.off(button);
    if (res.ok) {
      if (data.token) token().content = data.token;
      say(data.message, "success");
      if (data.reload) setTimeout(() => location.reload(), 900);
      return;
    }
    if (res.status === 422) return Object.entries(data.errors || {}).forEach(([name, list]) => showError(form, name, list[0]));
    say(res.status === 429 ? "Too many attempts. Wait a minute and try again." : data.message || "That didn't work. Please try again.", "warning");
  });

  document.addEventListener("click", async (e) => {
    if (!e.target.closest("[data-listener-logout]")) return;
    e.preventDefault();
    const { res, data } = await send("logout", {});
    if (res.ok) location.assign(data.redirect);
  });

  const query = new URLSearchParams(location.search);
  const notice = query.has("verified") ? "E-mail verified. Jazakallahu khayran." : query.has("reset") ? "Password updated. Sign in with the new one." : "";
  if (notice) window.addEventListener("load", () => say(notice, "success"));
})();
