@extends('layouts.app', ['active' => 'history'])

@section('title', 'Recently Played — Ugandan Sheikhs')

@section('content')
        <div class="page-header">
          <div><h1>Recently Played</h1><p>Your listening history across Ugandan Sheikhs.</p></div>
          <button class="btn btn-secondary" onclick="document.getElementById('history-groups').innerHTML='';document.getElementById('history-empty').style.display='flex';this.style.display='none';toast('Listening history cleared')">Clear History</button>
        </div>

        <div id="history-groups"></div>
        <div class="empty-state" id="history-empty" style="display:none;">
          <div class="icon-wrap"></div>
          <h3>No listening history</h3>
          <p>Lectures you play will show up here, grouped by when you played them.</p>
        </div>

      
@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("history");
    document.querySelector("#history-empty .icon-wrap").innerHTML = ICONS.clock;

    // Same information as the series page: lecture title, then the sheikh and the series it belongs to.
    function historyRow(t, time) {
      const series = seriesOf(t);
      const seriesName = series ? series.title : t.album;
      const seriesHref = series ? `album?id=${series.id}` : null;
      const seriesLink = seriesHref ? `<a href="${seriesHref}">${seriesName}</a>` : `<span>${seriesName}</span>`;
      return `<div class="hist-row">
        <img class="hist-art" src="${t.art}" alt="" />
        <div class="hist-main">
          <a class="hist-title truncate" href="track?id=${t.id}">${t.title}</a>
          <div class="hist-sub truncate"><a href="artist?id=${t.artistId}">${t.artist}</a><span class="hist-inline-series"> · ${seriesLink}</span></div>
        </div>
        <div class="hist-series truncate">${seriesLink}</div>
        <span class="hist-time">${time}</span>
        <button class="icon-btn hist-btn" title="Play" aria-label="Play" onclick="toast('Playing ${t.title.replace(/'/g,"")}')">${ICONS.play}</button>
        <button class="icon-btn hist-btn" title="More options" aria-label="More options" aria-haspopup="menu" data-menu="lecture:${t.id}">${ICONS.more}</button>
      </div>`;
    }

    const groups = [
      { label: "Today", tracks: TRACKS.slice(0,4), times: ["2:14 PM","11:02 AM","9:40 AM","8:15 AM"] },
      { label: "Yesterday", tracks: TRACKS.slice(4,8), times: ["9:50 PM","6:30 PM","1:12 PM","10:05 AM"] },
      { label: "This Week", tracks: TRACKS.slice(8,14), times: ["Mon","Mon","Sun","Sat","Sat","Fri"] },
      { label: "Earlier", tracks: TRACKS.slice(14,20), times: ["3 wks ago","3 wks ago","1 mo ago","1 mo ago","1 mo ago","2 mo ago"] },
    ];
    document.getElementById("history-groups").innerHTML = groups.map(g => `
      <div class="section-header" style="margin-top:32px;"><h2 style="font-size:17px;">${g.label}</h2></div>
      <div>${g.tracks.map((t,i)=>historyRow(t, g.times[i])).join("")}</div>
    `).join("");
  </script>
@endverbatim
@endpush
