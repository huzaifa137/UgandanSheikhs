/* Likes, follows and history, saved to the listener's account. */
document.addEventListener("DOMContentLoaded", () => {
  const me = window.ME, $ = (id) => document.getElementById(id), id = new URLSearchParams(location.search).get("id");
  const page = location.pathname.split("/").pop();
  const safe = (x) => String(x).replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const send = (kind, ref, body) => fetch(`${ASSET_BASE}me/${kind}/${encodeURIComponent(ref)}`, { method: "POST", credentials: "same-origin", keepalive: true, headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify(body) }).then((r) => r.ok, () => false);
  const lists = { liked: "liked-body", following: "following-grid", history: "history-groups" };
  const empty = (title, body) => emptyStateHTML({ icon: "layers", title, body });
  const rows = (list, liked) => list.map((x, i) => { const t = TRACKS.find((y) => y.id === x.id); return t ? `<tr class="track-row" data-id="${t.id}">${liked ? `<td class="t-num">${i + 1}</td>` : ""}<td><a href="track?id=${t.id}">${safe(t.title)}</a><div class="text-secondary">${safe(t.artist)}</div></td><td class="t-meta">${liked ? safe(seriesOf(t)?.title || "") : x.at ? new Date(x.at).toLocaleDateString() : ""}</td><td class="t-meta">${fmtDuration(t.duration)}</td>${liked ? "<td></td>" : ""}</tr>` : ""; }).join("");
  function paint() {
    const box = $(lists[page]);
    if (!box || !SERVER_KINDS.includes("track")) return;
    if (page === "liked") { const html = me ? rows(me.likes.map((x) => ({ id: x })), true) : ""; $("liked-count").textContent = `${me ? me.likes.length : 0} lectures`; box.innerHTML = html || `<tr><td colspan="5">${me ? "No liked lectures yet." : "Sign in to keep your likes."}</td></tr>`; }
    if (page === "history") { const html = me ? rows(me.history) : ""; box.innerHTML = html ? `<table class="track-table" style="width:100%">${html}</table>` : empty("Nothing here yet", me ? "Lectures you play show up here." : "Sign in to keep your history."); }
    if (page === "following") { const list = me ? ARTISTS.filter((a) => me.follows.includes(a.id)) : []; box.innerHTML = list.map((a) => `<a class="card" href="artist?id=${a.id}" style="padding:14px"><b>${safe(a.name)}</b><div class="text-secondary">${safe(a.city)}</div></a>`).join("") || empty("Not following anyone", me ? "Follow a sheikh from their page." : "Sign in to follow sheikhs."); }
  }
  paint();
  if (!me) return;
  const buttons = [["track-like-btn", "like", "likes", () => id, "Like", "Liked", "heart", "heartFill"], ["player-like", "like", "likes", () => STATE.currentTrack.id, "", "", "heart", "heartFill"], ["follow-btn", "follow", "follows", () => id || ARTISTS[0].id, "Follow", "Following", "userPlus", "check"]];
  const draw = () => buttons.forEach(([el, , key, ref, off, on, a, b]) => { if (!$(el)) return; const is = me[key].includes(ref()); $(el).innerHTML = ICONS[is ? b : a] + (off ? `<span>${is ? on : off}</span>` : ""); });
  draw();
  document.addEventListener("click", async (e) => {
    if (page === "history" && SERVER_KINDS.includes("track") && e.target.closest(".page-header button")) {
      e.preventDefault(); e.stopImmediatePropagation();
      if (!(await send("history", "all", { on: false }))) return toast("That was not saved", "warning");
      me.history = []; paint(); return toast("Listening history cleared", "success");
    }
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

/* Comments on a lecture page. */
document.addEventListener("DOMContentLoaded", () => {
  const list = document.getElementById("comment-list"), code = new URLSearchParams(location.search).get("id");
  if (!list || !SERVER_KINDS.includes("track") || !code) return;
  document.querySelector("#comment-sort + .field")?.remove();   // the sample comment box
  document.getElementById("comment-sort")?.remove();
  const me = window.ME, csrf = () => document.querySelector('meta[name="csrf-token"]').content;
  const post = (path, body) => fetch(`${ASSET_BASE}${path}`, { method: "POST", credentials: "same-origin", headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": csrf() }, body: JSON.stringify(body || {}) });
  const esc = (x) => String(x).replace(/&/g, "&amp;");
  let parent = null;
  list.insertAdjacentHTML("beforebegin", me ? `<div style="max-width:640px"><textarea class="textarea" id="c-body" rows="3" maxlength="1000" placeholder="Add a comment"></textarea><button class="btn btn-primary btn-sm" id="c-send">Post</button></div>` : `<p><a href="login">Sign in</a> to comment.</p>`);
  const item = (c) => `<div style="padding:12px 0 12px ${c.parent ? 32 : 0}px;border-bottom:1px solid var(--border-subtle)"><strong>${esc(c.user)}</strong> <span class="text-tertiary">${c.time}</span><p style="margin:4px 0 8px">${esc(c.body)}</p>${me ? `<div class="flex gap-16" data-c="${c.id}" style="font-size:12px">${c.parent ? "" : `<button data-a="reply">Reply</button>`}${c.userId === me.id ? `<button data-a="delete">Delete</button>` : `<button data-a="report">Report</button><button data-a="block">Block user</button>`}</div>` : ""}</div>`;
  async function load() {
    const res = await fetch(`${ASSET_BASE}comments/${code}`, { headers: { Accept: "application/json" } });
    if (!res.ok) return;
    const all = await res.json();
    list.innerHTML = all.filter((c) => !c.parent).map((c) => item(c) + all.filter((r) => r.parent === c.id).reverse().map(item).join("")).join("") || "<p>No comments yet.</p>";
  }
  document.getElementById("c-send")?.addEventListener("click", async () => {
    const box = document.getElementById("c-body");
    if (!box.value.trim()) return;
    const res = await post(`comments/${code}`, { body: box.value, parent });
    if (!res.ok) return toast(res.status === 403 ? "Verify your e-mail first" : "That was not posted", "warning");
    box.value = ""; box.placeholder = "Add a comment"; parent = null; load();
  });
  list.addEventListener("click", async (e) => {
    const b = e.target.closest("[data-a]");
    if (!b) return;
    const id = b.parentElement.dataset.c, a = b.dataset.a;
    if (a === "reply") { parent = id; const box = document.getElementById("c-body"); box.placeholder = "Write your reply"; box.focus(); return; }
    const res = await post(`comment/${id}/${a}`);
    toast(res.ok ? { report: "Reported. A moderator will look.", block: "You will not see this person's comments", delete: "Deleted" }[a] : "That did not work", res.ok ? "success" : "warning");
    load();
  });
  load();
});

/* Collections: create, delete, and add or remove the lecture on screen. */
document.addEventListener("DOMContentLoaded", () => {
  if (!window.ME || !SERVER_KINDS.includes("track")) return;
  const id = new URLSearchParams(location.search).get("id");
  const post = (path, body) => fetch(`${ASSET_BASE}me/collections${path}`, { method: "POST", credentials: "same-origin", headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify(body || {}) });
  const fail = (res) => toast(res.status === 403 ? "Verify your e-mail first" : "That was not saved", "warning");
  document.getElementById("track-like-btn")?.insertAdjacentHTML("afterend", `<button type="button" class="btn btn-outline" id="add-collection">${ICONS.plus}<span>Add to collection</span></button>`);
  document.addEventListener("click", async (e) => {
    const create = e.target.closest("#create-playlist-modal .modal-actions button:not(.btn-ghost)");
    const add = e.target.closest("#add-collection"), del = e.target.closest("#delete-playlist-btn");
    if (!create && !add && !del) return;
    e.preventDefault(); e.stopImmediatePropagation();
    if (create) {
      const name = document.getElementById("new-collection-name").value.trim();
      if (!name) return toast("Give it a name", "warning");
      const res = await post("", { name, description: document.querySelector("#create-playlist-modal textarea").value });
      return res.ok ? location.reload() : fail(res);
    }
    if (del) {
      if (!confirm("Delete this collection?")) return;
      const res = await post(`/${String(id).replace("pl-", "")}/delete`);
      return res.ok ? (location.href = "library#playlists") : fail(res);
    }
    const names = myCollections().map((p) => p.name);   // curated ones cannot be edited here
    const name = (prompt(`Type a collection name. A new name creates it.${names.length ? "\nYours: " + names.join(", ") : ""}`) || "").trim();
    if (!name) return;
    let target = myCollections().find((p) => p.name.toLowerCase() === name.toLowerCase());
    if (!target) {
      const res = await post("", { name });
      if (!res.ok) return fail(res);
      target = { id: `pl-${(await res.json()).id}`, name, tracks: [], kind: "personal", owner: CURRENT_USER.username };
      PLAYLISTS.push(target);
    }
    const res = await post(`/${target.id.replace("pl-", "")}/toggle`, { lecture: id });
    if (!res.ok) return fail(res);
    toast((await res.json()).added ? `Added to ${target.name}` : `Removed from ${target.name}`, "success");
  }, true);
});
