@extends('layouts.app', ['active' => 'help'])

@section('title', 'Help Center — Ugandan Sheikhs')

@push('styles')
@verbatim
<style>
  .help-hero{background:var(--bg-raised);border:1px solid var(--border-subtle);border-radius:var(--radius-lg);padding:36px 32px;margin-bottom:28px;text-align:center;}
  .help-hero h1{font-size:var(--fs-page);margin:6px 0 8px;}
  .help-hero p{color:var(--text-secondary);max-width:52ch;margin:0 auto 20px;}
  .help-hero .search-field{max-width:560px;margin:0 auto;}
  .help-cats{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px;margin-bottom:8px;}
  .help-cat{display:flex;align-items:center;gap:14px;text-align:left;padding:14px 16px;border-radius:var(--radius-md);background:var(--surface-1);border:1px solid var(--border-subtle);color:var(--text-primary);transition:border-color var(--dur-base) var(--ease),background var(--dur-base) var(--ease);}
  .help-cat:hover{background:var(--surface-2);border-color:color-mix(in srgb,var(--accent-2) 55%,transparent);}
  .help-cat.active{border-color:var(--accent);background:var(--accent-soft);}
  .help-cat-ico{flex-shrink:0;width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--accent-2);border:1px solid color-mix(in srgb,var(--accent-2) 45%,transparent);}
  .help-cat-ico svg{width:20px;height:20px;}
  .help-cat strong{display:block;font-size:14.5px;}
  .help-cat small{color:var(--text-secondary);font-size:12px;}
  .faq-list{display:flex;flex-direction:column;gap:10px;}
  .faq{background:var(--surface-1);border:1px solid var(--border-subtle);border-radius:var(--radius-md);}
  .faq[open]{border-color:var(--border-strong);}
  .faq summary{list-style:none;cursor:pointer;display:flex;align-items:center;gap:12px;padding:15px 16px;font-weight:600;font-size:14.5px;}
  .faq summary::-webkit-details-marker{display:none;}
  .faq summary .q{flex:1;min-width:0;}
  .faq summary .tag{font-size:11px;font-weight:600;color:var(--text-tertiary);white-space:nowrap;}
  .faq summary .chev{width:18px;height:18px;flex-shrink:0;color:var(--text-tertiary);transition:transform var(--dur-base) var(--ease);}
  .faq[open] summary .chev{transform:rotate(180deg);}
  .faq summary:focus-visible{outline:2px solid var(--accent);outline-offset:2px;border-radius:var(--radius-md);}
  .faq-body{padding:0 16px 16px;color:var(--text-secondary);font-size:14px;line-height:1.65;}
  .faq-body ol,.faq-body ul{margin:8px 0 0 20px;}
  .faq-body li{margin-bottom:4px;}
  .faq-body a{color:var(--accent);text-decoration:underline;}
  .faq-foot{display:flex;align-items:center;gap:10px;margin-top:14px;font-size:12.5px;color:var(--text-tertiary);}
  .faq-foot button{color:var(--accent);font-weight:600;font-size:12.5px;}
  .faq mark{background:var(--accent-2-soft);color:inherit;border-radius:3px;padding:0 2px;}
  .help-contact{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;}
  .help-contact .card{padding:18px;display:flex;flex-direction:column;gap:8px;align-items:flex-start;}
  .help-contact h3{font-size:16px;}
  .help-contact p{color:var(--text-secondary);font-size:13.5px;flex:1;}
  .help-note{display:flex;gap:10px;align-items:flex-start;font-size:13px;color:var(--text-secondary);margin-top:18px;}
  .help-note svg{width:16px;height:16px;flex-shrink:0;margin-top:2px;color:var(--accent-2);}
  @media (max-width:640px){
    .help-hero{padding:26px 18px;}
    .help-cats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
    .help-cat{flex-direction:column;align-items:flex-start;gap:10px;padding:12px;}
    .faq summary .tag{display:none;}
  }
</style>
@endverbatim
@endpush

@section('content')
        <section class="help-hero">
          <span class="eyebrow">Help Center</span>
          <h1>Assalamu alaikum, how can we help?</h1>
          <p>Find quick answers about listening, downloads, collections and your account, or tell us about a problem.</p>
          <div class="search-field" role="search">
            <svg viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <input id="help-search" type="search" placeholder="Search help, e.g. download, offline, password" autocomplete="off" aria-label="Search help" />
          </div>
        </section>

        <div class="section-header" style="margin-top:0;"><h2>Browse by topic</h2></div>
        <div class="help-cats" id="help-cats"></div>

        <div class="section-header"><h2 id="faq-title">Popular questions</h2><button type="button" class="see-all" id="faq-reset" hidden>Show all</button></div>
        <div class="faq-list" id="faq-list"></div>
        <div id="faq-empty"></div>

        <div class="section-header" id="contact"><h2>Still need help?</h2></div>
        <div class="help-contact">
          <div class="card">
            <h3>Report a problem</h3>
            <p>Something not playing, a wrong detail, or content that concerns you? Tell us in your own words and our team will review it.</p>
            <button type="button" class="btn btn-primary" id="help-report"></button>
          </div>
          <div class="card">
            <h3>Send us a message</h3>
            <p>Have a question, a suggestion or a lecture you would like to see on Ugandan Sheikhs? We read every message.</p>
            <button type="button" class="btn btn-secondary" id="help-message"></button>
          </div>
          <div class="card">
            <h3>Your settings</h3>
            <p>Audio quality, download rules, notifications and offline options are all managed from Settings.</p>
            <a class="btn btn-outline" href="{{ url('settings') }}" id="help-settings"></a>
          </div>
        </div>
        <p class="help-note" id="help-note"></p>

      
@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("help");

    /* Help content. In Laravel this becomes a help_articles table (category, question, answer, sort),
       so the admin team can edit answers without touching code. Answers are trusted HTML. */
    const HELP_CATS = [
      { id: "start",     name: "Getting started",     hint: "First steps",              icon: "sparkle" },
      { id: "listening", name: "Listening & player",  hint: "Play, queue, series",      icon: "play" },
      { id: "downloads", name: "Downloads & offline", hint: "Listen without internet",  icon: "download" },
      { id: "library",   name: "Library & collections", hint: "Save and organise",      icon: "library" },
      { id: "account",   name: "Account & privacy",   hint: "Profile, password, data",  icon: "users" },
      { id: "problems",  name: "Problems & reports",  hint: "When something is wrong",  icon: "flag" },
    ];
    const HELP_FAQ = [
      { c: "start", q: "What is Ugandan Sheikhs?", a: "Ugandan Sheikhs is a place to listen to, follow and download beneficial Islamic lectures from sheikhs across Uganda. Lectures are grouped into <strong>series</strong> and <strong>topics</strong> such as Aqeedah, Fiqh, Hadith and Tafsir." },
      { c: "start", q: "How do I find a lecture?", a: "Use the search bar at the top of any page, or open <a href=\"discover\">Discover</a> to browse by topic or by moment (for example Morning, Commute or Friday). <a href=\"search\">Browse</a> also lists every topic." },
      { c: "start", q: "Do I need an account?", a: "An account lets you follow sheikhs, like lectures, build private collections and keep your downloads and history. You can create one from the <a href=\"register\">Sign up</a> page." },
      { c: "start", q: "What is the difference between a series, a lecture and a collection?", a: "A <strong>lecture</strong> is a single talk. A <strong>series</strong> is a set of lectures by a sheikh on one subject. A <strong>collection</strong> is a list of lectures grouped by you, or by the Ugandan Sheikhs team." },
      { c: "listening", q: "How do I add a lecture to my queue?", a: "Tap the <strong>⋯</strong> (more options) button next to any lecture and choose <em>Play next</em> or <em>Add to queue</em>. Open the queue from the player bar to reorder what is coming up." },
      { c: "listening", q: "A lecture will not play. What can I do?", a: "<ol><li>Check that you are online (the status shows at the top of the page).</li><li>Refresh the page and try again.</li><li>Try a different lecture to see if the problem is with one file.</li><li>If it still fails, use <em>Report a problem</em> from the lecture's ⋯ menu so we can fix it.</li></ol>" },
      { c: "listening", q: "Can I change the audio quality or playback behaviour?", a: "Yes. Open <a href=\"settings\">Settings</a> and choose <em>Audio Quality</em> or <em>Playback</em>. Lower quality uses less data on mobile networks." },
      { c: "listening", q: "How do I change the look of the app?", a: "Use the theme button at the top right to switch between Dark, Royal Blue and Light, or choose a theme under <em>Appearance</em> in Settings." },
      { c: "downloads", q: "How do I download a lecture for offline listening?", a: "Tap the download icon next to a lecture, or open the ⋯ menu and choose <em>Download</em>. On a series page, <em>Download</em> saves every available lecture at once. Progress appears on the <a href=\"downloads\">Downloads</a> page." },
      { c: "downloads", q: "Why is a lecture marked “Streaming only”?", a: "Some lectures are shared for streaming only at the request of the publisher or sheikh, so they cannot be downloaded." },
      { c: "downloads", q: "Where do I find what I have downloaded?", a: "Open <a href=\"downloads\">Downloads</a> to manage files, or <a href=\"offline\">Offline Lectures</a> to see what you can play without internet." },
      { c: "downloads", q: "A download is stuck or failed.", a: "Check your connection, then open <a href=\"downloads\">Downloads</a> and retry the failed item. If storage on your device is full, remove older downloads first." },
      { c: "library", q: "How do collections work?", a: "There are two kinds. <strong>Collections you create</strong> are private: only you can see them. <strong>Ugandan Sheikhs collections</strong> are created by our team and are visible to everyone. Create yours from the sidebar with <em>Create Collection</em>." },
      { c: "library", q: "Can other people see my collections?", a: "No. Collections you create are private to you and never appear on your public profile, in search or on any sheikh's page." },
      { c: "library", q: "How do I follow a sheikh?", a: "Open a sheikh's page and tap <em>Follow</em>. Followed sheikhs appear under <a href=\"following\">Following</a> and in your library." },
      { c: "account", q: "How do I change my name, email or password?", a: "Go to <a href=\"settings\">Settings</a> and open <em>Account</em>. If you forgot your password, use <a href=\"forgot-password\">Forgot password</a> on the sign-in page." },
      { c: "account", q: "How do I control notifications?", a: "In <a href=\"settings\">Settings</a> choose <em>Notifications</em> to decide which updates you receive, such as new lectures from sheikhs you follow." },
      { c: "account", q: "What information can others see about me?", a: "Your public profile shows your name and the sheikhs you follow. Your collections, history and downloads stay private. Adjust options under <em>Privacy</em> in Settings." },
      { c: "problems", q: "How do I report a problem with a lecture, series or sheikh page?", a: "Tap the <strong>⋯</strong> button on the item and choose <em>Report a problem</em>. Write what is wrong; we automatically note which page you were on so we can find it quickly." },
      { c: "problems", q: "How do I report an inappropriate comment?", a: "Under the comment, tap <em>Report</em>, choose a reason and add a short message. Our team reviews every report." },
      { c: "problems", q: "I found incorrect Islamic content. What should I do?", a: "Please report it right away with <em>Report a problem</em> and choose <em>Incorrect or misleading content</em>. Mention the lecture and the part you are concerned about." },
    ];

    const catName = (id) => HELP_CATS.find(c => c.id === id).name;
    const els = { cats: document.getElementById("help-cats"), list: document.getElementById("faq-list"), empty: document.getElementById("faq-empty"), search: document.getElementById("help-search"), title: document.getElementById("faq-title"), reset: document.getElementById("faq-reset") };
    let activeCat = null;

    const plain = (html) => html.replace(/<[^>]+>/g, " ").replace(/\s+/g, " ");
    const hi = (text, q) => { const s = escapeHTML(text); if (!q) return s; const i = text.toLowerCase().indexOf(q); return i < 0 ? s : escapeHTML(text.slice(0, i)) + "<mark>" + escapeHTML(text.slice(i, i + q.length)) + "</mark>" + escapeHTML(text.slice(i + q.length)); };

    function renderCats() {
      els.cats.innerHTML = HELP_CATS.map(c => {
        const n = HELP_FAQ.filter(f => f.c === c.id).length;
        return `<button type="button" class="help-cat ${activeCat === c.id ? "active" : ""}" data-cat="${c.id}" aria-pressed="${activeCat === c.id}">
          <span class="help-cat-ico">${ICONS[c.icon]}</span><span><strong>${c.name}</strong><small>${n} article${n === 1 ? "" : "s"} · ${c.hint}</small></span></button>`;
      }).join("");
    }

    function renderFaq(openFirst) {
      const q = els.search.value.trim().toLowerCase();
      let items = HELP_FAQ.filter(f => (!activeCat || f.c === activeCat) && (!q || f.q.toLowerCase().includes(q) || plain(f.a).toLowerCase().includes(q)));
      if (!q && !activeCat) items = items.filter((f, i, all) => all.findIndex(x => x.c === f.c) === i || i % 4 === 0).slice(0, 8);   // "popular" = a spread across topics
      els.title.textContent = q ? `Results for “${els.search.value.trim()}”` : activeCat ? catName(activeCat) : "Popular questions";
      els.reset.hidden = !(q || activeCat);
      els.list.innerHTML = items.map((f, i) => `
        <details class="faq" ${(q && items.length <= 3) || (openFirst && i === 0 && activeCat) ? "open" : ""}>
          <summary><span class="q">${hi(f.q, q)}</span><span class="tag">${catName(f.c)}</span><span class="chev">${ICONS.chevDown}</span></summary>
          <div class="faq-body">${f.a}
            <div class="faq-foot"><span>Was this helpful?</span><button type="button" data-vote="yes">Yes</button><button type="button" data-vote="no">No</button></div>
          </div>
        </details>`).join("");
      els.empty.innerHTML = items.length ? "" : emptyStateHTML({ icon: "search", title: "No answers found", body: `We couldn't find anything for “${escapeHTML(els.search.value.trim())}”. Try another word, or tell us what you need below.` });
    }

    els.cats.addEventListener("click", (e) => {
      const b = e.target.closest("[data-cat]"); if (!b) return;
      activeCat = activeCat === b.dataset.cat ? null : b.dataset.cat;
      els.search.value = ""; renderCats(); renderFaq(true);
      if (activeCat) { history.replaceState(null, "", "#" + activeCat); document.getElementById("faq-title").scrollIntoView({ behavior: "smooth", block: "start" }); }
      else history.replaceState(null, "", location.pathname);
    });
    els.search.addEventListener("input", () => { activeCat = null; renderCats(); renderFaq(); });
    els.reset.addEventListener("click", () => { els.search.value = ""; activeCat = null; renderCats(); renderFaq(); history.replaceState(null, "", location.pathname); });
    els.list.addEventListener("click", (e) => {
      const v = e.target.closest("[data-vote]"); if (!v) return;
      v.closest(".faq-foot").innerHTML = `<span>${v.dataset.vote === "yes" ? "Jazakallahu khayran for your feedback." : "Sorry about that. Please use “Send us a message” below and we will improve this answer."}</span>`;
    });

    // contact actions reuse the Report a problem modal (stored for admin/reports)
    document.getElementById("help-report").innerHTML = `${ICONS.flag}<span>Report a problem</span>`;
    document.getElementById("help-message").innerHTML = `${ICONS.message}<span>Send a message</span>`;
    document.getElementById("help-settings").innerHTML = `${ICONS.settings}<span>Open Settings</span>`;
    document.getElementById("help-report").addEventListener("click", () => openReport({ kind: "Problem", title: "General problem", sub: "Reported from the Help Center", source: "Help Center" }));
    document.getElementById("help-message").addEventListener("click", () => openReport({ kind: "Message", title: "Message to the team", sub: "Question or suggestion", source: "Help Center" }));
    document.getElementById("help-note").innerHTML = `${ICONS.help}<span>Our team reviews messages and reports as soon as possible. For urgent concerns about content, please use “Report a problem” so it reaches us straight away.</span>`;

    // deep link: help#downloads opens that topic
    const hash = location.hash.slice(1);
    if (HELP_CATS.some(c => c.id === hash)) activeCat = hash;
    renderCats(); renderFaq(!!activeCat);
    window.addEventListener("hashchange", () => {
      const h = location.hash.slice(1);
      activeCat = HELP_CATS.some(c => c.id === h) ? h : null;
      els.search.value = ""; renderCats(); renderFaq(!!activeCat);
    });
  </script>
@endverbatim
@endpush
