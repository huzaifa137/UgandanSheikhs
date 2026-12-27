{{-- Sign-in, register and password screens. --}}
@extends('layouts.base')

@push('head')
<script src="{{ asset('js/password-toggle.js') }}" defer></script>
@endpush

@section('body')
  <div class="auth-shell">
    <div class="auth-visual">
      <img class="auth-pattern" src="{{ asset('img/pattern-auth.svg') }}" alt="" />
      <div class="auth-brand">
        <span class="logo-mark auth-logo"><img class="logo-blue" src="{{ asset('img/logo-mark-blue.png') }}" alt="" /><img class="logo-green" src="{{ asset('img/logo-mark-green.png') }}" alt="" /></span>
        <div class="auth-brand-name">Ugandan Sheikhs</div>
        <p class="quote">@yield('quote')</p>
      </div>
    </div>
    <div class="auth-form-wrap">
      <div class="auth-form">
        <a class="auth-form-brand" href="{{ url('/') }}" style="display:inline-flex;align-items:center;gap:9px;margin-bottom:36px;">
          <span class="logo-mark"><img class="logo-blue" src="{{ asset('img/logo-mark-blue.png') }}" alt="" width="36" height="36" /><img class="logo-green" src="{{ asset('img/logo-mark-green.png') }}" alt="" width="36" height="36" /></span>
          <span style="font-family:var(--font-display);font-weight:600;font-size:18px;">Ugandan Sheikhs</span>
        </a>

@yield('content')
      </div>
    </div>
  </div>
  <script src="{{ asset('js/account.js') }}"></script>
  @stack('scripts')
@endsection
