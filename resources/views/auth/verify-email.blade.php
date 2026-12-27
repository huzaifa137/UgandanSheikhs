@extends('layouts.base')

@section('title', 'Verify Email — Ugandan Sheikhs')

@section('body')

  <div class="error-page">
    <span class="logo-mark" style="width:96px;height:96px;margin-bottom:18px;"><img class="logo-blue" src="{{ asset('img/logo-mark-blue.png') }}" alt="" /><img class="logo-green" src="{{ asset('img/logo-mark-green.png') }}" alt="" /></span>
    <div class="icon-wrap" style="width:64px;height:64px;border-radius:50%;background:var(--accent-soft);color:var(--accent);display:flex;align-items:center;justify-content:center;margin-bottom:20px;" id="verify-icon"></div>
    <h1>Verify your email</h1>
    @if ($listener->hasVerifiedEmail())
      <p><strong>{{ $listener->email }}</strong> is verified.</p>
      <a class="btn btn-primary" href="{{ url('/') }}">Continue to Ugandan Sheikhs</a>
    @else
      <p>We sent a confirmation link to <strong>{{ $listener->email }}</strong>. Click it to activate your account.</p>
      <div class="flex gap-12">
        <form data-ajax="email/resend" data-wait="Sending…"><button class="btn btn-secondary" type="submit">Resend Email</button></form>
        <a class="btn btn-primary" href="{{ url('/') }}">Continue to Ugandan Sheikhs</a>
      </div>
      <button type="button" class="link-btn" data-listener-logout style="margin-top:18px;">Sign out</button>
    @endif
  </div>
<script src="{{ asset('js/icons.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
<script src="{{ asset('js/account.js') }}"></script>
@verbatim
<script>document.getElementById("verify-icon").innerHTML = ICONS.mail;</script>
@endverbatim
@endsection
