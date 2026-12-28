{{-- Admin pages. Pass ['active' => 'dashboard', 'heading' => 'Dashboard']. --}}
@extends('layouts.base')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin.css') }}" />
@endpush

@section('body')
  <div class="admin-shell">
    @include('partials.admin.sidebar')
    <div class="admin-main">
      @include('partials.admin.topbar')
      @yield('content')
    </div>
  </div>

  @stack('modals')

  <script>window.STAFF = {{ Illuminate\Support\Js::from($staffBoot) }};</script>
  <script>window.CATALOG = {{ Illuminate\Support\Js::from($catalog) }};</script>
  <script>window.SHARED = {{ Illuminate\Support\Js::from($shared) }};</script>
  <script src="{{ asset('js/data.js') }}"></script>
  <script src="{{ asset('js/icons.js') }}"></script>
  <script src="{{ asset('js/shell.js') }}"></script>
  <script src="{{ asset('js/app.js') }}"></script>
  <script src="{{ asset('js/admin-core.js') }}"></script>
  @stack('scripts')
@endsection
