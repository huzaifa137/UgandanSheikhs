@extends('layouts.app', ['active' => 'books'])

@section('title', 'Books — Ugandan Sheikhs')

@section('content')

@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("books");
    const all = publishedBooks();
    const featured = all.find((b) => b.featured) || all[0];
    const uniq = (xs) => [...new Set(xs)].sort();
    const sheikhOf = (b) => ARTISTS.find((a) => a.id === b.sheikhId);

    document.getElementById("content").innerHTML = `
      <div class="page-header">
        <div><h1>Books</h1><p>Open the book your sheikh is teaching, read it beside the lecture, and keep your own notes.</p></div>
      </div>

      ${featured ? `
      <section class="books-feature" aria-label="Featured book">
        <a class="books-feature-cover" href="book?id=${featured.id}"><img src="${featured.cover}" alt="Cover of ${escapeHTML(featured.title)}" /></a>
        <div>
          <div class="eyebrow">Featured book</div>
          <h2>${escapeHTML(featured.title)}</h2>
          <span class="ar-title ar" lang="ar">${featured.titleAr}</span>
          <p>${escapeHTML(featured.subtitle)}. Taught by ${escapeHTML(sheikhOf(featured)?.name || "")}${ALBUMS.some((a) => a.id === featured.seriesIds[0]) ? ` in the series “${escapeHTML(ALBUMS.find((a) => a.id === featured.seriesIds[0]).title)}”` : ""}.</p>
          <div class="follow-actions">
            <a class="btn btn-primary" id="feat-read" href="${bookResumeHref(featured)}">${ICONS.book}<span></span></a>
            <a class="btn btn-secondary" href="book?id=${featured.id}">About this book</a>
            ${shelfButtonHTML(featured, "btn btn-ghost")}
          </div>
        </div>
      </section>` : ""}

      <section id="reading-section" style="display:none;">
        <div class="section-header"><h2>Continue Reading</h2></div>
        <div class="rail" id="reading-rail"></div>
      </section>

      <div class="section-header" style="margin-bottom:0;"><h2>All Books</h2><span class="text-secondary" id="books-count" style="font-size:13px;"></span></div>
      <div class="books-toolbar">
        <input class="input" id="b-q" type="search" placeholder="Search by title, author or Arabic title" aria-label="Search books" />
        <select class="select" id="b-topic" aria-label="Topic"><option value="">All topics</option>${uniq(all.map((b) => b.topic)).map((t) => `<option>${t}</option>`).join("")}</select>
        <select class="select" id="b-level" aria-label="Level"><option value="">All levels</option>${uniq(all.map((b) => b.level)).map((t) => `<option>${t}</option>`).join("")}</select>
        <select class="select" id="b-sheikh" aria-label="Sheikh"><option value="">All sheikhs</option>${uniq(all.map((b) => b.sheikhId)).map((id) => `<option value="${id}">${escapeHTML(ARTISTS.find((a) => a.id === id)?.name || id)}</option>`).join("")}</select>
        <select class="select" id="b-sort" aria-label="Sort"><option value="popular">Most read</option><option value="new">Newest</option><option value="title">Title A–Z</option></select>
      </div>
      <div class="books-grid" id="books-grid"></div>
    `;

    function paintFeatured() {
      if (!featured) return;
      const p = BookShelf.progress(featured.id);
      document.querySelector("#feat-read span").textContent = p && printedOf(featured, p.page) >= 1 ? `Continue reading · p. ${printedOf(featured, p.page)}` : "Read now";
    }
    function paintReading() {
      const items = BookShelf.continueReading();
      document.getElementById("reading-section").style.display = items.length ? "" : "none";
      document.getElementById("reading-rail").innerHTML = items.map((x) => bookCardHTML(x.book)).join("");
    }
    function paintGrid() {
      const q = document.getElementById("b-q").value.trim().toLowerCase();
      const topic = document.getElementById("b-topic").value, level = document.getElementById("b-level").value;
      const sheikh = document.getElementById("b-sheikh").value, sort = document.getElementById("b-sort").value;
      let list = all.filter((b) =>
        (!q || `${b.title} ${b.titleAr} ${b.author} ${b.authorAr} ${b.subtitle}`.toLowerCase().includes(q)) &&
        (!topic || b.topic === topic) && (!level || b.level === level) && (!sheikh || b.sheikhId === sheikh));
      list = [...list].sort(sort === "title" ? (a, z) => a.title.localeCompare(z.title) : sort === "new" ? (a, z) => all.indexOf(z) - all.indexOf(a) : (a, z) => z.readers - a.readers);
      document.getElementById("books-count").textContent = `${list.length} book${list.length === 1 ? "" : "s"}`;
      document.getElementById("books-grid").innerHTML = list.length
        ? list.map(bookCardHTML).join("")
        : emptyStateHTML({ icon: "book", title: "No books match", body: "Try a different word, or clear the filters.", style: "grid-column:1/-1;" });
    }
    ["b-q", "b-topic", "b-level", "b-sheikh", "b-sort"].forEach((id) => document.getElementById(id).addEventListener(id === "b-q" ? "input" : "change", paintGrid));
    paintFeatured(); paintReading(); paintGrid();
    document.addEventListener("shelf:change", () => { paintFeatured(); });
    window.addEventListener("pageshow", () => { paintFeatured(); paintReading(); paintGrid(); });   // back from the reader
  </script>
@endverbatim
@endpush
