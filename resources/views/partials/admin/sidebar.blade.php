<aside class="admin-sidebar" id="admin-sidebar">
  <a class="sidebar-logo" href="{{ url('admin/dashboard') }}">
    @include('partials.logo-small')
    <span class="word">Ugandan Sheikhs</span>
    <span class="badge badge-neutral" style="margin-left:auto;">Admin</span>
  </a>
  <nav class="nav-group admin-nav" style="flex:1;overflow-y:auto;">
    @foreach (config('navigation.admin') as $group => $items)
      <div class="nav-group-label" data-group="{{ $loop->index }}">{{ $group }}</div>
      @foreach ($items as $item)
        <a class="nav-link {{ ($active ?? '') === $item['id'] ? 'active' : '' }}" href="{{ url($item['path']) }}" data-page="{{ $item['id'] }}" data-in-group="{{ $loop->parent->index }}" @isset($item['badge']) data-badge="{{ $item['badge'] }}" @endisset>@icon($item['icon'])<span>{{ $item['label'] }}</span></a>
      @endforeach
    @endforeach
  </nav>
  <div class="sidebar-bottom">
    <div class="user-chip" style="width:100%;">
      <img class="avatar" data-admin-avatar width="30" height="30" alt="" />
      <span class="name" style="min-width:0;"><span class="truncate" style="display:block;" data-admin-name></span><span style="display:block;font-size:11px;color:var(--text-tertiary);" data-admin-role></span></span>
    </div>
    <a class="nav-link" href="{{ url('admin/login') }}" data-admin-logout>@icon('logout')<span>Sign out</span></a>
  </div>
</aside>
