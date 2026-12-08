<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Beheer') · RevRace</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/icon-128.png') }}">
    <link rel="stylesheet" href="{{ asset('css/beheer.css') }}?v={{ filemtime(public_path('css/beheer.css')) }}">
</head>
<body>
@yield('body')
</body>
</html>
