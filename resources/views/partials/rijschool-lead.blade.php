{{--
    Rijschoolaanvraag (24-11-2026), zie config/leads.php en DrivingSchoolLeadController.
    Geen @csrf: dit formulier staat op publiek gecachte pagina's, waar een sessietoken nooit klopt.
    De route staat daarom in de CSRF-uitzonderingen (bootstrap/app.php), net als de motormelding:
    geen sessie of bevoegde actie, wel een honeypot en een rem (throttle).
    - $source: waar het formulier staat, voor het dashboard
    - $title, $text: optioneel, eigen kop en tekst
--}}
@if(config('leads.enabled'))
@php $id = 'rl-' . substr(md5($source ?? 'x'), 0, 6); @endphp
<section class="chapter chapter--tight" id="rijschool">
    <div class="wrap">
        <div class="lead-card">
            <div class="lead-card__intro">
                <p class="eyebrow">Gratis en vrijblijvend</p>
                {{-- heading: 'h1' op de losse proeflespagina, die verder geen h1 heeft (Ahrefs, 20-12-2026). --}}
                <{{ $heading ?? 'h2' }}>{{ $title ?? 'Motorrijbewijs halen? Wij zoeken een rijschool bij jou in de buurt.' }}</{{ $heading ?? 'h2' }}>
                <p class="lede">{{ $text ?? 'Laat je postcode en wensen achter. Wij zoeken een motorrijschool in jouw regio en geven je aanvraag door aan één rijschool, die daarna zelf contact opneemt.' }}</p>
                <ul class="lead-card__points">
                    @if(! empty($school))
                    <li>Je aanvraag gaat alleen naar {{ $school['name'] }}</li>
                    @else
                    <li>Je aanvraag gaat naar één rijschool in jouw regio, je wordt niet door tien scholen gebeld</li>
                    @endif
                    <li>Je zit nergens aan vast</li>
                    <li>Intrekken kan altijd, met één mailtje</li>
                </ul>
            </div>
            <form class="form-card lead-card__form" method="post" action="{{ route('leads.store') }}">
                <input type="hidden" name="source" value="{{ $source ?? request()->path() }}">
                @if(! empty($school))<input type="hidden" name="school" value="{{ $school['rijschoolnummer'] }}">@endif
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
                        <label for="{{ $id }}-postcode">Postcode</label>
                        <input id="{{ $id }}-postcode" name="postcode" autocomplete="postal-code" placeholder="1234 AB" required maxlength="7" pattern="[1-9][0-9]{3}\s?([A-Za-z]{2})?">
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-email">E-mailadres</label>
                        <input id="{{ $id }}-email" name="email" type="email" autocomplete="email" required maxlength="191">
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-phone">Telefoon <span class="form-optional">(mag leeg)</span></label>
                        <input id="{{ $id }}-phone" name="phone" type="tel" autocomplete="tel" maxlength="30">
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-licence">Welk rijbewijs?</label>
                        <select id="{{ $id }}-licence" name="licence" required>
                            @foreach(config('leads.licence') as $key => $label)
                                <option value="{{ $key }}" @selected($key === 'A2')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="{{ $id }}-start">Wanneer wil je beginnen?</label>
                        <select id="{{ $id }}-start" name="start" required>
                            @foreach(config('leads.start') as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <label class="form-consent" for="{{ $id }}-consent">
                    <input type="checkbox" id="{{ $id }}-consent" name="consent" value="1" required>
                    <span>@if(! empty($school))RevRace mag mijn aanvraag doorsturen naar {{ $school['name'] }}. @else RevRace mag mijn gegevens doorgeven aan een motorrijschool in mijn regio (en als die niet reageert, aan een volgende).@endif Meer in de <a class="accent" href="{{ route('privacy') }}#rijschool">privacyverklaring</a>.</span>
                </label>
                <div class="form-foot">
                    <button class="btn btn--red" type="submit">{{ ! empty($school) ? 'Vraag de proefles aan' : 'Zoek een rijschool voor me' }}</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endif
