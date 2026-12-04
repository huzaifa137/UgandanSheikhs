@extends('admin.layout')
@section('title', $artist ? 'Edit sheikh' : 'Add sheikh')
@section('content')
<h2>{{ $artist ? 'Edit ' . $artist->name : 'Add sheikh' }}</h2>
<form class="card" method="post" action="{{ $artist ? route('admin.sheikhs.update', $artist->id) : route('admin.sheikhs.store') }}">
@csrf @if($artist) @method('PUT') @endif
@php $v = fn($k, $d = '') => old($k, $artist->$k ?? $d); @endphp
<label>Name *</label><input name="name" value="{{ $v('name') }}" required>
<div class="row"><div><label>Genre / field</label><input name="genre" value="{{ $v('genre', 'Islamic Studies') }}"></div>
<div><label>Status</label><select name="status"><option @selected($v('status', 'Published') === 'Published')>Published</option><option @selected($v('status') === 'Draft')>Draft</option></select></div></div>
<div class="row"><div><label>Country</label><input name="country" value="{{ $v('country', 'Uganda') }}"></div><div><label>City</label><input name="city" value="{{ $v('city') }}"></div></div>
<div class="row"><div><label>Followers (text, e.g. 12.4K)</label><input name="followers" value="{{ $v('followers', '0') }}"></div><div><label>Listeners</label><input name="listeners" value="{{ $v('listeners', '0') }}"></div></div>
<div class="row"><div><label>Photo (path like img/sheikhs/x.jpg, or https URL)</label><input name="img" value="{{ $v('img') }}"></div><div><label>Cover image</label><input name="cover" value="{{ $v('cover') }}"></div></div>
<label>Bio</label><textarea name="bio" rows="5">{{ $v('bio') }}</textarea>
<label><input type="checkbox" name="verified" value="1" style="width:auto" @checked($v('verified', false))> Verified</label>
<p style="margin-top:18px"><button type="submit">Save</button> <a class="btn ghost" href="{{ route('admin.sheikhs.index') }}">Cancel</a></p>
</form>
@endsection
