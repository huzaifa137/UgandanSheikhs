/* Likes, follows and history, saved to the listener's account. */
document.addEventListener("DOMContentLoaded", () => {
  const me = window.ME, $ = (id) => document.getElementById(id), id = new URLSearchParams(location.search).get("id");
  const page = location.pathname.split("/").pop();
  const safe = (x) => String(x).replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const send = (kind, ref, body) => fetch(`${ASSET_BASE}me/${kind}/${encodeURIComponent(ref)}`, { method: "POST", credentials: "same-origin", keepalive: true, headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify(body) }).then((r) => r.ok, () => false);
  const lists = { liked: "liked-body", following: "following-grid", history: "history-groups" };
  const empty = (title, body) => emptyStateHTML({ icon: "layers", title, body });
  const rows = (list) => list.map((x) => { const t = TRACKS.find((y) => y.id === x.id); return t ? `<tr class="track-row" data-id="${t.id}"><td><a href="track?id=${t.id}">${safe(t.title)}</a><div class="text-secondary">${safe(t.artist)}</div></td><td class="t-meta">${x.at ? new Date(x.at).toLocaleDateString() : ""}</td><td class="t-meta">${fmtDuration(t.duration)}</td></tr>` : ""; }).join("");
  function paint() {
    const box = $(lists[page]);
    if (!box || !SERVER_KINDS.includes("track")) return;
    if (page === "liked") { const html = me ? rows(me.likes.map((x) => ({ id: x }))) : ""; $("liked-count").textContent = `${me ? me.likes.length : 0} lectures`; box.innerHTML = html || `<tr><td>${me ? "No liked lectures yet." : "Sign in to keep your likes."}</td></tr>`; }
    if (page === "history") { const html = me ? rows(me.history) : ""; box.innerHTML = html ? `<table class="track-table" style="width:100%">${html}</table>` : empty("Nothing here yet", me ? "Lectures you play show up here." : "Sign in to keep your history."); }
    if (page === "following") { const list = me ? ARTISTS.filter((a) => me.follows.includes(a.id)) : []; box.innerHTML = list.map((a) => `<a class="card" href="artist?id=${a.id}" style="padding:14px"><b>${safe(a.name)}</b><div class="text-secondary">${safe(a.city)}</div></a>`).join("") || empty("Not following anyone", me ? "Follow a sheikh from their page." : "Sign in to follow sheikhs."); }
  }
  paint();
  if (!me) return;
  const buttons = [["track-like-btn", "like", "likes", () => id, "Like", "Liked", "heart", "heartFill"], ["player-like", "like", "likes", () => STATE.currentTrack.id, "", "", "heart", "heartFill"], ["follow-btn", "follow", "follows", () => id || ARTISTS[0].id, "Follow", "Following", "userPlus", "check"]];
  const draw = () => buttons.forEach(([el, , key, ref, off, on, a, b]) => { if (!$(el)) return; const is = me[key].includes(ref()); $(el).innerHTML = ICONS[is ? b : a] + (off ? `<span>${is ? on : off}</span>` : ""); });
  draw();
  document.addEventListener("click", async (e) => {
    const hit = buttons.find(([el]) => e.target.closest(`#${el}`));
    if (!hit) return;
    const [, kind, key, ref] = hit, code = ref(), on = !me[key].includes(code);
    e.preventDefault(); e.stopImmediatePropagation();
    if (!(await send(kind, code, { on }))) return toast("That was not saved", "warning");
    me[key] = on ? [code, ...me[key]] : me[key].filter((x) => x !== code);
    draw();
  }, true);
  // audio.js reports playback here.
  document.addEventListener("lecture:progress", (e) => {
    const { id: code, pos } = e.detail;
    me.history = [{ id: code, pos, at: new Date().toISOString() }, ...me.history.filter((x) => x.id !== code)];
    send("history", code, { position: pos });
  });
  document.addEventListener("lecture:loaded", draw);
});
