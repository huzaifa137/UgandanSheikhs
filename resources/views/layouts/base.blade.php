<!DOCTYPE html>
<html lang="en">
<head>
  <script>window.NO_SAMPLES = @json(! config('app.sample_data'));</script>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>@yield('title')</title>
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}" />
<link rel="stylesheet" href="{{ asset('css/main.css') }}" />
<link rel="stylesheet" href="{{ asset('css/theme-ocean.css') }}" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
@stack('styles')
<script src="{{ asset('js/theme.js') }}"></script>
<script src="{{ asset('js/busy.js') }}"></script>
@if (session()->has(\App\Support\StaffSession::ID))
<script>window.IS_STAFF = true;</script>
@endif
@stack('head')
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}" />
<link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}" />
</head>
<body @yield('body-attributes')>
@yield('body')
</body>
</html>
