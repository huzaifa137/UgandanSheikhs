@extends('layouts.app', ['active' => 'library'])

@section('title', 'Your Library — Ugandan Sheikhs')

@section('content')
        <div class="page-header">
          <div><h1>Your Library</h1><p>Everything you've saved, followed, and downloaded.</p></div>
          <div class="lib-tools">
            <select class="select" id="lib-sort" aria-label="Sort library">
              <option>Recently Added</option><option>Recently Played</option><option>Alphabetical</option><option>Creator</option>
            </select>
            <div class="view-toggle" role="group" aria-label="View">
              <button class="icon-btn active" id="view-grid" title="Grid view" aria-label="Grid view" aria-pressed="true"></button>
              <button class="icon-btn" id="view-list" title="List view" aria-label="List view" aria-pressed="false"></button>
            </div>
          </div>
        </div>

        <div class="tabs tabs-grid3" id="lib-tabs">
          <button class="tab active" data-target="overview">Overview</button>
          <button class="tab" data-target="playlists">Collections</button>
          <button class="tab" data-target="albums">Series</button>
          <button class="tab" data-target="books">Books</button>
          <button class="tab" data-target="artists">Sheikhs</button>
          <button class="tab" data-target="liked">Liked Lectures</button>
          <button class="tab" data-target="downloads">Downloads</button>
        </div>

        <div data-tabpanel="overview">
          <div class="section-header" style="margin-top:0;"><h2>My Collections</h2><button type="button" class="see-all" data-new-collection>New collection</button></div>
          <p class="text-secondary lib-note">Private to you. No one else can see these.</p>
          <div class="grid grid-6" id="lib-my"></div>
          <div class="section-header"><h2>Ugandan Sheikhs Collections</h2></div>
          <p class="text-secondary lib-note">Curated by the Ugandan Sheikhs team for everyone.</p>
          <div class="grid grid-6" id="lib-official"></div>
          <div class="section-header"><h2>Series</h2></div>
          <div class="grid grid-6" id="lib-albums"></div>
          <div class="section-header"><h2>Books</h2><a class="see-all" href="{{ url('books') }}">Browse books</a></div>
          <div class="grid grid-6" id="lib-books-ov"></div>
          <div class="section-header"><h2>Sheikhs You Follow</h2></div>
          <div class="grid grid-6" id="lib-artists"></div>
        </div>

        <div data-tabpanel="playlists" style="display:none;">
          <div class="section-header" style="margin-top:0;"><h2>My Collections</h2><button type="button" class="see-all" data-new-collection>New collection</button></div>
          <p class="text-secondary lib-note">Private to you. No one else can see these.</p>
          <div class="grid grid-6" id="lib-my-2"></div>
          <div class="section-header"><h2>Ugandan Sheikhs Collections</h2></div>
          <p class="text-secondary lib-note">Curated by the Ugandan Sheikhs team for everyone.</p>
          <div class="grid grid-6" id="lib-official-2"></div>
        </div>
        <div data-tabpanel="albums" style="display:none;">
          <div class="grid grid-6" id="lib-albums-2"></div>
        </div>
        <div data-tabpanel="books" style="display:none;">
          <div class="section-header" style="margin-top:0;"><h2>Continue Reading</h2></div>
          <div class="grid grid-6" id="lib-books-reading"></div>
          <div class="section-header"><h2>On Your Shelf</h2><a class="see-all" href="{{ url('books') }}">Browse books</a></div>
          <div class="grid grid-6" id="lib-books-shelf"></div>
          <div class="section-header"><h2>Downloaded Books</h2></div>
          <div class="grid grid-6" id="lib-books-dl"></div>
        </div>
        <div data-tabpanel="artists" style="display:none;">
          <div class="grid grid-6" id="lib-artists-2"></div>
        </div>
        <div data-tabpanel="liked" style="display:none;">
          <div id="lib-liked"></div>
        </div>
        <div data-tabpanel="downloads" style="display:none;">
          <div id="lib-downloads"></div>
        </div>

      
@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("library");
    document.getElementById("view-grid").innerHTML = ICONS.grid;
    document.getElementById("view-list").innerHTML = ICONS.queue;

    wireTabs(document.getElementById("lib-tabs"));
    if (location.hash) {
      const id = location.hash.slice(1);
      const tab = document.querySelector(`.tab[data-target="${id}"]`);
      tab?.click();
    }

    /* ---------- sorting + grid/list view (applies to every tab) ---------- */
    let sortBy = "Recently Added", view = "grid";
    const nameOf = (x) => x.name || x.title;
    const creatorOf = (x) => x.creator || x.artist || x.author || x.name;      // collection → creator, series/lecture → sheikh, sheikh → self
    const SORTERS = {
      "Recently Added":  (items) => items,                           // data order = newest first
      "Recently Played": (items) => [...items].reverse(),            // placeholder until real play history exists
      "Alphabetical":    (items) => [...items].sort((a, b) => nameOf(a).localeCompare(nameOf(b))),
      "Creator":         (items) => [...items].sort((a, b) => creatorOf(a).localeCompare(creatorOf(b)) || nameOf(a).localeCompare(nameOf(b))),
    };

    const hrefOf = (item, kind) => kind === "book" ? `book?id=${item.id}` : kind === "artist" ? `artist?id=${item.id}` : kind === "album" ? `album?id=${item.id}` : kind === "track" ? `track?id=${item.id}` : `playlist?id=${item.id}`;
    const subOf = (item, kind) => kind === "book" ? `${item.author} · ${item.level}` : kind === "artist" ? `${item.followers} followers` : kind === "album" ? `${item.artist} · ${item.type}` : kind === "track" ? item.artist : `${item.kind === "personal" ? "Private" : "By " + item.creator} · ${item.tracks.length} lectures`;
    const cardFor = (item, kind) => kind === "track" ? `
      <a class="card card-w" href="${hrefOf(item, kind)}">
        <div class="card-art"><img src="${item.art}" alt="${item.title}" loading="lazy" /></div>
        <div class="card-title truncate">${item.title}</div><div class="card-sub truncate">${item.artist}</div>
      </a>` : cardHTML(item, kind);
    const rowFor = (item, kind) => `
      <a class="lib-row" href="${hrefOf(item, kind)}">
        <img class="${kind === "artist" ? "round" : ""}" src="${item.img || item.art || item.cover}" alt="" loading="lazy" />
        <span class="lib-row-text"><span class="lib-row-title truncate">${nameOf(item)}</span><span class="lib-row-sub truncate">${subOf(item, kind)}</span></span>
        <span class="lib-row-play" role="button" aria-label="Play" onclick="event.preventDefault();event.stopPropagation();${kind === "book" ? `location.href='${bookResumeHref(item)}'` : `toast('Playing ${nameOf(item).replace(/'/g, "")}')`}">${kind === "book" ? ICONS.book : ICONS.play}</span>
      </a>`;

    const SECTIONS = [
      { id: "lib-my",          kind: "playlist", items: () => myCollections(),       limit: 6, empty: { title: "No collections yet", body: "Create a private collection to keep lectures you want to come back to." } },
      { id: "lib-official",    kind: "playlist", items: () => officialCollections(), limit: 6 },
      { id: "lib-albums",      kind: "album",    items: () => ALBUMS,    limit: 6 },
      { id: "lib-artists",     kind: "artist",   items: () => ARTISTS,   limit: 6 },
      { id: "lib-my-2",        kind: "playlist", items: () => myCollections(),       empty: { title: "No collections yet", body: "Create a private collection to keep lectures you want to come back to." } },
      { id: "lib-official-2",  kind: "playlist", items: () => officialCollections() },
      { id: "lib-albums-2",    kind: "album",    items: () => ALBUMS },
      { id: "lib-artists-2",   kind: "artist",   items: () => ARTISTS },
      { id: "lib-books-ov",      kind: "book", items: () => publishedBooks(), limit: 6 },
      { id: "lib-books-reading", kind: "book", items: () => BookShelf.continueReading().map((x) => x.book), empty: { icon: "book", title: "Nothing in progress", body: "Open a book and it will wait for you here, right on the page you stopped." } },
      { id: "lib-books-shelf",   kind: "book", items: () => BookShelf.state().saved.map(bookById).filter(Boolean), empty: { icon: "library", title: "Your shelf is empty", body: "Save a book to keep it close. Use “Save to shelf” on any book." } },
      { id: "lib-books-dl",      kind: "book", items: () => BookShelf.state().downloaded.map(bookById).filter(Boolean), empty: { icon: "download", title: "No downloaded books", body: "Books you download as PDF are listed here." } },
      { id: "lib-liked",       kind: "track",    items: () => TRACKS.slice(0, 10), table: true },
      { id: "lib-downloads",   kind: "track",    items: () => TRACKS.filter(t => t.downloadable).slice(0, 10), table: true },
    ];
    // remember each container's original grid classes so Grid view can restore them
    SECTIONS.forEach(s => { s.el = document.getElementById(s.id); s.gridClass = s.el.className || "grid grid-6"; });

    function renderLibrary() {
      SECTIONS.forEach(s => {
        let items = SORTERS[sortBy](s.items());
        if (s.limit) items = items.slice(0, s.limit);
        if (!items.length && s.empty) { s.el.className = ""; s.el.innerHTML = emptyStateHTML({ icon: "layers", ...s.empty }); return; }
        if (view === "list") {
          s.el.className = s.table ? "" : "lib-list";
          s.el.innerHTML = s.table
            ? `<table class="track-table"><tbody>${items.map((t, i) => trackRowHTML(t, i, { album: true })).join("")}</tbody></table>`
            : items.map(i => rowFor(i, s.kind)).join("");
        } else {
          s.el.className = s.table ? "grid grid-6" : s.gridClass;
          s.el.innerHTML = items.map(i => cardFor(i, s.kind)).join("");
        }
      });
      document.getElementById("view-grid").classList.toggle("active", view === "grid");
      document.getElementById("view-list").classList.toggle("active", view === "list");
      document.getElementById("view-grid").setAttribute("aria-pressed", view === "grid");
      document.getElementById("view-list").setAttribute("aria-pressed", view === "list");
    }
    document.getElementById("lib-sort").addEventListener("change", (e) => { sortBy = e.target.value; renderLibrary(); });
    document.getElementById("view-grid").addEventListener("click", () => { view = "grid"; renderLibrary(); });
    document.getElementById("view-list").addEventListener("click", () => { view = "list"; renderLibrary(); });
    document.querySelectorAll("[data-new-collection]").forEach(b => b.addEventListener("click", () => { ensureOverlay(); openModal("create-playlist-modal"); }));
    document.addEventListener("shelf:change", renderLibrary);
    window.addEventListener("pageshow", renderLibrary);
    renderLibrary();
  </script>
@endverbatim
@endpush
