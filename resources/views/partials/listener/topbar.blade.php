<header class="topbar" id="shell-topbar">
  <div class="nav-arrows">
    <button class="icon-btn" onclick="history.back()" aria-label="Back">@icon('chevLeft')</button>
    <button class="icon-btn" onclick="history.forward()" aria-label="Forward">@icon('chevRight')</button>
  </div>
  <div class="search-field" role="search">
    @icon('search')
    <input id="global-search" type="text" placeholder="Search sheikhs, series, lectures and collections" autocomplete="off" enterkeyhint="search" aria-label="Search sheikhs, series, lectures and collections" />
    <button type="button" class="search-close" id="search-close" aria-label="Close search">@icon('x')</button>
    <div class="menu" id="search-autocomplete" style="left:0;right:0;top:44px;"></div>
  </div>
  <div class="topbar-right">
    <button class="icon-btn theme-toggle" data-theme-toggle aria-label="Switch theme">@icon('moon')@icon('ocean')@icon('sun')</button>
    <span class="status-pill online" id="status-pill" role="button" tabindex="0" aria-label="Online — click to simulate offline mode">
      <span class="status-dot"></span>Online
    </span>
    <button class="icon-btn" id="notif-btn" aria-label="Notifications" style="position:relative;">
      @icon('bell')
      <span style="position:absolute;top:5px;right:6px;width:7px;height:7px;border-radius:50%;background:var(--accent);"></span>
    </button>
    <div style="position:relative;">
      <button class="user-chip" id="user-menu-btn">
        <img class="avatar" data-user-avatar width="30" height="30" alt="" />
        <span class="name" data-user-name></span>
        @icon('chevDown')
      </button>
      <div class="menu" id="user-menu" style="right:0;top:44px;">
        <a class="menu-item" href="{{ url('profile') }}">@icon('users')Profile</a>
        <a class="menu-item" href="{{ url('library') }}">@icon('library')My Library</a>
        <a class="menu-item" href="{{ url('downloads') }}">@icon('download')Downloads</a>
        <a class="menu-item" href="{{ url('settings') }}">@icon('settings')Settings</a>
        <a class="menu-item" href="{{ url('help') }}">@icon('help')Help</a>
        <div class="menu-divider"></div>
        @if ($listener ?? null)
          <button type="button" class="menu-item danger" data-listener-logout>@icon('logout')Sign Out</button>
        @else
          <a class="menu-item" href="{{ url('login') }}">@icon('logout')Sign In</a>
        @endif
      </div>
    </div>
  </div>
</header>
