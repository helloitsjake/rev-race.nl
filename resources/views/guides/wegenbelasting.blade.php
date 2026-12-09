@extends('layouts.app')

@php
    /*
     * Wegenbelasting motor (9-12-2026): eigen pagina voor "wegenbelasting motor" (900 per maand, KD 12).
     * Voor een motor is het tarief per provincie gelijk, ongeacht gewicht of vermogen. Bron: mrb.json
     * (Wet MRB art. 25 plus provinciale opcenten, CBS).
     */
    $P = \App\Support\PlatformData::PROVINCES;
    $eur = fn ($n, $d = 0) => '€ ' . number_format($n, $d, ',', '.');
    $min = $provinces->min();
    $max = $provinces->max();
    $groups = collect([
        ['title' => 'Tarief', 'items' => [
            ['q' => 'Hoeveel wegenbelasting betaal je voor een motor in ' . $mrb['year'] . '?', 'a' => 'Tussen ' . $eur($min) . ' en ' . $eur($max) . ' per kwartaal, afhankelijk van je provincie. Per jaar is dat ' . $eur($min * 4) . ' tot ' . $eur($max * 4) . '.'],
            ['q' => 'Telt het gewicht of vermogen van de motor mee?', 'a' => 'Nee. Voor een motorfiets is het tarief vast per provincie. Een 125 cc betaalt evenveel als een zware toermotor.'],
            ['q' => 'Betaal ik voor een elektrische motor ook wegenbelasting?', 'a' => 'Ja, voor een elektrische motor geldt hetzelfde tarief als voor een motor met een verbrandingsmotor.'],
            ['q' => 'Is een oude motor vrijgesteld?', 'a' => 'Ja, motoren van 40 jaar en ouder zijn vrijgesteld van wegenbelasting.'],
        ]],
        ['title' => 'Besparen', 'items' => [
            ['q' => 'Kan ik mijn motor in de winter schorsen?', 'a' => 'Ja. Schors je je motor bij de RDW, dan betaal je in die periode geen wegenbelasting en hoef je hem niet te verzekeren. Je mag er dan ook niet mee op de openbare weg staan of rijden.'],
            ['q' => 'Waarom verschilt het per provincie?', 'a' => 'Bovenop het rijkstarief heft elke provincie opcenten. Die verschillen per provincie, daardoor betaal je in de ene provincie een paar euro per kwartaal meer dan in de andere.'],
        ]],
    ]);
@endphp

@section('title', 'Wegenbelasting motor ' . $mrb['year'] . ': ' . $eur($min) . ' tot ' . $eur($max) . ' per kwartaal per provincie | RevRace')
@section('description', 'Wegenbelasting voor een motor in ' . $mrb['year'] . ': ' . $eur($min) . ' tot ' . $eur($max) . ' per kwartaal, per provincie. Gewicht telt niet mee, 40 jaar en ouder is vrijgesteld. Bekijk het tarief in jouw provincie.')
@section('bodyClass', 'home-photo')

@section('content')
    @include('platform._hero', [
        'crumbs' => [['Kosten per maand', route('platform.costs')], ['Wegenbelasting motor', null]],
        'title' => 'Wegenbelasting motor ' . $mrb['year'],
        'lead' => 'Voor een motor betaal je een vast tarief per provincie, ongeacht gewicht of vermogen.',
        'photo' => ['base' => 'images/pagina/kiezen', 'widths' => [800, 1400, 2000], 'pos' => '50% 50%'],
        'stats' => [
            ['label' => 'Laagste per kwartaal', 'value' => (int) $min, 'pre' => '€ '],
            ['label' => 'Hoogste per kwartaal', 'value' => (int) $max, 'pre' => '€ '],
            ['label' => 'Vrijgesteld vanaf', 'value' => 40, 'post' => ' jaar'],
        ],
        'note' => 'Tarieven ' . $mrb['year'] . ', rijkstarief plus provinciale opcenten',
        'jump' => [['Per provincie', 'provincies'], ['Vragen', 'faq']],
    ])

    <section class="chapter chapter--tight" id="provincies">
        <div class="wrap">
            <h2>Wegenbelasting motor per provincie</h2>
            <p class="lede">Gesorteerd van laag naar hoog. Bedragen per kwartaal en per jaar.</p>
            <div class="guide-table-wrap">
                <table class="guide-table">
                    <thead><tr><th>Provincie</th><th class="num">Per kwartaal</th><th class="num">Per jaar</th><th class="num">Per maand</th></tr></thead>
                    <tbody>
                    @foreach($provinces as $slug => $q)
                        <tr @if($q == $min) class="is-low" @endif><td>{{ $P[$slug] ?? $slug }}</td><td class="num">{{ $eur($q) }}</td><td class="num">{{ $eur($q * 4) }}</td><td class="num">{{ $eur($q / 3, 2) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="guide-note">{{ $mrb['method'] }} Bronnen: @foreach($mrb['sources'] as $s)<a href="{{ $s }}" target="_blank" rel="noopener">{{ parse_url($s, PHP_URL_HOST) }}</a>{{ $loop->last ? '.' : ', ' }}@endforeach</p>
            <div class="guide-cta">
                <div><b>Wat kost jouw motor in totaal per maand?</b><span>Wegenbelasting plus brandstof per model, met je eigen kilometers.</span></div>
                <a class="btn btn--primary" href="{{ route('platform.costs') }}">Reken het uit</a>
            </div>
        </div>
    </section>

    @include('platform._faq-groups', ['groups' => $groups, 'heading' => 'Wegenbelasting motor: vragen', 'lead' => 'Over het tarief, vrijstelling en schorsen.'])
@endsection
