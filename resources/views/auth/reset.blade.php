@extends('layouts.app')

@section('title', 'Nieuw wachtwoord | RevRace')
@section('robots', 'noindex, nofollow')

@section('content')
    <header class="chapter">
        <div class="wrap auth">
            <div>
                <h1>Kies een nieuw wachtwoord</h1>
                <p class="lede">Daarna ben je meteen ingelogd. Op andere apparaten log je opnieuw in.</p>
            </div>
            <form class="panel" method="post" action="{{ route('password.update') }}">
                @csrf @method('PUT')
                <input type="email" name="username" value="{{ $email }}" autocomplete="username" hidden readonly>
                <div class="auth-row">
                    <label for="password">Nieuw wachtwoord (minstens 8 tekens)</label>
                    <input class="field" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required autofocus>
                </div>
                <div class="auth-row">
                    <label for="password_confirmation">Nog een keer</label>
                    <input class="field" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                </div>
                <button class="btn btn--primary" type="submit" style="width:100%">Wachtwoord opslaan</button>
            </form>
        </div>
    </header>
@endsection
