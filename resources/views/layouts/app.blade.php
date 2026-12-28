{{-- Listener pages. Pass ['active' => 'home'] to highlight the menu. --}}
@extends('layouts.base')

@section('body')
  <div class="app-shell">
    @include('partials.listener.sidebar')
    <div class="main">
      @include('partials.listener.topbar')
      <main class="content" id="content">
@yield('content')
      </main>
    </div>
  </div>

  @include('partials.listener.player')
  @include('partials.listener.mobile-nav')
  @include('partials.listener.overlays')

  <script>window.LISTENER = {{ Illuminate\Support\Js::from(($listener ?? null)?->toClient()) }};</script>
  <script>window.CATALOG = {{ Illuminate\Support\Js::from($catalog) }};</script>
  <script>window.SHARED = {{ Illuminate\Support\Js::from($shared) }};</script>
  <script>window.ME = {!! Js::from($me) !!};</script>
  <script src="{{ asset('js/data.js') }}"></script>
  <script src="{{ asset('js/icons.js') }}"></script>
  <script src="{{ asset('js/shell.js') }}"></script>
  <script src="{{ asset('js/app.js') }}"></script>
  <script src="{{ asset('js/audio.js') }}"></script>
  <script src="{{ asset('js/engage.js') }}"></script>
  <script src="{{ asset('js/account.js') }}"></script>
  @stack('scripts')
@endsection
