@extends('layouts.app', ['active' => ''])

@section('title', 'Lecture — Ugandan Sheikhs')

@section('content')

@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("");
    const params = new URLSearchParams(location.search);
    const track = TRACKS.find(t => t.id === params.get("id")) || TRACKS[0];
    if (!track) {   // no lectures published yet
      document.getElementById("content").innerHTML = emptyStateHTML({ icon: "layers", title: "No lectures yet", body: "Lectures appear here once they are published." });
      throw new Error("no-lecture");
    }
    const artist = ARTISTS.find(a => a.id === track.artistId) || ARTISTS[0];
    const trackComments = COMMENTS.filter(c => c.trackId === track.id).length ? COMMENTS.filter(c => c.trackId === track.id) : COMMENTS.slice(0,6);
    const bars = Array.from({length:70},(_,i)=> 10 + Math.round(Math.sin(i*0.4)*18 + Math.random()*22));

    document.getElementById("content").innerHTML = `
      <div class="hero track-hero">
        <div class="hero-art" style="box-shadow:var(--shadow-2);"><img src="${track.art}" alt="${track.title}" /></div>
        <div class="track-hero-copy">
          <div class="eyebrow">${track.genre} ${track.explicit ? '· <span class="badge badge-explicit" style="vertical-align:1px;">E</span>' : ""}</div>
          <h1 class="track-title">${track.title}</h1>
          <div class="entity-hero-meta track-meta">
            <a href="artist?id=${artist.id}" style="color:var(--text-primary);font-weight:600;">${artist.name}</a>
            <span>·</span>${seriesOf(track) ? `<a href="album?id=${seriesOf(track).id}" style="color:var(--text-secondary);">${seriesOf(track).title}</a>` : `<span>${track.album}</span>`}
            <span>·</span><span>${track.year}</span>
          </div>
          <div class="hero-actions track-actions">
            <button class="btn btn-primary btn-play" onclick="playLecture('${track.id}') || toast('Playing ${track.title.replace(/'/g,"")}')">${ICONS.play}<span>Play</span></button>
            ${track.downloadable ? `<button class="btn btn-secondary" onclick="${track.audio ? `location.href='${track.audio}/download'` : "toast('Download started','success')"}">${ICONS.download}<span>Download</span></button>` : `<button class="btn btn-secondary" disabled>${ICONS.download}<span>Streaming Only</span></button>`}
            <button class="btn btn-outline" id="track-like-btn">${ICONS.heart}<span>Like</span></button>
            <button class="icon-btn btn-icon-only" onclick="toast('Added to playlist selector')">${ICONS.plus}</button>
            <button class="icon-btn btn-icon-only" onclick="toast('Link copied to clipboard')">${ICONS.share}</button>
          </div>
          <div class="flex gap-16 text-secondary track-stats">
            <span>${fmtCount(track.plays)} plays</span><span>${fmtCount(track.downloads)} downloads</span><span>${fmtCount(track.likes)} likes</span>
          </div>
        </div>
      </div>

      <div class="wave track-wave">
        ${bars.map((h,i)=>`<span style="height:${h}px;" class="${i<26?'played':''}"></span>`).join("")}
      </div>

      ${followAlongHTML(track)}

      <div class="tabs" id="track-tabs">
        <button class="tab active" data-target="about">About</button>
        <button class="tab" data-target="lyrics">Transcript</button>
        <button class="tab" data-target="credits">Details</button>
      </div>
      <div data-tabpanel="about" style="max-width:640px;">
        <p class="text-secondary">${track.description ? track.description.replace(/&/g,"&amp;").replace(/</g,"&lt;") : `${track.title} is a lecture on ${track.genre} by ${artist.name}, taken from ${seriesOf(track) ? seriesOf(track).title : track.album} (${track.year}). It has quickly become a favorite in listener-curated collections across the platform.`}</p>
      </div>
      <div data-tabpanel="lyrics" style="display:none;">
        ${emptyStateHTML({ icon: "mic", title: "Transcript not available", body: `${artist.name} hasn't added a transcript for this lecture yet.` })}
      </div>
      <div data-tabpanel="credits" style="display:none;max-width:480px;">
        <div class="grid grid-2">
          <div><div class="eyebrow">Speaker</div><div>${artist.name}</div></div>
          <div><div class="eyebrow">Topic</div><div>${track.genre}</div></div>
          <div><div class="eyebrow">Publisher</div><div>Ugandan Sheikhs</div></div>
          <div><div class="eyebrow">Published</div><div>${track.year}</div></div>
        </div>
      </div>

      <div class="section-header" id="comments" style="scroll-margin-top:84px;"><h2>Comments</h2></div>
      <div class="chip-row" id="comment-sort" style="margin-bottom:16px;">
        <button class="chip active" data-sort="top">Top Comments</button>
        <button class="chip" data-sort="newest">Newest</button>
        <button class="chip" data-sort="oldest">Oldest</button>
      </div>
      <div class="field" style="max-width:640px;">
        <textarea class="textarea" placeholder="Share your thoughts about this lecture..."></textarea>
        <button class="btn btn-primary" style="align-self:flex-end;" onclick="toast('Comment posted','success')">Post Comment</button>
      </div>
      <div id="comment-list" style="max-width:640px;"></div>
    `;
    wireTabs(document.getElementById("track-tabs"));

    /* ---- Comments: Top / Newest / Oldest ---- */
    // "3h ago", "2d ago", "1w ago" -> hours, so comments can be ordered by age
    const ageInHours = (t) => {
      const m = /^(\d+)\s*([mhdw])/i.exec(t || "");
      return m ? Number(m[1]) * { m: 1 / 60, h: 1, d: 24, w: 168 }[m[2].toLowerCase()] : 0;
    };
    const COMMENT_ORDER = {
      top:    (a, b) => b.likes - a.likes || ageInHours(a.time) - ageInHours(b.time),
      newest: (a, b) => ageInHours(a.time) - ageInHours(b.time) || b.likes - a.likes,
      oldest: (a, b) => ageInHours(b.time) - ageInHours(a.time) || b.likes - a.likes,
    };
    const commentHTML = (c) => `
      <div style="display:flex;gap:12px;padding:16px 0;border-bottom:1px solid var(--border-subtle);">
        <img class="avatar" src="${c.avatar}" width="38" height="38" />
        <div style="flex:1;">
          <div style="display:flex;gap:8px;align-items:center;"><strong style="font-size:13.5px;">${c.user}</strong><span class="text-tertiary" style="font-size:12px;">${c.time}</span>${c.status!=="Approved"?`<span class="badge badge-warning">${c.status}</span>`:""}</div>
          <p style="font-size:13.5px;margin:4px 0 8px;">${c.body}</p>
          <div class="flex gap-16" style="font-size:12px;color:var(--text-secondary);">
            <button class="flex items-center gap-8" onclick="toast('Liked comment')">${ICONS.heart} ${c.likes}</button>
            <button onclick="toast('Reply box opened')">Reply</button>
            <button type="button" data-report="comment:${c.id}">Report</button>
          </div>
        </div>
      </div>`;
    function renderComments(mode) {
      document.getElementById("comment-list").innerHTML = [...trackComments].sort(COMMENT_ORDER[mode] || COMMENT_ORDER.top).map(commentHTML).join("");
    }
    renderComments("top");
    wireChips(document.getElementById("comment-sort"), { onChange: (_, chip) => renderComments(chip.dataset.sort) });
    // Deep link: track?id=trk-50#comments jumps to the Comments section once the page has rendered
    if (location.hash === "#comments") {
      const goToComments = () => document.getElementById("comments")?.scrollIntoView({ block: "start" });
      requestAnimationFrame(goToComments);
      window.addEventListener("load", goToComments);   // re-check after images settle the layout
    }
    document.getElementById("track-like-btn").addEventListener("click", function(){
      const liked = this.classList.toggle("liked");
      this.innerHTML = liked ? `${ICONS.heartFill}<span>Liked</span>` : `${ICONS.heart}<span>Like</span>`;
      this.style.color = liked ? "var(--accent)" : "";
      this.style.borderColor = liked ? "var(--accent)" : "";
      toast(liked ? "Added to Liked Lectures" : "Removed from Liked Lectures", "success");
    });
  </script>
@endverbatim
@endpush
