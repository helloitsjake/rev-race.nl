{{--
    Offerteaanvraag bij een motordetailer (27-12-2026), zie DetailerController. Geen @csrf: staat op een
    publiek gecachte pagina. Kies je op de kaart "Vraag een offerte aan", dan zet een klein script die
    detailer in het keuzeveld; zonder JavaScript kies je hem zelf.
    $detailers: Collection uit Detailers::all()
--}}
<section class="chapter chapter--tight" id="offerte">
    <div class="wrap">
        <div class="lead-card">
            <div class="lead-card__intro">
                <p class="eyebrow">Gratis en vrijblijvend</p>
                <h2>Vraag een offerte aan</h2>
                <p class="lede">Vertel welke motor je hebt en wat je wilt laten doen. Kies een detailer, of laat ons er een zoeken bij jou in de buurt. Die neemt daarna zelf contact met je op.</p>
                <ul class="lead-card__points">
                    <li>Je aanvraag gaat naar één motordetailer</li>
                    <li>Je zit nergens aan vast</li>
                    <li>Intrekken kan altijd, met één mailtje</li>
                </ul>
            </div>
            <form class="form-card lead-card__form" method="post" action="{{ route('detailers.store') }}">
                <div class="form-honeypot" aria-hidden="true">
                    <label for="dt-website">Laat dit veld leeg</label>
                    <input type="text" id="dt-website" name="website" tabindex="-1" autocomplete="off">
                </div>
                <div class="form-grid">
                    <div class="form-row form-row--full">
                        <label for="dt-detailer">Bij welke detailer?</label>
                        <select id="dt-detailer" name="detailer" data-detailer-select>
                            <option value="">Zoek er een voor me in de buurt</option>
                            @foreach($detailers as $d)
                                <option value="{{ $d['slug'] }}">{{ $d['name'] }}, {{ $d['city'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="dt-name">Naam</label>
                        <input id="dt-name" name="name" autocomplete="name" required maxlength="100">
                    </div>
                    <div class="form-row">
                        <label for="dt-phone">Telefoon</label>
                        <input id="dt-phone" name="phone" type="tel" autocomplete="tel" required maxlength="30">
                    </div>
                    <div class="form-row">
                        <label for="dt-email">E-mailadres</label>
                        <input id="dt-email" name="email" type="email" autocomplete="email" required maxlength="191">
                    </div>
                    <div class="form-row">
                        <label for="dt-postcode">Postcode</label>
                        <input id="dt-postcode" name="postcode" autocomplete="postal-code" required maxlength="7" placeholder="1234 AB">
                    </div>
                    <div class="form-row">
                        <label for="dt-motor">Welke motor?</label>
                        <input id="dt-motor" name="motor" required maxlength="100" placeholder="merk, model en bouwjaar">
                    </div>
                    <div class="form-row">
                        <label for="dt-service">Wat wil je laten doen?</label>
                        <select id="dt-service" name="service" required>
                            @foreach(config('leads.detailer.services') as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="dt-when">Wanneer?</label>
                        <select id="dt-when" name="when" required>
                            @foreach(config('leads.detailer.when') as $key => $label)
                                <option value="{{ $key }}" @selected($key === 'maand')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row form-row--full">
                        <label for="dt-note">Toelichting <span class="form-optional">(mag leeg)</span></label>
                        <textarea id="dt-note" name="note" rows="3" maxlength="600" placeholder="Bijvoorbeeld krasjes op de tank, doffe uitlaat, of ophalen en terugbrengen"></textarea>
                    </div>
                </div>
                <label class="form-consent" for="dt-consent">
                    <input type="checkbox" id="dt-consent" name="consent" value="1" required>
                    <span>RevRace mag mijn aanvraag doorsturen naar één motordetailer. Meer in de <a class="accent" href="{{ route('privacy') }}">privacyverklaring</a>.</span>
                </label>
                <div class="form-foot">
                    <button class="btn btn--red" type="submit">Vraag de offerte aan</button>
                </div>
            </form>
        </div>
    </div>
</section>
<script>
    document.addEventListener('click', function (e) {
        var a = e.target.closest('[data-detailer]');
        var sel = document.querySelector('[data-detailer-select]');
        if (a && sel) { sel.value = a.getAttribute('data-detailer'); }
    });
</script>
