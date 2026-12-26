<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>@yield('title')</title>
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}" />
<link rel="stylesheet" href="{{ asset('css/main.css') }}" />
<link rel="stylesheet" href="{{ asset('css/theme-ocean.css') }}" />
@stack('styles')
<script src="{{ asset('js/theme.js') }}"></script>
<script src="{{ asset('js/busy.js') }}"></script>
@stack('head')
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}" />
<link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}" />
</head>
<body @yield('body-attributes')>
@yield('body')
</body>
</html>
