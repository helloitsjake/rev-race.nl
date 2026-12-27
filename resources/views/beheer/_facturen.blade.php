{{-- Facturen (26-12-2026): wat je per partner factureert, per maand. Bedragen excl. btw. --}}
@php
    $nl = ['01' => 'januari', '02' => 'februari', '03' => 'maart', '04' => 'april', '05' => 'mei', '06' => 'juni', '07' => 'juli', '08' => 'augustus', '09' => 'september', '10' => 'oktober', '11' => 'november', '12' => 'december'];
    $eur = fn ($n) => '€ ' . number_format($n, fmod((float) $n, 1) ? 2 : 0, ',', '.');
@endphp
<div class="bh-head"><h1>Facturen</h1><p>Per partner wat je deze en vorige maand factureert: abonnement plus losse aanvragen. Bedragen excl. btw.</p></div>
@foreach($billing->reverse() as $month => $rows)
    <section class="bh-section">
        <h2>{{ ucfirst($nl[substr($month, 5, 2)]) }} {{ substr($month, 0, 4) }} · {{ $eur($rows->sum('total')) }}</h2>
        @if($rows->isEmpty())
            <div class="bh-empty">Nog niets te factureren.</div>
        @else
            <div class="bh-list">
                @foreach($rows as $r)
                    <div class="bh-item">
                        <span class="bh-item__t"><b>{{ $r['name'] }}</b><small>{{ $r['kind'] }} · {{ $r['plan'] }}{{ $r['fee'] ? ' ' . $eur($r['fee']) : '' }} · {{ $r['leads'] }} {{ $r['leads'] === 1 ? 'aanvraag' : 'aanvragen' }}{{ $r['extra'] ? ', los ' . $eur($r['extra']) : '' }}</small></span>
                        <b class="bh-item__at">{{ $eur($r['total']) }}</b>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endforeach
<p class="bh-src">Abonnementen tellen vanaf de dag dat je ze aanzette. Gratis eerste aanvragen en aanvragen binnen het pakket staan erbij met € 0.</p>
