{{-- Berichten als één lijst met antwoordknop en afgehandeld (17-12-2026). --}}
@php($open = $messages->where('done', false))
@php($closed = $messages->where('done', true))
<div class="bh-head"><h1>Berichten</h1><p>Contact, partneraanmeldingen en meldingen over motoren. Ook als de mail naar hello@ mislukte.</p></div>
<section class="bh-section">
    <h2>Open ({{ $open->count() }})</h2>
    @forelse($open as $m)
        @include('beheer._bericht')
    @empty
        <div class="bh-empty">Alles is afgehandeld.</div>
    @endforelse
</section>
@if($closed->isNotEmpty())
    <details class="bh-fold">
        <summary><span class="bh-item__t">Afgehandeld<small>{{ $closed->count() }} {{ $closed->count() === 1 ? 'bericht' : 'berichten' }}</small></span></summary>
        <div class="bh-section">@foreach($closed as $m)@include('beheer._bericht')@endforeach</div>
    </details>
@endif
