<form class="plate-form" method="post" action="{{ route('kenteken.lookup') }}">
    @csrf
    <label for="kenteken" class="sr-only">Kenteken</label>
    <div class="plate"><span class="plate__nl" aria-hidden="true">NL</span><input id="kenteken" name="kenteken" value="{{ old('kenteken', $value ?? '') }}" placeholder="MZ-12-AB" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="10" required></div>
    <button class="btn btn--primary" type="submit">Check kenteken</button>
    @error('kenteken')<p class="plate-form__error" role="alert">{{ $message }}</p>@enderror
</form>
