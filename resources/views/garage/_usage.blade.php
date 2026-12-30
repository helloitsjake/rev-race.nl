<fieldset>
    <legend>Hoe gebruik je hem vooral?</legend>
    <div class="gopts">
        @foreach(\App\Models\GarageMotor::USAGES as $key => [$label, $sub])
            <label class="choice-card"><input type="radio" name="usage" value="{{ $key }}" @checked($value === $key)><span><b>{{ $label }}</b><small>{{ $sub }}</small></span></label>
        @endforeach
    </div>
    @error('usage')<p class="gerr">{{ $message }}</p>@enderror
</fieldset>
