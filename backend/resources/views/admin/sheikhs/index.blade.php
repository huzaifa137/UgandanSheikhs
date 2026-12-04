@extends('admin.layout')
@section('title', 'Sheikhs')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px"><h2 style="margin:0">Sheikhs ({{ $sheikhs->count() }})</h2><a class="btn" href="{{ route('admin.sheikhs.create') }}">+ Add sheikh</a></div>
<div class="card"><table>
<tr><th>Name</th><th>Genre</th><th>Lectures</th><th>Status</th><th></th></tr>
@forelse($sheikhs as $s)
<tr><td><b>{{ $s->name }}</b>@if($s->verified) ✓@endif<br><small style="color:var(--mut)">{{ $s->id }}</small></td>
<td>{{ $s->genre }}</td><td>{{ $lectures[$s->id] ?? 0 }}</td>
<td><span class="tag {{ $s->status === 'Published' ? 'pub' : 'draft' }}">{{ $s->status }}</span></td>
<td style="white-space:nowrap">
<form class="inline" method="post" action="{{ route('admin.sheikhs.toggle', $s->id) }}">@csrf<button class="ghost" type="submit">{{ $s->status === 'Published' ? 'Unpublish' : 'Publish' }}</button></form>
<a class="btn ghost" href="{{ route('admin.sheikhs.edit', $s->id) }}">Edit</a>
<form class="inline" method="post" action="{{ route('admin.sheikhs.destroy', $s->id) }}" onsubmit="return confirm('Remove {{ e($s->name) }}? Their series and lectures leave the catalog too.')">@csrf @method('DELETE')<button class="danger" type="submit">Delete</button></form>
</td></tr>
@empty<tr><td colspan="5">No sheikhs yet.</td></tr>@endforelse
</table></div>
<p style="color:var(--mut)">Changes reach the app only after <b>Export catalog</b>, then committing the new <code>catalog.bundle.js</code> (new APK) and/or uploading <code>public/catalog.json</code> to the mirrors.</p>
@endsection
