@extends('layouts.admin', ['active' => 'downloads', 'heading' => 'Downloads & storage'])

@section('title', 'Downloads — Ugandan Sheikhs Admin')

@section('content')
      <main class="admin-content">
        <div class="page-header"><div><h1 style="font-size:22px;">Downloads &amp; storage</h1><p>Platform-wide download activity and quotas.</p></div></div>

        <div class="grid grid-4" style="margin-bottom:28px;" id="dl-stat-cards"></div>

        <div class="section-header" style="margin-top:0;"><h2 style="font-size:16px;">Most Downloaded Lectures</h2></div>
        <table class="data-table">
          <thead><tr><th>Lecture</th><th>Sheikh</th><th>Downloads</th><th>Downloadable</th></tr></thead>
          <tbody id="downloads-table"></tbody>
        </table>

      
      </main>
@endsection

@push('scripts')
@verbatim
<script>
    initAdminPage("downloads", "Downloads & storage");
    document.getElementById("dl-stat-cards").innerHTML = `
      <div class="stat-card"><div class="label">Total Downloads</div><div class="value">${fmtCount(TRACKS.reduce((s,t)=>s+t.downloads,0))}</div><div class="delta up">+6.4% this week</div></div>
      <div class="stat-card"><div class="label">Storage Used</div><div class="value">412 GB</div><div class="delta up">of 1 TB</div></div>
      <div class="stat-card"><div class="label">Most Downloaded</div><div class="value" style="font-size:16px;">${[...TRACKS].sort((a,b)=>b.downloads-a.downloads)[0]?.title || "None yet"}</div></div>
      <div class="stat-card"><div class="label">Downloads Today</div><div class="value">2,140</div><div class="delta up">+3.1%</div></div>
    `;
    document.getElementById("downloads-table").innerHTML = [...TRACKS].sort((a,b)=>b.downloads-a.downloads).slice(0,12).map(t => `
      <tr><td>${t.title}</td><td>${t.artist}</td><td>${fmtCount(t.downloads)}</td><td>${t.downloadable ? '<span class="badge badge-success">Enabled</span>' : '<span class="badge badge-neutral">Disabled</span>'}</td></tr>`).join("");
  </script>
@endverbatim
@endpush
