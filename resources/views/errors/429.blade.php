@extends('errors.layout')

@section('title', 'Too Many Requests')

@section('content')
    <div class="code">429</div>
    <h1>Slow down a little</h1>
    <p>You've made too many requests in a short time. Wait a moment and try again.</p>
    <a class="btn btn-primary" href="{{ url('/') }}">Back to Home</a>
@endsection
