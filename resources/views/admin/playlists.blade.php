@extends('layouts.admin', ['active' => 'playlists', 'heading' => 'Collections'])

@section('title', 'Collections — Ugandan Sheikhs Admin')

@section('content')
      <main class="admin-content">
        <div class="page-header">
          <div><h1 style="font-size:22px;">Collections</h1><p>Official collections created by the admin team. These are public to every listener.</p></div>
          <button class="btn btn-primary" id="new-official-btn"></button>
        </div>

        <p class="private-note" style="margin-bottom:20px;" id="user-collections-note"></p>

        <div class="chip-row" style="margin-bottom:20px;" id="pl-chips">
          <button class="chip active">All</button><button class="chip">Featured</button>
        </div>

        <table class="data-table">
          <thead><tr><th>Collection</th><th>Created by</th><th>Lectures</th><th>Visibility</th><th>Updated</th><th></th></tr></thead>
          <tbody id="playlists-table"></tbody>
        </table>
        <div id="playlists-empty"></div>

      
      </main>
@endsection

@push('modals')
  <div class="modal" id="official-modal">
    <div class="modal-head"><h3>New Official Collection</h3><button class="icon-btn" aria-label="Close" onclick="closeModals()" id="official-close"></button></div>
    <div class="field"><label>Collection name</label><input class="input" id="official-name" maxlength="100" placeholder="e.g. Ramadan Preparation" /></div>
    <div class="field"><label>Description</label><textarea class="textarea" id="official-desc" maxlength="300" placeholder="What will listeners find in this collection?"></textarea></div>
    <label class="flex items-center gap-8" style="font-size:13.5px;margin-bottom:6px;"><input type="checkbox" id="official-feature" /> Feature on the homepage</label>
    <p class="field-hint">Official collections are visible to all listeners.</p>
    <div class="modal-actions">
      <button class="btn btn-ghost" onclick="closeModals()">Cancel</button>
      <button class="btn btn-primary" id="official-save">Create Collection</button>
    </div>
  </div>

  <div class="modal modal-md" id="lectures-modal" role="dialog" aria-modal="true" aria-labelledby="lectures-title">
    <div class="modal-head"><h3 id="lectures-title">Lectures</h3><button class="icon-btn" aria-label="Close" onclick="closeModals()" id="lectures-close"></button></div>
    <div class="search-field" style="margin-bottom:12px;"><svg viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><input id="lectures-q" type="search" placeholder="Type to filter…" autocomplete="off" aria-label="Filter lectures" /></div>
    <div id="lectures-list" class="panel-list" style="max-height:48vh;overflow:auto;"></div>
  </div>
@endpush

@push('scripts')
@verbatim
<script>
    initAdminPage("playlists", "Collections");

    const $ = (id) => document.getElementById(id);
    // "Featured" = the Promoted Collections list on admin/featured (the first five until someone curates it)
    const promoted = () => featuredList("playlists", officialCollections().slice(0, 5)).map((p) => p.id);
    function setPromoted(ids) {
      const d = AdminDB.get(); d.featured = d.featured || { hero: null, lists: {} }; d.featured.lists = d.featured.lists || {};
      d.featured.lists.playlists = ids; AdminDB.save(); AdminShared.featured({ lists: { playlists: ids } });
    }
    const byId = (id) => officialCollections().find((p) => p.id === id);

    // Listener collections are private: admins only ever see how many exist, never what is in them.
    const listenerTotal = ADMIN_USERS.reduce((s, u) => s + u.playlists, 0);
    $("user-collections-note").innerHTML = `${ICONS.lock}<span><strong>${listenerTotal}</strong> private collections have been created by listeners. They are only visible to their owners and are not shown here.</span>`;
    $("new-official-btn").innerHTML = `${ICONS.plus}<span>New Official Collection</span>`;
    $("official-close").innerHTML = ICONS.x;
    $("lectures-close").innerHTML = ICONS.x;
    $("new-official-btn").addEventListener("click", () => { ensureOverlay(); $("official-name").value = ""; $("official-desc").value = ""; $("official-feature").checked = false; openModal("official-modal"); });
    $("official-save").addEventListener("click", async () => {
      const n = $("official-name");
      if (!n.value.trim()) { n.focus(); return toast("Give the collection a name", "warning"); }
      const button = $("official-save"); button.disabled = true;
      const res = await AdminShared.createCollection({ name: n.value.trim(), description: $("official-desc").value.trim() });
      if (!res.ok) return;   // the reason is shown and the page reloads
      if ($("official-feature").checked) await AdminShared.featured({ lists: { playlists: [...promoted(), `off-${res.data.id}`].slice(-8) } });
      location.reload();
    });

    let plFilter = "All";
    function paintTable() {
      const featured = new Set(promoted());
      const rows = officialCollections().filter((p) => plFilter !== "Featured" || featured.has(p.id));
      $("playlists-table").innerHTML = rows.map((p) => `
      <tr data-id="${p.id}">
        <td class="flex items-center gap-8"><img src="${p.art}" style="width:32px;height:32px;border-radius:5px;object-fit:cover;"/>${escapeHTML(p.name)}</td>
        <td>${p.creator}</td>
        <td>${p.tracks.length}</td>
        <td><span class="badge badge-success">Public</span></td>
        <td class="text-secondary">${p.updated}</td>
        <td><div class="flex gap-8">
          <a class="icon-btn" style="width:30px;height:30px;" href="../playlist?id=${p.id}" title="View">${ICONS.eye}</a>
          <button class="icon-btn" style="width:30px;height:30px;" data-act="lectures" title="Add or remove lectures" aria-label="Add or remove lectures">${ICONS.plus}</button>
          <button class="icon-btn" style="width:30px;height:30px;${featured.has(p.id) ? "color:var(--accent);" : ""}" data-act="feature" title="${featured.has(p.id) ? "Stop featuring" : "Feature"}" aria-pressed="${featured.has(p.id)}">${ICONS.star}</button>
          <button class="icon-btn" style="width:30px;height:30px;color:var(--error);" data-act="remove" title="Remove">${ICONS.trash}</button>
        </div></td>
      </tr>`).join("");
      $("playlists-empty").innerHTML = rows.length ? "" : emptyStateHTML({
        icon: "layers",
        title: plFilter === "All" ? "No official collections" : `No ${plFilter.toLowerCase()} collections`,
        body: "Create an official collection to share it with every listener.",
      });
    }
    wireChips($("pl-chips"), { onChange: (value) => { plFilter = value; paintTable(); } });

    /* ---- which lectures are in a collection ---- */
    let editing = null;
    function paintLectures() {
      const q = $("lectures-q").value.trim().toLowerCase(), have = new Set(editing.items);
      const rows = TRACKS.filter((t) => !t._del && (!q || `${t.title} ${t.artist}`.toLowerCase().includes(q)));
      $("lectures-list").innerHTML = rows.length ? rows.map((t) => `<button type="button" class="panel-list-item" data-lecture="${esc(t.id)}" aria-pressed="${have.has(t.id)}" style="display:flex;align-items:center;gap:12px;text-align:left;width:100%;cursor:pointer;"><span style="flex:1;min-width:0;"><strong class="truncate" style="display:block;">${escapeHTML(t.title)}</strong><small>${escapeHTML(t.artist)}${t.status === "Published" ? "" : " · " + escapeHTML(t.status)}</small></span><span class="badge ${have.has(t.id) ? "badge-neutral" : "badge-accent"}">${have.has(t.id) ? "Remove" : "Add"}</span></button>`).join("") : '<p class="small muted" style="padding:12px;">No lectures match.</p>';
    }
    $("lectures-q").addEventListener("input", paintLectures);
    $("lectures-list").addEventListener("click", async (e) => {
      const b = e.target.closest("[data-lecture]"); if (!b || b.disabled) return;
      b.disabled = true;
      const id = b.dataset.lecture, res = await AdminShared.toggleLecture(editing.serverId, id);
      if (!res.ok) return;
      editing.items = res.data.added ? [...editing.items, id] : editing.items.filter((x) => x !== id);
      editing.tracks = editing.items.map((i) => TRACKS.find((t) => t.id === i)).filter(Boolean);
      paintLectures(); paintTable();
    });

    $("playlists-table").addEventListener("click", async (e) => {
      const b = e.target.closest("[data-act]"); if (!b) return;
      const p = byId(b.closest("tr").dataset.id); if (!p) return;
      if (b.dataset.act === "lectures") {
        editing = p; $("lectures-title").textContent = `Lectures in “${p.name}”`; $("lectures-q").value = ""; paintLectures(); ensureOverlay(); openModal("lectures-modal");
      } else if (b.dataset.act === "feature") {
        const on = promoted();
        if (on.includes(p.id)) { setPromoted(on.filter((x) => x !== p.id)); toast("Collection no longer featured"); }
        else if (on.length >= 8) return toast("Up to 8 collections can be featured", "warning");
        else { setPromoted([...on, p.id]); toast("Collection featured on homepage", "success"); }
        paintTable();
      } else {
        if (!(await Confirm.ask({ title: `Delete “${p.name}”?`, body: "Listeners will no longer see it. The lectures themselves are kept. This cannot be undone.", confirmText: "Delete", tone: "danger" }))) return;
        const res = await AdminShared.deleteCollection(p.serverId); if (!res.ok) return;
        PLAYLISTS.splice(PLAYLISTS.indexOf(p), 1); paintTable(); toast("Collection removed", "warning");
      }
    });
    paintTable();
  </script>
@endverbatim
@endpush
