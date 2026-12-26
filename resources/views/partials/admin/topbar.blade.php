<header class="admin-topbar" id="admin-topbar">
  <button class="icon-btn admin-menu-btn" data-admin-menu aria-label="Open menu">@icon('menu')</button>
  <div class="admin-crumbs"><a href="{{ url('admin/dashboard') }}">Admin</a><span>/</span><h1>{{ $heading ?? '' }}</h1></div>
  <div class="admin-search" style="position:relative;">
    <div class="search-field" style="max-width:340px;">@icon('search')<input id="admin-search" placeholder="Search sheikhs, lectures, books, users…" autocomplete="off" aria-label="Search admin" /></div>
    <div class="menu" id="admin-search-menu" style="left:0;right:0;top:44px;min-width:320px;"></div>
  </div>
  <div class="topbar-right">
    <div style="position:relative;" id="admin-quick">
      <button class="btn btn-primary btn-sm" id="admin-quick-btn" aria-haspopup="menu">@icon('plus')<span>Quick Add</span></button>
      <div class="menu" id="admin-quick-menu" style="right:0;top:42px;min-width:210px;">
        <a class="menu-item" data-can="tracks" href="{{ url('admin/lecture-editor') }}">@icon('upload')New lecture</a>
        <a class="menu-item" data-can="albums" href="{{ url('admin/albums#add') }}">@icon('disc')Add series</a>
        <a class="menu-item" data-can="books" href="{{ url('admin/books#add') }}">@icon('book')Upload book</a>
        <a class="menu-item" data-can="artists" href="{{ url('admin/artists#add') }}">@icon('users')Add sheikh</a>
        <div class="menu-divider" data-can="featured"></div>
        <a class="menu-item" data-can="featured" href="{{ url('admin/featured') }}">@icon('star')Feature something</a>
      </div>
    </div>
      <div style="position:relative;">
      <button class="icon-btn" id="admin-theme-btn" aria-haspopup="menu" aria-label="Theme and colour" title="Theme and colour">@icon('contrast')</button>
      <div class="menu palette-menu" id="admin-theme-menu" role="menu">
        <h5>Theme</h5>
        <div class="palette-themes">
          <button type="button" class="palette-theme" data-theme-set="ocean" aria-pressed="false"><span class="sw t-ocean"></span>Royal Blue</button>
          <button type="button" class="palette-theme" data-theme-set="dark" aria-pressed="false"><span class="sw t-dark"></span>Emerald Night</button>
          <button type="button" class="palette-theme" data-theme-set="light" aria-pressed="false"><span class="sw t-light"></span>Ivory Light</button>
        </div>
        <h5>Accent colour</h5>
        <div class="palette-accents">
          <button type="button" class="accent-swatch swatch-default" data-accent-set="default" aria-pressed="false" title="Theme default" aria-label="Theme default"></button>
          <button type="button" class="accent-swatch" data-accent-set="coral" aria-pressed="false" title="Coral" aria-label="Coral" style="--swatch:#FF5A4E;"></button>
          <button type="button" class="accent-swatch" data-accent-set="gold" aria-pressed="false" title="Gold" aria-label="Gold" style="--swatch:#F6B73C;"></button>
          <button type="button" class="accent-swatch" data-accent-set="blue" aria-pressed="false" title="Sky blue" aria-label="Sky blue" style="--swatch:#5AA9FF;"></button>
          <button type="button" class="accent-swatch" data-accent-set="green" aria-pressed="false" title="Green" aria-label="Green" style="--swatch:#32C48D;"></button>
        </div>
        <div class="palette-sys"><span>Match my device</span><button type="button" class="switch" id="theme-system-switch" role="switch" aria-label="Match my device" onclick="Theme.set(Theme.get()==='system' ? document.documentElement.getAttribute('data-theme') : 'system')"></button></div>
      </div>
    </div>
    <div style="position:relative;">
      <button class="icon-btn" id="admin-bell-btn" style="position:relative;" aria-haspopup="menu">@icon('bell')</button>
      <div class="menu" id="admin-bell-menu" style="right:0;top:42px;min-width:290px;">
        <div class="nav-group-label" style="padding:6px 10px;">Needs attention</div>
      </div>
    </div>
    <div style="position:relative;">
      <button class="user-chip" id="admin-user-btn" aria-haspopup="menu" aria-label="Account menu"><img class="avatar" data-admin-avatar width="30" height="30" alt="" /></button>
      <div class="menu" id="admin-user-menu" style="right:0;top:44px;min-width:250px;">
        <div class="nav-group-label" style="padding:6px 10px;"><span data-admin-name></span> <span class="role-pill" style="margin-left:6px;" data-admin-role></span></div>
        <a class="menu-item" data-can="settings" href="{{ url('admin/settings') }}">@icon('settings')Settings</a>
        <a class="menu-item" href="{{ url('/') }}" target="_blank" rel="noopener">@icon('eye')View listener site</a>
        <a class="menu-item" href="{{ url('admin/password') }}">@icon('lock')Change password</a>
        <div class="menu-divider"></div>
        <a class="menu-item danger" href="{{ url('admin/login') }}" data-admin-logout>@icon('logout')Sign out</a>
      </div>
    </div>
  </div>
</header>
