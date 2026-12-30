<form class="plate-form" method="post" action="{{ $action ?? route('garage.start.plate') }}">
    @csrf @isset($action) @method('PUT') @endisset
    <label for="kenteken" class="sr-only">Kenteken van je motor</label>
    <div class="plate"><span class="plate__nl" aria-hidden="true">NL</span><input id="kenteken" name="kenteken" value="{{ old('kenteken') }}" placeholder="MK-12-AB" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="10" required @error('kenteken') aria-invalid="true" aria-describedby="kenteken-fout" @enderror></div>
    <button class="btn btn--primary" type="submit">{{ $button ?? 'Zoek mijn motor' }}</button>
    @error('kenteken')<p class="plate-form__error" id="kenteken-fout" role="alert">{{ $message }}</p>@enderror
</form>
@empty($action)
<details class="gpick" @error('motor_id') open @enderror>
    <summary>Zonder kenteken toevoegen</summary>
    <form method="post" action="{{ route('garage.start.pick') }}" data-gpick>
        @csrf
        <label class="ghint" for="gpick-q" style="display:block;margin-bottom:8px">Zoek je merk en model</label>
        <input class="gin" style="max-width:460px" id="gpick-q" type="search" placeholder="Yamaha MT-07" autocomplete="off">
        <div class="gpick__res" data-gpick-res aria-live="polite"></div>
    </form>
</details>
@pushOnce('scripts')
<script>
(() => {
  const form = document.querySelector('[data-gpick]');
  if (!form) return;
  const input = form.querySelector('input[type=search]'), out = form.querySelector('[data-gpick-res]');
  let timer, last = 0;
  form.addEventListener('submit', (e) => { if (!e.submitter || !e.submitter.value) e.preventDefault(); });
  input.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const q = input.value.trim(), run = ++last;
      if (q.length < 2) { out.replaceChildren(); return; }
      let list = [];
      try { list = (await (await fetch('/api/motors?q=' + encodeURIComponent(q))).json()).motors.slice(0, 6); } catch (e) { return; }
      if (run !== last) return;
      out.replaceChildren(...(list.length ? list.map((m) => {
        const b = document.createElement('button');
        b.type = 'submit'; b.name = 'motor_id'; b.value = m.id; b.textContent = m.label;
        return b;
      }) : [Object.assign(document.createElement('p'), { className: 'ghint', textContent: 'Niets gevonden. Met je kenteken vinden we hem bijna altijd wel.' })]));
    }, 200);
  });
})();
</script>
@endPushOnce
@endempty
