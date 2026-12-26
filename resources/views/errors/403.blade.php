@extends('errors.layout')

@section('title', 'Access Denied')

@section('content')
    <div class="code">403</div>
    <h1>You don't have access to this page</h1>
    <p>Your account doesn't have permission to view this content. If you think this is a mistake, contact support.</p>
    <div class="flex gap-12"><a class="btn btn-primary" href="{{ url('/') }}">Back to Home</a><a class="btn btn-secondary" href="{{ url('/settings') }}">Account Settings</a></div>
@endsection
