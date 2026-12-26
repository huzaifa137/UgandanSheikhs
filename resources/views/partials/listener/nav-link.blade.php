<a class="nav-link {{ ($active ?? '') === $item['id'] ? 'active' : '' }}" href="{{ url($item['path']) }}">@icon($item['icon'])<span>{{ $item['label'] }}</span></a>
