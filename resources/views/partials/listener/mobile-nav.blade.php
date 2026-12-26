<nav class="mobile-nav" id="shell-mobilenav">
  @foreach (config('navigation.mobile') as $item)
    <a class="{{ ($active ?? '') === $item['id'] ? 'active' : '' }}" href="{{ url($item['path']) }}">@icon($item['icon'])<span>{{ $item['label'] }}</span></a>
  @endforeach
</nav>
