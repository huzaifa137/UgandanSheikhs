<aside class="sidebar" id="shell-sidebar">
  <a class="sidebar-logo" href="{{ url('/') }}">
    @include('partials.logo-small')
    <span class="word">Ugandan Sheikhs</span>
  </a>
  <nav class="nav-group">
    @foreach (config('navigation.primary') as $item)
      @include('partials.listener.nav-link')
    @endforeach
  </nav>
  <div class="nav-group">
    <div class="nav-group-label">Your Library</div>
    @foreach (config('navigation.library') as $item)
      @include('partials.listener.nav-link')
    @endforeach
  </div>
  <div class="nav-group">
    <div class="nav-group-label">Collections</div>
    <div class="playlist-nav" id="shell-collections">
      <button class="nav-link" id="create-playlist-btn" style="width:100%;">@icon('plus')<span>Create Collection</span></button>
    </div>
  </div>
  <div class="sidebar-bottom">
    <a class="nav-link" href="{{ url('settings') }}">@icon('settings')<span>Settings</span></a>
    <a class="nav-link {{ ($active ?? '') === 'help' ? 'active' : '' }}" href="{{ url('help') }}">@icon('help')<span>Help</span></a>
  </div>
</aside>
