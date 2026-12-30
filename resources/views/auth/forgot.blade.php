@extends('layouts.app')

@section('title', 'Wachtwoord vergeten | RevRace')
@section('robots', 'noindex, follow')

@section('content')
    <header class="chapter">
        <div class="wrap auth">
            <div>
                <h1>Wachtwoord vergeten</h1>
                <p class="lede">Vul het e-mailadres van je account in. Je krijgt een link waarmee je een nieuw wachtwoord kiest.</p>
            </div>
            <form class="panel" method="post" action="{{ route('password.email') }}">
                @csrf
                @if(session('sent'))
                    <p role="status" style="margin-bottom:18px;color:var(--paper)"><b>Kijk in je mail.</b> Is er een account met dit adres, dan staat de link er binnen een paar minuten in. Kijk ook bij ongewenste mail.</p>
                @endif
                <div class="auth-row">
                    <label for="email">E-mailadres</label>
                    <input class="field" id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required @unless(session('sent')) autofocus @endunless>
                </div>
                <button class="btn btn--primary" type="submit" style="width:100%">{{ session('sent') ? 'Stuur nog een link' : 'Stuur mij een link' }}</button>
                <p class="auth-foot"><a href="{{ route('login') }}">Terug naar inloggen</a></p>
            </form>
        </div>
    </header>
@endsection
