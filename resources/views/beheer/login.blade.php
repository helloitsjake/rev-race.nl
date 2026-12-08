@extends('beheer.layout')
@section('title', 'Inloggen')
@section('body')
<main class="bh-auth">
    <form class="bh-auth__card" method="post" action="{{ route('beheer.login.store') }}">
        @csrf
        <a class="bh-brand" href="{{ route('home') }}" style="color:var(--ink)">@include('partials.brand-icon')Rev<span>Race</span><small>beheer</small></a>
        <h1>Inloggen</h1>
        @if(session('status'))<div class="bh-flash">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bh-error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="bh-field">
            <label for="email">E-mailadres</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </div>
        <div class="bh-field">
            <label for="password">Wachtwoord</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <div class="bh-field">
            <label for="code">Code uit je authenticator-app</label>
            <input id="code" class="code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" required>
        </div>
        <button class="bh-btn bh-btn--go" type="submit" style="justify-content:center">Inloggen</button>
        <p style="font-size:13px">Je blijft ingelogd tot maandagochtend 05:00.@if($setup) <a href="{{ route('beheer.setup') }}">Beheerder instellen</a>@endif</p>
    </form>
</main>
@endsection
