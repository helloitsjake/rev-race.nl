@extends('layouts.app')

@php
    /*
     * "Is dit jouw zaak?" (7-12-2026), zie ShopClaimController. Gratis claimen: gegevens laten
     * kloppen en maandelijks de bezoekcijfers van de eigen pagina (ShopStats). De vinkjes voor
     * cijfers en een partnerplek vertellen ons wie warm is voor het partnermodel.
     */
    $d = $shop;
    $roles = \App\Http\Controllers\ShopClaimController::ROLES;
@endphp

@section('title', $d['name'] . ' claimen | RevRace')
@section('description', 'Is ' . $d['name'] . ' in ' . $d['city'] . ' jouw zaak? Claim gratis je vermelding op RevRace en ontvang elke maand je bezoekcijfers.')
@section('robots', 'noindex, follow')

@section('content')
    <header class="chapter chapter--tight">
        <div class="wrap claim">
            <div class="claim__intro">
                <a class="claim__back" href="{{ \App\Support\PlatformData::shopUrl($d) }}">← Terug naar {{ $d['name'] }}</a>
                <span class="eyebrow">Voor motorzaken</span>
                <h1>Is {{ $d['name'] }} jouw zaak?</h1>
                <p class="lede">Claim gratis je vermelding. Je zaak staat al op RevRace, op de motorkaart en op een eigen pagina. Zo houd je hem actueel en zie je wat hij oplevert.</p>

                <div class="claim__shop">
                    <span>{{ $d['kind_label'] }}</span>
                    <b>{{ $d['name'] }}</b>
                    <small>{{ $d['street'] ?? '' }}@if(! empty($d['street'])), @endif{{ $d['postcode'] ?? '' }} {{ $d['city'] }}</small>
                </div>

                <ul class="claim__gets">
                    <li><b>Kloppende gegevens</b><span>Openingstijden, website, telefoon en merken zoals jij ze doorgeeft.</span></li>
                    <li><b>Elke maand je cijfers</b><span>Hoe vaak je pagina bekeken is en hoeveel mensen op route, bellen of je website klikten. We tellen zonder cookies, dus ook bezoekers die tracking weigeren.</span></li>
                    <li><b>Kosteloos</b><span>Claimen kost niets en verplicht je tot niets.</span></li>
                </ul>
            </div>

            <div class="claim__form">
                @if(session('claimed'))
                    <div class="form-card claim__done" role="status">
                        <h2>Ontvangen, dank je wel</h2>
                        <p>We passen je vermelding aan en nemen binnen een paar werkdagen contact op via het e-mailadres dat je gaf.</p>
                        <a class="btn btn--ghost" href="{{ \App\Support\PlatformData::shopUrl($d) }}">Terug naar je pagina</a>
                    </div>
                @else
                    <form class="form-card" method="post" action="{{ route('platform.dealers.claim.store', [$d['province_slug'], $d['city_slug'], $d['slug']]) }}">
                        @csrf
                        <div class="form-honeypot" aria-hidden="true">
                            <label for="website">Laat dit veld leeg</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>
                        @if($errors->any())
                            <div class="claim__errors" role="alert">
                                @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                            </div>
                        @endif
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="name">Je naam</label>
                                <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
                            </div>
                            <div class="form-row">
                                <label for="role">Je rol</label>
                                <select id="role" name="role" required>
                                    <option value="">Kies</option>
                                    @foreach($roles as $r)<option value="{{ $r }}" @selected(old('role') === $r)>{{ $r }}</option>@endforeach
                                </select>
                            </div>
                            <div class="form-row">
                                <label for="email">Zakelijk e-mailadres</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                            </div>
                            <div class="form-row">
                                <label for="phone">Telefoon <span class="claim__opt">(optioneel)</span></label>
                                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel">
                            </div>
                        </div>
                        <div class="form-row">
                            <label for="changes">Wat moet er anders? <span class="claim__opt">(optioneel)</span></label>
                            <textarea id="changes" name="changes" rows="4" placeholder="Bijvoorbeeld: openingstijden, website, merken die we voeren">{{ old('changes') }}</textarea>
                        </div>
                        <div class="claim__checks">
                            <label class="claim__check"><input type="checkbox" name="stats" value="1" @checked(old('stats', ! $errors->any()))> <span>Stuur me elke maand de bezoekcijfers van mijn pagina</span></label>
                            <label class="claim__check"><input type="checkbox" name="partner" value="1" @checked(old('partner'))> <span>Ik wil weten wat een uitgelichte plek als partner kost</span></label>
                            <label class="claim__check"><input type="checkbox" name="authorized" value="1" required @checked(old('authorized'))> <span>Ik werk bij {{ $d['name'] }} en mag namens de zaak gegevens doorgeven</span></label>
                        </div>
                        <div class="form-foot">
                            <button class="btn btn--primary" type="submit">Zaak claimen</button>
                            <span class="form-note">We gebruiken je gegevens alleen hiervoor. <a href="{{ route('privacy') }}">Privacy</a></span>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </header>
@endsection
