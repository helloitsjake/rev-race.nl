{{--
    Proefritaanvraag op de pagina van een motorzaak (plan 2027, 26-12-2026), zie TestRideController.
    Geen @csrf: staat op een publiek gecachte pagina (zelfde reden als de rijschoolaanvraag).
    $shop: de zaak; $brands: merken van de zaak (voor het voorbeeld in het modelveld).
--}}
@php $id = 'pr-' . substr(md5($shop['slug']), 0, 6); @endphp
<section class="chapter chapter--tight" id="proefrit">
    <div class="wrap">
        <div class="lead-card">
            <div class="lead-card__intro">
                <p class="eyebrow">Gratis en vrijblijvend</p>
                <h2>Proefrit aanvragen bij {{ $shop['name'] }}</h2>
                <p class="lede">Laat weten welke motor je wilt proberen. Wij geven je aanvraag door, {{ $shop['name'] }} belt of mailt je daarna om een moment af te spreken.</p>
                <ul class="lead-card__points">
                    <li>Je aanvraag gaat alleen naar {{ $shop['name'] }}</li>
                    <li>Je zit nergens aan vast</li>
                    <li>Intrekken kan altijd, met één mailtje</li>
                </ul>
            </div>
            <form class="form-card lead-card__form" method="post" action="{{ route('testride.store', [$shop['province_slug'], $shop['city_slug'], $shop['slug']]) }}">
                <div class="form-honeypot" aria-hidden="true">
                    <label for="{{ $id }}-website">Laat dit veld leeg</label>
                    <input type="text" id="{{ $id }}-website" name="website" tabindex="-1" autocomplete="off">
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="{{ $id }}-name">Naam</label>
                        <input id="{{ $id }}-name" name="name" autocomplete="name" required maxlength="100">
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-phone">Telefoon</label>
                        <input id="{{ $id }}-phone" name="phone" type="tel" autocomplete="tel" required maxlength="30">
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-email">E-mailadres</label>
                        <input id="{{ $id }}-email" name="email" type="email" autocomplete="email" required maxlength="191">
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-model">Welke motor? <span class="form-optional">(mag leeg)</span></label>
                        <input id="{{ $id }}-model" name="model" maxlength="100" placeholder="{{ ! empty($brands) ? 'bijv. ' . $brands[0] . ' ...' : 'merk en model' }}">
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-licence">Rijbewijs</label>
                        <select id="{{ $id }}-licence" name="licence" required>
                            @foreach(config('leads.testride.licence') as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-when">Wanneer?</label>
                        <select id="{{ $id }}-when" name="when" required>
                            @foreach(config('leads.testride.when') as $key => $label)
                                <option value="{{ $key }}" @selected($key === 'maand')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <label class="form-consent" for="{{ $id }}-consent">
                    <input type="checkbox" id="{{ $id }}-consent" name="consent" value="1" required>
                    <span>RevRace mag mijn aanvraag doorsturen naar {{ $shop['name'] }}. Meer in de <a class="accent" href="{{ route('privacy') }}">privacyverklaring</a>.</span>
                </label>
                <div class="form-foot">
                    <button class="btn btn--red" type="submit">Vraag de proefrit aan</button>
                </div>
            </form>
        </div>
    </div>
</section>
