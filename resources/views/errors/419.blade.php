@extends('errors.layout')

@section('title', 'Session Expired')

@section('content')
    <div class="code">419</div>
    <h1>Your session has expired</h1>
    <p>For your security, we signed you out after a period of inactivity. Sign back in to continue.</p>
    <a class="btn btn-primary" href="{{ url('/login') }}">Sign In Again</a>
@endsection
