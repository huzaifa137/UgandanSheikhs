@extends('layouts.app', ['active' => 'profile'])

@section('title', 'Profile — Ugandan Sheikhs')

@section('content')
        <div class="entity-hero">
          <div class="entity-hero-bg" style="background-image:url('{{ asset('img/pattern-cover.svg') }}');"></div>
          <div class="entity-hero-body">
            <img class="entity-hero-art round" id="profile-avatar" alt="Profile avatar" />
            <div class="entity-hero-info">
              <div class="kind">@<span id="profile-username"></span></div>
              <h1 id="profile-name"></h1>
              <div class="entity-hero-meta">
                <span id="profile-followers"></span><span>·</span><span id="profile-following"></span>
              </div>
            </div>
          </div>
          <div class="entity-hero-actions">
            <button class="btn btn-secondary" onclick="location.href='settings'">${''}<span>Edit Profile</span></button>
          </div>
        </div>

        <p class="text-secondary" style="max-width:56ch;margin:20px 0 32px;" id="profile-bio"></p>

        <div class="section-header" style="margin-top:0;"><h2>Favorite Sheikhs</h2></div>
        <div class="rail" id="profile-artists"></div>

        <div class="section-header"><h2>Public Collections</h2></div>
        <div id="profile-playlists"></div>

        <div class="section-header"><h2>Recently Played</h2></div>
        <div class="rail" id="profile-recent"></div>

      
@endsection

@push('scripts')
@verbatim
<script>
    initAppPage("profile");
    document.getElementById("profile-avatar").src = CURRENT_USER.avatar;
    document.getElementById("profile-username").textContent = CURRENT_USER.username;
    document.getElementById("profile-name").textContent = CURRENT_USER.name;
    document.getElementById("profile-followers").textContent = CURRENT_USER.followers + " followers";
    document.getElementById("profile-following").textContent = CURRENT_USER.following + " following";
    document.getElementById("profile-bio").textContent = CURRENT_USER.bio;
    document.querySelector(".entity-hero-actions .btn-secondary").innerHTML = ICONS.edit + "<span>Edit Profile</span>";

    document.getElementById("profile-artists").innerHTML = ARTISTS.slice(0,8).map(a=>cardHTML(a,"artist")).join("");
    document.getElementById("profile-playlists").innerHTML = emptyStateHTML({ icon: "layers", title: "No public collections", body: "Collections you create are private and only visible to you." });
    document.getElementById("profile-recent").innerHTML = TRACKS.slice(0,8).map(t => `
      <div class="card card-w"><div class="card-art"><img src="${t.art}" alt="${t.title}"/><span class="card-play">${ICONS.play}</span></div><div class="card-title truncate">${t.title}</div><div class="card-sub truncate">${t.artist}</div></div>`).join("");
  </script>
@endverbatim
@endpush
