@extends('layouts.app', ['active' => ''])

@section('title', 'Collection — Ugandan Sheikhs')

@section('content')

@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("");
    const params = new URLSearchParams(location.search);
    const found = PLAYLISTS.find(p => p.id === params.get("id"));
    // someone else's private collection is treated as if it does not exist
    const hidden = found && !canSeeCollection(found);
    const playlist = hidden ? null : (found || visibleCollections()[0]);
    if (!playlist) {
      document.getElementById("content").innerHTML = emptyStateHTML({ icon: "lock", title: "Collection unavailable", body: "This collection is private or no longer exists.", style: "margin-top:40px;" }) +
        `<p style="text-align:center;margin-top:16px;"><a class="btn btn-secondary" href="library#playlists">Back to your library</a></p>`;
      throw new Error("collection hidden");
    }
    const isOwner = isMyCollection(playlist);
    const isPrivate = playlist.kind === "personal";
    const totalSecs = playlist.tracks.reduce((s,t)=>s+t.duration,0);

    document.getElementById("content").innerHTML = `
      <div class="entity-hero">
        <div class="entity-hero-body" style="margin-top:0;">
          <img class="entity-hero-art" src="${playlist.art}" alt="${playlist.name}" />
          <div class="entity-hero-info">
            <div class="kind">${isPrivate ? `<span class="badge-private">${ICONS.lock}Private collection · only you` + `</span>` : "Ugandan Sheikhs Collection"}</div>
            <h1>${playlist.name}</h1>
            <p class="text-secondary" style="margin:6px 0 10px;max-width:52ch;">${playlist.description}</p>
            <div class="entity-hero-meta">
              <strong style="color:var(--text-primary);">${playlist.creator}</strong><span>·</span>
              <span>${playlist.tracks.length} lectures, ${Math.round(totalSecs/60)} min</span><span>·</span>
              <span>Updated ${playlist.updated}</span>
            </div>
          </div>
        </div>
        <div class="entity-hero-actions">
          <button class="btn btn-primary" onclick="toast('Playing ${playlist.name.replace(/'/g,"")}')">${ICONS.play}<span>Play</span></button>
          <button class="btn btn-secondary" onclick="toast('Shuffling playlist')">${ICONS.shuffle}<span>Shuffle</span></button>
          <button class="btn btn-outline" onclick="toast('Collection download started','success')">${ICONS.download}<span>Download Collection</span></button>
          <button class="icon-btn btn-icon-only" onclick="toast('Saved to library','success')">${ICONS.heart}</button>
          ${isPrivate ? "" : `<button class="icon-btn btn-icon-only" title="Copy link" aria-label="Copy link" onclick="copyLink('playlist?id=${playlist.id}')">${ICONS.share}</button>`}
          ${isOwner ? `<button class="icon-btn btn-icon-only" id="edit-playlist-btn" title="Edit collection" aria-label="Edit collection">${ICONS.edit}</button>
          <button class="icon-btn btn-icon-only" id="delete-playlist-btn" title="Delete collection" aria-label="Delete collection" style="color:var(--error);">${ICONS.trash}</button>` : ""}
        </div>
      </div>

      <table class="track-table" style="margin-top:24px;">
        <thead><tr><th>#</th><th>Lecture</th><th>Series</th><th>Time</th><th></th></tr></thead>
        <tbody>
          ${playlist.tracks.map((t,i)=>`
          <tr class="track-row">
            <td class="t-num">${isOwner ? `<span style="cursor:grab;color:var(--text-tertiary);">::</span>` : `<span class="num">${i+1}</span><button class="icon-btn play-ico" style="background:none;width:18px;height:18px;">${ICONS.play}</button>`}</td>
            <td><div class="t-title-cell"><img src="${t.art}" /><div><div class="t-title">${t.title}</div><a class="t-artist" href="artist?id=${t.artistId}">${t.artist}</a></div></div></td>
            <td class="t-meta truncate">${seriesLinkHTML(t)}</td>
            <td class="t-meta">${fmtDuration(t.duration)}</td>
            <td><div class="t-actions">
              ${isOwner ? `<button class="icon-btn" style="width:30px;height:30px;background:none;" onclick="toast('Removed from playlist')">${ICONS.x}</button>` : ""}
              <button class="icon-btn" style="width:30px;height:30px;background:none;" title="More options" aria-label="More options" aria-haspopup="menu" data-menu="lecture:${t.id}">${ICONS.more}</button>
            </div></td>
          </tr>`).join("")}
        </tbody>
      </table>

      <div class="modal" id="edit-playlist-modal">
        <div class="modal-head"><h3>Edit Collection</h3><button class="icon-btn" onclick="closeModals()">${ICONS.x}</button></div>
        <div class="field"><label>Collection name</label><input class="input" value="${playlist.name}" /></div>
        <div class="field"><label>Description</label><textarea class="textarea">${playlist.description}</textarea></div>
        <p class="private-note">${ICONS.lock}<span>This collection is private. Only you can see and open it.</span></p>
        <div class="field"><label>Cover image</label><div class="dropzone" style="padding:24px;"><div class="icon-wrap" style="margin:0 auto 10px;width:40px;height:40px;">${ICONS.upload}</div><p style="font-size:13px;">Drop an image or browse</p></div></div>
        <div class="modal-actions">
          <button class="btn btn-ghost" onclick="closeModals()">Cancel</button>
          <button class="btn btn-primary" onclick="closeModals();toast('Collection updated','success')">Save Changes</button>
        </div>
      </div>
    `;
    document.getElementById("edit-playlist-btn")?.addEventListener("click", () => { ensureOverlay(); openModal("edit-playlist-modal"); });
    document.getElementById("delete-playlist-btn")?.addEventListener("click", () => {
      if (confirm(`Delete "${playlist.name}"? This can't be undone.`)) { toast("Collection deleted", "success"); setTimeout(() => location.href = "library#playlists", 600); }
    });
  </script>
@endverbatim
@endpush
