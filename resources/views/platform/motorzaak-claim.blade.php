@extends('layouts.app')

@php
    /*
     * "Is dit jouw zaak?" (7-12-2026), zie ShopClaimController. Gratis claimen: gegevens laten
     * kloppen en maandelijks de bezoekcijfers van de eigen pagina (ShopStats). Sinds 8-12-2026 met
     * verificatie (e-mail bevestigen, KvK-nummer, checks, goedkeuring) en daarna vinkje plus badge.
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
                <p class="lede">Claim gratis je vermelding. RevRace helpt motorrijders van hun eerste les tot hun snelste ronde, en daar hoort de zaak bij waar ze hun motor kopen. Je zaak staat al op RevRace, op de motorkaart en op een eigen pagina. Zo houd je hem actueel en zie je wat hij oplevert.</p>

                <div class="claim__shop">
                    <span>{{ $d['kind_label'] }}</span>
                    <b>{{ $d['name'] }}</b>
                    <small>{{ $d['street'] ?? '' }}@if(! empty($d['street'])), @endif{{ $d['postcode'] ?? '' }} {{ $d['city'] }}</small>
                </div>

                <ul class="claim__gets">
                    <li><b>Kloppende gegevens</b><span>Openingstijden, website, telefoon en merken zoals jij ze doorgeeft.</span></li>
                    <li><b>Elke maand je cijfers</b><span>Hoe vaak je pagina bekeken is en hoeveel mensen op route, bellen of je website klikten. We tellen zonder cookies, dus ook bezoekers die tracking weigeren.</span></li>
                    <li><b>Vinkje en badge</b><span>Na controle krijgt je zaak het vinkje Geverifieerd, plus een badge voor je eigen website.</span></li>
                    <li><b>Kosteloos</b><span>Claimen kost niets en verplicht je tot niets.</span></li>
                </ul>
            </div>

            <div class="claim__form">
                @if($verified)
                    <div class="form-card claim__done" role="status">
                        <h2>Deze zaak is al geverifieerd</h2>
                        <p>{{ $d['name'] }} heeft zijn vermelding al geclaimd en is door ons gecontroleerd. Werk je hier en klopt er iets niet? <a href="{{ route('contact') }}">Laat het ons weten</a>.</p>
                        <a class="btn btn--ghost" href="{{ \App\Support\PlatformData::shopUrl($d) }}">Terug naar de pagina</a>
                    </div>
                @elseif(session('claimed'))
                    <div class="form-card claim__done" role="status">
                        <h2>Check je mail</h2>
                        <p>We hebben een bevestigingslink gestuurd naar <b>{{ session('claimed') }}</b>. Klik erop om je aanvraag af te ronden. Niets ontvangen? Kijk ook in je spam.</p>
                        <p>Daarna controleren we je aanvraag. Klopt alles, dan krijgt {{ $d['name'] }} het vinkje Geverifieerd en sturen we je de badge voor je eigen website.</p>
                        <a class="btn btn--ghost" href="{{ \App\Support\PlatformData::shopUrl($d) }}">Terug naar de pagina</a>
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
                                <label for="first_name">Voornaam</label>
                                <input id="first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required>
                            </div>
                            <div class="form-row">
                                <label for="last_name">Achternaam</label>
                                <input id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required>
                            </div>
                            <div class="form-row">
                                <label for="role">Functie</label>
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
                            <div class="form-row">
                                <label for="kvk">KvK-nummer van de zaak</label>
                                <input id="kvk" name="kvk" value="{{ old('kvk') }}" inputmode="numeric" maxlength="11" placeholder="8 cijfers" required>
                            </div>
                        </div>
                        <p class="claim__hint">We sturen een bevestigingslink naar je e-mailadres. Gebruik bij voorkeur een adres van de zaak zelf (zoals info@ of jouw naam op het domein van jullie website): dan kunnen we je aanvraag sneller goedkeuren.</p>
                        <div class="form-row">
                            <label for="changes">Wat moet er anders? <span class="claim__opt">(optioneel)</span></label>
                            <textarea id="changes" name="changes" rows="4" placeholder="Bijvoorbeeld: openingstijden, website, merken die we voeren">{{ old('changes') }}</textarea>
                        </div>
                        <div class="claim__checks">
                            <label class="claim__check"><input type="checkbox" name="stats" value="1" @checked(old('stats', ! $errors->any()))> <span>Stuur me elke maand de bezoekcijfers van mijn pagina</span></label>
                            <label class="claim__check"><input type="checkbox" name="partner" value="1" @checked(old('partner'))> <span>Ik wil weten wat Dealer Pro (een uitgelichte plek) kost</span></label>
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
