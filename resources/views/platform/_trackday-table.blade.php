{{-- Tabel met organisatoren. $organizers, $circuits (slug => circuit). Filters via data-attributen. --}}
@php
    $tri = fn ($v) => $v === true ? '<span class="yes">Ja</span>' : ($v === false ? '<span class="no">Nee</span>' : '<span class="maybe">Niet vermeld</span>');
@endphp
<div class="chips" role="group" aria-label="Filter" data-td-filter style="margin-bottom:18px">
    <button type="button" data-value="all" aria-pressed="true">Alle <span>{{ $organizers->count() }}</span></button>
    @foreach(['beginners' => 'Voor beginners', 'instruction' => 'Met instructie', 'rental' => 'Motor huren', 'abroad' => 'Buitenland'] as $k => $label)
        @php $n = $organizers->where($k, true)->count(); @endphp
        @if($n)<button type="button" data-value="{{ $k }}" aria-pressed="false">{{ $label }} <span>{{ $n }}</span></button>@endif
    @endforeach
</div>
<div class="cmp-scroll">
    <table class="cmp">
        <thead>
            <tr>
                <th scope="col">Organisator</th>
                <th scope="col">Circuits</th>
                <th scope="col">Vanaf</th>
                <th scope="col">Beginners</th>
                <th scope="col">Instructie</th>
                <th scope="col">Huurmotor</th>
                <th scope="col"><span class="sr-only">Website</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach($organizers as $o)
                <tr data-td-row @foreach(['beginners', 'instruction', 'rental', 'abroad'] as $k) data-{{ $k }}="{{ ($o[$k] ?? null) === true ? '1' : '0' }}" @endforeach>
                    <th scope="row">{{ $o['name'] }}@if(! empty($o['one_liner']))<small>{{ $o['one_liner'] }}</small>@endif</th>
                    <td>{{ collect($o['circuits'] ?? [])->map(fn ($s) => $circuits[$s]['name'] ?? null)->filter()->take(6)->implode(', ') ?: 'Niet vermeld' }}@if(count($o['circuits'] ?? []) > 6)<small>en {{ count($o['circuits']) - 6 }} meer</small>@endif</td>
                    <td>@if(! empty($o['price_from']))€ {{ number_format($o['price_from'], 0, ',', '.') }}@if(! empty($o['price_note']))<small>{{ $o['price_note'] }}</small>@endif @else<span class="maybe">Niet vermeld</span>@endif</td>
                    <td>{!! $tri($o['beginners'] ?? null) !!}</td>
                    <td>{!! $tri($o['instruction'] ?? null) !!}</td>
                    <td>{!! $tri($o['rental'] ?? null) !!}</td>
                    <td>@include('platform._out', ['url' => $o['url'], 'label' => 'Agenda', 'campaign' => 'trackdays'])</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var chips = document.querySelectorAll('[data-td-filter] button');
  chips.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var v = btn.dataset.value;
      chips.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
      document.querySelectorAll('[data-td-row]').forEach(function (r) { r.hidden = v !== 'all' && r.dataset[v] !== '1'; });
    });
  });
});
</script>
@endpush
