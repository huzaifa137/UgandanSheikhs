@extends('errors.layout')

@section('title', 'Under Maintenance')

@section('content')
    <div class="code">503</div>
    <h1>Ugandan Sheikhs is undergoing maintenance</h1>
    <p>We're making some improvements behind the scenes. We'll be back shortly — thanks for your patience.</p>
    <button class="btn btn-primary" onclick="location.reload()">Check Again</button>
@endsection
