@extends('layouts.app', ['active' => 'search'])

@section('title', 'Search — Ugandan Sheikhs')

@section('content')
        <div class="search-field" style="max-width:640px;margin-bottom:20px;">
          <svg viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
          <input id="page-search" type="text" placeholder="Search sheikhs, series, lectures and collections" autocomplete="off" />
        </div>

        <div class="chip-row" id="filter-chips" style="margin-bottom:24px;"></div>

        <div id="empty-search">
          <div id="recent-block">
            <div class="section-header" style="margin-top:0;"><h2>Recent Searches</h2><button class="see-all" onclick="clearRecentSearches()">Clear history</button></div>
            <div class="chip-grid" id="recent-list"></div>
          </div>

          <div class="section-header" id="trending-head"><h2>Trending Searches</h2></div>
          <div class="chip-grid" id="trending-searches"></div>

          <div class="section-header"><h2>Browse Topics</h2></div>
          <div class="topic-grid" id="genre-grid"></div>
        </div>

        <div id="results" style="display:none;">
          <div id="top-result"></div>
          <div id="filter-empty"></div>
          <div data-group="Lectures">
            <div class="section-header"><h2>Lectures</h2></div>
            <table class="track-table"><tbody id="result-songs"></tbody></table>
          </div>
          <div data-group="Sheikhs">
            <div class="section-header"><h2>Sheikhs</h2></div>
            <div class="grid grid-6" id="result-artists"></div>
          </div>
          <div data-group="Series">
            <div class="section-header"><h2>Series</h2></div>
            <div class="grid grid-6" id="result-albums"></div>
          </div>
          <div data-group="Books">
            <div class="section-header"><h2>Books</h2></div>
            <div class="grid grid-6" id="result-books"></div>
          </div>
          <div data-group="Collections">
            <div class="section-header"><h2>Collections</h2></div>
            <div class="grid grid-5" id="result-playlists"></div>
          </div>
        </div>

      
@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("search");

    const filterChips = document.getElementById("filter-chips");
    filterChips.innerHTML = ["All","Lectures","Sheikhs","Series","Books","Collections"].map((f,i)=>`<button class="chip ${i===0?"active":""}">${f}</button>`).join("");

    /* Type filter: chip text matches the data-group of each result block ("All" shows everything) */
    let searchFilter = "All", lastQuery = "", lastCounts = {};
    function applySearchFilter() {
      const top = document.getElementById("top-result");
      const noResultsAtAll = !!top.querySelector(".empty-state");
      document.querySelectorAll("#results [data-group]").forEach(g => {
        const wanted = searchFilter === "All" || g.dataset.group === searchFilter;
        // a group with no matches never shows (no empty headings), whatever the type filter
        g.style.display = wanted && lastCounts[g.dataset.group] > 0 ? "" : "none";
      });
      top.style.display = searchFilter === "All" || noResultsAtAll ? "" : "none";
      // chosen type has no matches (but other types do): say so instead of leaving the page blank
      const typeEmpty = searchFilter !== "All" && !noResultsAtAll && lastCounts[searchFilter] === 0;
      document.getElementById("filter-empty").innerHTML = typeEmpty ? emptyStateHTML({
        icon: "search", title: `No ${searchFilter.toLowerCase()} found`,
        body: `Nothing under ${searchFilter} matches "${escapeHTML(lastQuery)}". Try All to see other results.`,
      }) : "";
    }
    wireChips(filterChips, { onChange: (value) => { searchFilter = value; applySearchFilter(); } });

    /* Recent searches (prototype: in memory only, so a refresh brings the sample ones back).
       With nothing to show, the whole block, heading included, is hidden. */
    let recentSearches = ["Hamza Kayiira","Sincerity in Worship","Daily Reminders","Imaam Kyeyune"];
    function renderRecentSearches() {
      document.getElementById("recent-list").innerHTML = recentSearches.slice(0, 6).map(q=>`<button class="chip" onclick="runSearch(this.dataset.q)" data-q="${escapeHTML(q)}">${ICONS.clock}${escapeHTML(q)}</button>`).join("");
      document.getElementById("recent-block").style.display = recentSearches.length ? "" : "none";
      // the first visible heading shouldn't carry a big top gap
      document.getElementById("trending-head").style.marginTop = recentSearches.length ? "" : "0";
    }
    function clearRecentSearches() { recentSearches = []; renderRecentSearches(); toast("Search history cleared"); }
    renderRecentSearches();
    document.getElementById("trending-searches").innerHTML = ["Tafsir of Juz Amma","Salim Bbosa","Friday Khutbah","Foundations of Tawheed","Ramadan collections"].slice(0, 6).map(q=>`<button class="chip" onclick="runSearch('${q}')">${ICONS.trendingUp}${q}</button>`).join("");
    document.getElementById("genre-grid").innerHTML = GENRES.map(topicTileHTML).join("");

    function runSearch(q) {
      document.getElementById("page-search").value = q;
      const query = q.toLowerCase();
      const artists = ARTISTS.filter(a => a.name.toLowerCase().includes(query) || a.genre.toLowerCase().includes(query));
      const tracks = TRACKS.filter(t => t.title.toLowerCase().includes(query));
      const albums = ALBUMS.filter(a => a.title.toLowerCase().includes(query));
      const playlists = visibleCollections().filter(p => p.name.toLowerCase().includes(query));
      const books = publishedBooks().filter(b => `${b.title} ${b.titleAr} ${b.author} ${b.authorAr} ${b.topic}`.toLowerCase().includes(query));
      lastQuery = q;
      lastCounts = { Lectures: tracks.length, Sheikhs: artists.length, Series: albums.length, Books: books.length, Collections: playlists.length };

      if (!artists.length && !tracks.length && !albums.length && !playlists.length && !books.length) {
        document.getElementById("empty-search").style.display = "none";
        document.getElementById("results").style.display = "block";
        document.getElementById("top-result").innerHTML = `<div class="empty-state"><div class="icon-wrap">${ICONS.search}</div><h3>No results for "${escapeHTML(q)}"</h3><p>Try checking your spelling or searching for something more general.</p></div>`;
        ["result-songs","result-artists","result-albums","result-books","result-playlists"].forEach(id=>document.getElementById(id).innerHTML="");
        applySearchFilter();
        return;
      }

      document.getElementById("empty-search").style.display = "none";
      document.getElementById("results").style.display = "block";

      const top = artists[0] || albums[0] || tracks[0] || books[0];
      document.getElementById("top-result").innerHTML = top ? `
        <div class="section-header" style="margin-top:0;"><h2>Top Result</h2></div>
        <a class="card" href="${artists[0] ? 'artist?id='+artists[0].id : albums[0] ? 'album?id='+albums[0].id : tracks[0] ? 'track?id='+tracks[0].id : 'book?id='+books[0].id}" style="display:flex;gap:18px;align-items:center;padding:20px;max-width:420px;">
          <img src="${artists[0]?.img || albums[0]?.art || tracks[0]?.art || books[0]?.cover}" style="width:88px;height:88px;border-radius:${artists[0]?'50%':'10px'};object-fit:cover;" />
          <div><div class="card-title" style="font-size:19px;">${artists[0]?.name || albums[0]?.title || tracks[0]?.title || books[0]?.title}</div><div class="card-sub">${artists[0]?'Sheikh':albums[0]?'Series':tracks[0]?'Lecture':'Book'}</div></div>
        </a>` : "";

      document.getElementById("result-songs").innerHTML = tracks.slice(0,6).map((t,i)=>trackRowHTML(t,i,{album:true})).join("");
      document.getElementById("result-artists").innerHTML = artists.slice(0,6).map(a=>cardHTML(a,"artist")).join("");
      document.getElementById("result-albums").innerHTML = albums.slice(0,6).map(a=>cardHTML(a,"album")).join("");
      document.getElementById("result-books").innerHTML = books.slice(0,6).map(b=>cardHTML(b,"book")).join("");
      document.getElementById("result-playlists").innerHTML = playlists.slice(0,5).map(p=>cardHTML(p,"playlist")).join("");
      applySearchFilter();
    }

    document.getElementById("page-search").addEventListener("input", (e) => {
      if (e.target.value.trim()) runSearch(e.target.value.trim());
      else { document.getElementById("empty-search").style.display="block"; document.getElementById("results").style.display="none"; }
    });

    // Opened from the top-bar search (Enter / "See all results"): search?q=...
    const initialQuery = new URLSearchParams(location.search).get("q");
    if (initialQuery && initialQuery.trim()) runSearch(initialQuery.trim());
  </script>
@endverbatim
@endpush
