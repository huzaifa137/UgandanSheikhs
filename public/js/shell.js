/* =====================================================================
   Ugandan Sheikhs — App Shell
   The markup of the header, sidebar, player and menus lives in the Blade
   layouts (resources/views/partials). This file fills in the changing
   parts and wires behaviour. Menu entries: config/navigation.php.
   ===================================================================== */

/* ---- Theme: handled by js/theme.js (dark / ocean / light / system), loaded in <head> of every page. ---- */

const setAll = (selector, fn) => document.querySelectorAll(selector).forEach(fn);

function renderSidebar() {
  const box = document.getElementById("shell-collections");
  if (!box) return;
  box.insertAdjacentHTML("afterbegin", myCollections().slice(0, 5).map((p) => `<a class="nav-link" href="playlist.html?id=${p.id}"><span style="width:18px;height:18px;border-radius:4px;background:var(--surface-3);flex-shrink:0;background-image:url('${p.art}');background-size:cover;"></span><span class="truncate">${p.name}</span></a>`).join(""));
}

function renderTopbar() {
  const pill = document.getElementById("status-pill");
  if (!pill) return;
  if (!STATE.online) {
    pill.classList.replace("online", "offline");
    pill.setAttribute("aria-label", "Offline mode — click to go back online");
    pill.lastChild.textContent = "Offline Mode";
  }
  setAll("[data-user-avatar]", (el) => { el.src = CURRENT_USER.avatar; el.alt = CURRENT_USER.name; });
  setAll("[data-user-name]", (el) => { el.textContent = CURRENT_USER.name; });
}

function renderPlayer() {
  const t = STATE.currentTrack;
  setAll("[data-track-art]", (el) => { el.src = t.art; el.alt = t.title; });
  setAll("[data-track-title]", (el) => { el.textContent = t.title; });
  setAll("[data-track-artist]", (el) => { el.textContent = t.artist; if (el.tagName === "A") el.href = `artist.html?id=${t.artistId}`; });
  setAll("[data-track-duration]", (el) => { el.textContent = fmtDuration(t.duration); });
}

/* ---- Notification drawer: one row, one list per tab (all | lectures | social | system) ---- */
const NOTIF_ICON = { follower: "userPlus", release: "sparkle", playlist: "layers", reply: "message", download: "download" };
const NOTIF_EMPTY = {
  lectures: "No lecture updates right now.",
  social: "No follows or replies right now.",
  system: "No system messages right now.",
  all: "You're all caught up.",
};

function notifRowHTML(n) {
  return `
    <div style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--border-subtle);">
      <span class="icon-btn" style="background:var(--surface-2);flex-shrink:0;">${ICONS[NOTIF_ICON[n.type] || "megaphone"]}</span>
      <div>
        <div style="font-size:13.5px;${n.unread ? "font-weight:600;" : "color:var(--text-secondary);"}">${n.text}</div>
        <div style="font-size:11.5px;color:var(--text-tertiary);margin-top:3px;">${n.time}</div>
      </div>
    </div>`;
}

function notifListHTML(filter = "all") {
  const items = filter === "all" ? NOTIFICATIONS : NOTIFICATIONS.filter((n) => n.category === filter);
  return items.length
    ? items.map(notifRowHTML).join("")
    : emptyStateHTML({ icon: "bell", title: "Nothing here", body: NOTIF_EMPTY[filter] || NOTIF_EMPTY.all, style: "padding:48px 8px;" });
}

function wireNotifications() {
  const tabs = document.getElementById("notif-tabs");
  const list = document.getElementById("notif-list");
  if (!tabs || !list) return;
  wireTabs(tabs, (filter) => { list.innerHTML = notifListHTML(filter); list.scrollTop = 0; });
}

function queueListHTML() {
  if (!STATE.queue.length) return `<p class="text-secondary" style="font-size:13px;padding:8px 0;">Nothing queued yet.</p>`;
  return STATE.queue.map((t) => `
    <div style="display:flex;gap:10px;align-items:center;padding:8px 0;">
      <img src="${t.art}" style="width:44px;height:44px;border-radius:6px;object-fit:cover;" />
      <div style="min-width:0;flex:1;"><div class="truncate" style="font-size:13.5px;font-weight:600;">${t.title}</div><div class="truncate" style="font-size:12px;color:var(--text-secondary);">${t.artist}</div></div>
      <span style="font-size:12px;color:var(--text-tertiary);">${fmtDuration(t.duration)}</span>
    </div>`).join("");
}
function renderQueueList() {
  const el = document.getElementById("queue-list");
  if (el) el.innerHTML = queueListHTML();
}

function renderGlobalOverlays() {
  const overlay = document.getElementById("overlay");
  if (!overlay) return;
  const t = STATE.currentTrack;
  document.getElementById("notif-list").innerHTML = notifListHTML("all");
  setAll("[data-now-art]", (el) => { el.src = t.art; });
  setAll("[data-now-title]", (el) => { el.textContent = t.title; });
  setAll("[data-now-artist]", (el) => { el.textContent = t.artist; });
  renderQueueList();
  overlay.addEventListener("click", closeModals);
}

function createCollectionFromModal() {
  const input = document.getElementById("new-collection-name");
  if (!input.value.trim()) { input.focus(); input.style.borderColor = "var(--error)"; return toast("Give your collection a name", "warning"); }
  input.style.borderColor = ""; input.value = "";
  closeModals();
  toast("Private collection created", "success");
}

function renderShell() {
  renderSidebar();
  renderTopbar();
  renderPlayer();
  renderGlobalOverlays();
  wireNotifications();
}

/* =====================================================================
   Admin Dashboard Shell
   ===================================================================== */
/* Work waiting for a human. Used by the sidebar badges, the bell menu and the dashboard "Needs attention" list. */
function adminQueues() {
  const moderation = window.Mod ? Mod.count() : COMMENTS.filter((c) => c.status !== "Approved").length;
  const draftBooks = BOOKS.filter((b) => !b._del && b.status !== "Published").length;
  const unmappedBooks = BOOKS.filter((b) => !b._del && !lecturesOfBook(b).length).length;
  const orphanLectures = TRACKS.filter((t) => !t._del && !seriesOf(t)).length;
  const emptySeries = ALBUMS.filter((a) => !a._del && !a.tracks.length).length;
  const suspended = ADMIN_USERS.filter((u) => !u._del && u.status === "Suspended").length;
  const trash = window.Admin ? Admin.trashed().length : 0;
  const draftLectures = TRACKS.filter((t) => !t._del && t.status && t.status !== "Published").length;
  // "comments" / "reports" kept as aliases so older pages keep working
  return { moderation, comments: moderation, reports: moderation, draftBooks, unmappedBooks, orphanLectures, emptySeries, suspended, trash, draftLectures };
}

/* the signed-in staff member (falls back to the demo profile if admin-core.js isn't loaded) */
function adminMe() {
  const m = window.AdminAuth && AdminAuth.me();
  if (!m) return { name: CURRENT_USER.name, avatar: CURRENT_USER.avatar, roleLabel: "Admin", role: "super_admin" };
  return { ...m, avatar: AVATAR(m.name, 100), roleLabel: AdminAuth.ROLES[m.role].label };
}

function renderAdminSidebar() {
  const el = document.getElementById("admin-sidebar");
  if (!el) return;
  const q = adminQueues(), me = adminMe();
  el.querySelectorAll("[data-page]").forEach((a) => {
    if (window.AdminAuth && !AdminAuth.canPage(a.dataset.page)) return a.remove();
    const n = a.dataset.badge && q[a.dataset.badge];
    if (n) a.insertAdjacentHTML("beforeend", `<span class="nav-count" aria-label="${n} waiting">${n}</span>`);
  });
  el.querySelectorAll("[data-group]").forEach((label) => { if (!el.querySelector(`[data-in-group="${label.dataset.group}"]`)) label.remove(); });
  setAll("[data-admin-avatar]", (img) => { img.src = me.avatar; if (img.closest("#admin-user-btn")) img.alt = me.name; });
  setAll("[data-admin-name]", (s) => { s.textContent = me.name; });
  setAll("[data-admin-role]", (s) => { s.textContent = me.roleLabel; });
}

/* Everything the admin search box can find: [label, sub, href, icon] */
function adminSearchIndex() {
  const can = (p) => !window.AdminAuth || AdminAuth.canPage(p);
  const live = (x) => !x._del;
  return [
    ...(can("artists") ? ARTISTS.filter(live).map((a) => [a.name, "Sheikh", `artists.html`, "users"]) : []),
    ...(can("albums") ? ALBUMS.filter(live).map((a) => [a.title, `Series · ${a.artist}`, `albums.html`, "disc"]) : []),
    ...(can("tracks") ? TRACKS.filter(live).map((t) => [t.title, `Lecture · ${t.artist}`, `lecture-editor.html?id=${t.id}`, "layers"]) : []),
    ...(can("books") ? BOOKS.filter(live).map((b) => [b.title, `Book · ${b.author}`, `books.html`, "book"]) : []),
    ...(can("users") ? ADMIN_USERS.filter(live).map((u) => [u.name, `User · ${u.email}`, `users.html`, "users"]) : []),
  ];
}

function renderAdminTopbar(title) {
  const el = document.getElementById("admin-topbar");
  if (!el) return;
  const q = adminQueues(), me = adminMe();
  const can = (page) => !window.AdminAuth || AdminAuth.canPage(page);
  const waiting = (can("moderation") ? q.moderation : 0) + (can("books") ? q.draftBooks : 0) + (can("tracks") ? q.draftLectures : 0);
  const alerts = [
    can("moderation") && q.moderation ? { icon: "flag", text: `${q.moderation} item${q.moderation === 1 ? "" : "s"} in the moderation queue`, href: "moderation.html" } : null,
    can("tracks") && q.draftLectures ? { icon: "layers", text: `${q.draftLectures} lecture${q.draftLectures === 1 ? " is" : "s are"} a draft or scheduled`, href: "tracks.html" } : null,
    can("books") && q.draftBooks ? { icon: "book", text: `${q.draftBooks} book${q.draftBooks === 1 ? "" : "s"} still in draft`, href: "books.html" } : null,
    can("books") && q.unmappedBooks ? { icon: "headphones", text: `${q.unmappedBooks} book${q.unmappedBooks === 1 ? " has" : "s have"} no lectures linked`, href: "books.html#mapper" } : null,
  ].filter(Boolean);
  el.querySelectorAll("[data-can]").forEach((n) => { if (!can(n.dataset.can) || (n.dataset.can === "artists" && me.role === "sheikh")) n.remove(); });
  if (!document.querySelector("#admin-quick-menu .menu-item")) document.getElementById("admin-quick")?.remove();
  const bell = document.getElementById("admin-bell-btn");
  bell.setAttribute("aria-label", `${waiting} items need attention`);
  if (waiting) bell.insertAdjacentHTML("beforeend", `<span class="bell-count">${waiting > 9 ? "9+" : waiting}</span>`);
  document.getElementById("admin-bell-menu").insertAdjacentHTML("beforeend", alerts.length ? alerts.map((a) => `<a class="menu-item" href="${a.href}">${ICONS[a.icon]}${a.text}</a>`).join("") : `<div class="menu-item" style="color:var(--text-secondary);">You're all caught up.</div>`);
  const staff = window.AdminAuth ? AdminAuth.staff().filter((x) => x.status === "Active") : [];
  if (staff.length > 1) document.getElementById("admin-role-switch").innerHTML = `<div class="menu-divider"></div><div class="nav-group-label" style="padding:6px 10px;">Preview as another role (demo)</div>${staff.map((m) => `<button type="button" class="menu-item menu-role ${m.id === me.id ? "current" : ""}" data-admin-switch="${m.id}"><span class="truncate">${escapeHTML(m.name)}</span><span style="font-size:11px;opacity:.7;">${escapeHTML(AdminAuth.ROLES[m.role].label)}</span></button>`).join("")}`;
  wireMenu("admin-theme-btn", "admin-theme-menu");
  document.getElementById("admin-theme-menu").addEventListener("click", () => { const m = document.getElementById("admin-theme-menu"); setTimeout(() => m.classList.add("open"), 0); });
  if (window.Theme) { Theme.set(Theme.get()); }   // re-sync the new picker buttons with the saved theme
  if (document.getElementById("admin-quick-btn")) wireMenu("admin-quick-btn", "admin-quick-menu");
  wireMenu("admin-bell-btn", "admin-bell-menu");
  wireMenu("admin-user-btn", "admin-user-menu");
  const input = document.getElementById("admin-search"), box = document.getElementById("admin-search-menu");
  let index = null;
  input.addEventListener("input", () => {
    const v = input.value.trim().toLowerCase();
    if (!v) { box.classList.remove("open"); return; }
    index = index || adminSearchIndex();
    const hits = index.filter(([t, sub]) => `${t} ${sub}`.toLowerCase().includes(v)).slice(0, 8);
    box.innerHTML = hits.length
      ? hits.map(([t, sub, href, icon]) => `<a class="menu-item" href="${href}">${ICONS[icon]}<span style="min-width:0;"><span class="truncate" style="display:block;">${escapeHTML(t)}</span><span class="truncate" style="display:block;font-size:11.5px;color:var(--text-tertiary);">${escapeHTML(sub)}</span></span></a>`).join("")
      : `<div class="menu-item" style="color:var(--text-secondary);">No matches for “${escapeHTML(input.value.trim())}”</div>`;
    box.classList.add("open");
  });
  input.addEventListener("click", (e) => e.stopPropagation());
  box.addEventListener("click", (e) => e.stopPropagation());
  document.addEventListener("keydown", (e) => { if (e.key === "/" && !e.target.closest("input,textarea,select")) { e.preventDefault(); input.focus(); } });
}

function initAdminPage(active, title) {
  if (window.AdminCore && AdminCore.boot(active) === false) return;   // not signed in → login
  renderAdminSidebar();
  renderAdminTopbar(title);
  ensureOverlay();
  if (window.AdminCore) { AdminCore.after(active); if (AdminCore.blocked(active)) throw new Error("No access to this page for this role"); }
  if (!document.querySelector(".admin-scrim")) {
    const scrim = document.createElement("div");
    scrim.className = "admin-scrim";
    scrim.setAttribute("data-admin-menu-close", "");
    document.body.appendChild(scrim);
  }
}

/* ---- Sign out / preview as another role ---- */
document.addEventListener("click", (e) => {
  const out = e.target.closest("[data-admin-logout]");
  if (out) { e.preventDefault(); if (window.AdminAuth) AdminAuth.logout(); location.href = "login.html"; return; }
  const sw = e.target.closest("[data-admin-switch]");
  if (sw && window.AdminAuth) { e.preventDefault(); AdminAuth.login(sw.dataset.adminSwitch); const here = location.pathname.split("/").pop() || "dashboard.html"; location.href = AdminAuth.canPage(here.replace(".html", "")) ? here : "dashboard.html"; }
});

/* ---- Admin slide-in menu (small screens) ---- */
document.addEventListener("click", (e) => {
  if (e.target.closest("[data-admin-menu]")) { document.body.classList.toggle("admin-nav-open"); return; }
  if (e.target.closest("[data-admin-menu-close]") || e.target.closest(".admin-sidebar a")) document.body.classList.remove("admin-nav-open");
});
document.addEventListener("keydown", (e) => { if (e.key === "Escape") document.body.classList.remove("admin-nav-open"); });

/* ---- Tables: copy each header label onto its cells so rows can turn into
   labelled cards on small screens (see "data-table" rules in main.css). ---- */
function labelTables() {
  document.querySelectorAll(".data-table").forEach((t) => {
    const heads = [...t.querySelectorAll("thead th")].map((h) => h.textContent.trim());
    t.querySelectorAll("tbody tr").forEach((tr) => {
      [...tr.children].forEach((td, i) => { if (heads[i] && !td.dataset.label) td.dataset.label = heads[i]; });
    });
  });
}
document.addEventListener("DOMContentLoaded", labelTables);
new MutationObserver(labelTables).observe(document.documentElement, { childList: true, subtree: true });