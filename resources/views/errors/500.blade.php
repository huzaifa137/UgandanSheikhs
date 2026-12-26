@extends('errors.layout')

@section('title', 'Server Error')

@section('content')
    <div class="code">500</div>
    <h1>Something went wrong on our end</h1>
    <p>Our team has been notified. Try refreshing the page in a moment.</p>
    <div class="flex gap-12"><button class="btn btn-primary" onclick="location.reload()">Try Again</button><a class="btn btn-secondary" href="{{ url('/') }}">Back to Home</a></div>
@endsection
