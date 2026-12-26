@extends('errors.layout')

@section('title', 'Page Not Found')

@section('content')
    <div class="code">404</div>
    <h1>This page wandered off-catalog</h1>
    <p>The lecture, series or page you're looking for doesn't exist, or may have been moved.</p>
    <div class="flex gap-12"><a class="btn btn-primary" href="{{ url('/') }}">Back to Home</a><button class="btn btn-secondary" onclick="history.back()">Go Back</button></div>
@endsection
