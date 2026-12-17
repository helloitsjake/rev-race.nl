{{-- Eén cijfer met het verschil t.o.v. de periode ervoor. $minder = true: lager is beter (positie). --}}
@php($ch = $verschil ?? null)
@php($good = $ch === null || $ch === 0 ? '' : (($ch > 0) !== ($minder ?? false) ? 'is-up' : 'is-down'))
<div class="bh-stat">
    <span>{{ $label }}</span>
    <b>{{ $waarde }}</b>
    @if($ch !== null)<span class="bh-delta {{ $good }}">{{ $ch > 0 ? '+' : '' }}{{ $ch }}% t.o.v. ervoor</span>@elseif(! empty($extra))<span>{{ $extra }}</span>@endif
</div>
