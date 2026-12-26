<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>@yield('title') — Ugandan Sheikhs</title>
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}" />
<link rel="stylesheet" href="{{ asset('css/main.css') }}" />
<link rel="stylesheet" href="{{ asset('css/theme-ocean.css') }}" />
<script src="{{ asset('js/theme.js') }}"></script>
<script src="{{ asset('js/busy.js') }}"></script>
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}" />
<link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}" />
</head>
<body>
  <div class="error-page">
    @yield('content')
  </div>
</body>
</html>
