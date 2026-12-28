@extends('layouts.app', ['active' => 'liked'])

@section('title', 'Liked Lectures — Ugandan Sheikhs')

@section('content')
        <div class="entity-hero">
          <div class="entity-hero-body" style="margin-top:0;">
            <div class="entity-hero-art" style="background:linear-gradient(155deg,var(--accent),var(--accent-2));display:flex;align-items:center;justify-content:center;">
              <svg viewBox="0 0 24 24" fill="#fff" width="64" height="64"><path d="M12 20s-7-4.4-9.5-8.8C.7 7.9 2.5 4 6.2 4c2 0 3.5 1.1 4.3 2.6l1.5 2.7 1.5-2.7C14.3 5.1 15.8 4 17.8 4c3.7 0 5.5 3.9 3.7 7.2C19 15.6 12 20 12 20Z"/></svg>
            </div>
            <div class="entity-hero-info">
              <div class="kind">Collection</div>
              <h1>Liked Lectures</h1>
              <div class="entity-hero-meta"><span id="liked-count">32 lectures</span></div>
            </div>
          </div>
          <div class="entity-hero-actions">
            <button class="btn btn-primary" onclick="playLecture(window.ME ? ME.likes : []) || toast('Playing Liked Lectures')">Play</button>
            <button class="btn btn-secondary" onclick="toast('Shuffling Liked Lectures')">Shuffle</button>
            <button class="btn btn-outline" onclick="toast('Downloading all liked lectures','success')">Download All</button>
          </div>
        </div>

        <table class="track-table" style="margin-top:24px;">
          <thead><tr><th>#</th><th>Lecture</th><th>Series</th><th>Time</th><th></th></tr></thead>
          <tbody id="liked-body"></tbody>
        </table>

      
@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("liked");
    const likedTracks = TRACKS.slice(0, 20);
    document.getElementById("liked-count").textContent = likedTracks.length + " lectures";
    document.getElementById("liked-body").innerHTML = likedTracks.map((t,i)=>`
      <tr class="track-row" data-id="${t.id}">
        <td class="t-num"><span class="num">${i+1}</span><button class="icon-btn play-ico" style="background:none;width:18px;height:18px;">${ICONS.play}</button></td>
        <td><div class="t-title-cell"><img src="${t.art}"/><div><div class="t-title">${t.title}</div><a class="t-artist" href="artist?id=${t.artistId}">${t.artist}</a></div></div></td>
        <td class="t-meta truncate">${seriesLinkHTML(t)}</td>
        <td class="t-meta">${fmtDuration(t.duration)}</td>
        <td><div class="t-actions">
          <button class="icon-btn" style="width:30px;height:30px;background:none;color:var(--accent);" title="Unlike" onclick="this.closest('tr').remove();toast('Removed from Liked Lectures')">${ICONS.heartFill}</button>
          <button class="icon-btn" style="width:30px;height:30px;background:none;" title="More options" aria-label="More options" aria-haspopup="menu" data-menu="lecture:${t.id}">${ICONS.more}</button>
        </div></td>
      </tr>`).join("");
  </script>
@endverbatim
@endpush
