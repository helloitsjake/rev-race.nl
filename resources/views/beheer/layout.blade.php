<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Beheer') · RevRace</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/icon-128.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#141518">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="RevRace">
    <link rel="manifest" href="{{ route('beheer.app.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/app-180.png') }}">
    <link rel="stylesheet" href="{{ asset('css/beheer.css') }}?v={{ filemtime(public_path('css/beheer.css')) }}">
</head>
<body>
@yield('body')
</body>
</html>
