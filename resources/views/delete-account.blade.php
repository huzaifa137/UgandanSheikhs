@extends('layouts.app', ['active' => ''])

@section('title', 'Delete your account — Ugandan Sheikhs')

@section('content')
  <div class="settings-section active" style="max-width:60ch;">
    <h2>Delete your account</h2>
    @if (request()->boolean('deleted') && ! $listener)
      <p class="desc">Your account has been deleted. You can keep listening and reading without one.</p>
    @else
      <p class="desc">Deleting removes your name, username, e-mail and password, and signs you out on every device. It cannot be undone.</p>
      @if ($listener)
        <p class="desc">Signed in as <strong>{{ $listener->email }}</strong>.</p>
        @include('partials.listener.delete-form')
      @else
        <p class="desc"><a href="{{ url('login') }}" style="color:var(--accent);font-weight:600;">Sign in</a>, then return to this page. Forgot your password? <a href="{{ url('forgot-password') }}" style="color:var(--accent);font-weight:600;">Reset it first</a>.</p>
        <p class="desc">If you cannot get in, write to <a href="mailto:{{ config('app.support_email') }}" style="color:var(--accent);font-weight:600;">{{ config('app.support_email') }}</a> from the e-mail on your account and ask for it to be deleted.</p>
      @endif
    @endif
  </div>
@endsection

@push('scripts')
<script src="{{ asset('js/password-toggle.js') }}" defer></script>
<script>initAppPage("");</script>
@endpush
