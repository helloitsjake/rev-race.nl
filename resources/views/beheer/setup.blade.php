@extends('beheer.layout')
@section('title', 'Instellen')
@section('body')
<main class="bh-auth">
    <form class="bh-auth__card" method="post" action="{{ route('beheer.setup.store') }}">
        @csrf
        <a class="bh-brand" href="{{ route('home') }}" style="color:var(--ink)">@include('partials.brand-icon')Rev<span>Race</span><small>beheer</small></a>
        <h1>Beheerder instellen</h1>
        <p>Scan de QR-code met je authenticator-app (bijvoorbeeld de app Wachtwoorden van Apple, Google Authenticator of 1Password) en vul daarna de code in die de app toont.</p>
        @if($errors->any())<div class="bh-error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="bh-qr">
            <div id="qr" aria-label="QR-code voor je authenticator-app"></div>
            <small>Lukt scannen niet? Voer deze sleutel in:</small>
            <div class="bh-secret">{{ trim(chunk_split($secret, 4, ' ')) }}</div>
        </div>
        <div class="bh-field"><label for="name">Je naam</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required></div>
        <div class="bh-field"><label for="email">E-mailadres</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></div>
        <div class="bh-field"><label for="password">Wachtwoord</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required><small>Minimaal 12 tekens. Bewaar het in je wachtwoordmanager.</small></div>
        <div class="bh-field"><label for="password_confirmation">Wachtwoord nog een keer</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></div>
        <div class="bh-field"><label for="code">Code uit de app</label><input id="code" class="code" name="code" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required></div>
        <button class="bh-btn bh-btn--go" type="submit" style="justify-content:center">Instellen</button>
    </form>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    // De QR-code wordt in de browser getekend: de sleutel gaat niet naar een externe dienst.
    if (window.QRCode) new QRCode(document.getElementById('qr'), { text: @json(\App\Support\Totp::uri($secret, 'beheer')), width: 190, height: 190, correctLevel: QRCode.CorrectLevel.M });
</script>
@endsection
