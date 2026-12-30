{{-- Verkoopdossier als pdf (dompdf): eigen, eenvoudige opmaak. Geen flex of grid, dat kent dompdf niet. --}}
@php
    $nf = fn ($n) => number_format($n, 0, ',', '.');
    $day = fn ($d) => $d->locale('nl')->translatedFormat('j M Y');
    $facts = array_filter(['Kenteken' => $bike->prettyPlate(), 'Bouwjaar' => $bike->buildYear(), 'Eerste toelating' => ! empty($bike->rdw['first_admission']) ? $day(\Illuminate\Support\Carbon::parse($bike->rdw['first_admission'])) : null] + $bike->specs() + ['Kilometerstand' => $bike->currentKm() !== null ? $nf($bike->currentKm()) . ' km (' . $day($bike->lastReading()->read_on) . ')' : null]);
@endphp
<!DOCTYPE html>
<html lang="nl"><head><meta charset="utf-8"><title>Onderhoudsdossier {{ $bike->title() }}</title>
<style>
@page { margin: 18mm 16mm 20mm; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #141518; line-height: 1.45; }
h1 { font-size: 21pt; line-height: 1.15; margin: 0 0 2mm; } h2 { font-size: 12.5pt; margin: 9mm 0 3mm; }
.top { background: #141518; color: #ECEBE6; padding: 7mm; margin-bottom: 7mm; } .top p { margin: 0; color: #B9BABE; }
table { width: 100%; border-collapse: collapse; } td, th { text-align: left; vertical-align: top; padding: 2.2mm 2mm 2.2mm 0; border-bottom: .3mm solid #D9D6CD; }
th { font-size: 8.5pt; color: #5A5C61; border-bottom: .5mm solid #141518; } .facts td:first-child { width: 38%; color: #5A5C61; }
.num { text-align: right; white-space: nowrap; } .note { color: #5A5C61; font-size: 8.5pt; } tr { page-break-inside: avoid; }
.foot { margin-top: 9mm; color: #5A5C61; font-size: 8.5pt; }
</style></head><body>
<div class="top"><h1>{{ $bike->title() }}</h1><p>Onderhoudsdossier, gemaakt op {{ $day(now()) }}</p></div>
<table class="facts">@foreach($facts as $k => $v)<tr><td>{{ $k }}</td><td><b>{{ $v }}</b></td></tr>@endforeach</table>
<h2>Onderhoud</h2>
@if($done->isEmpty())<p>Er staat nog geen onderhoud in het logboek.</p>@else
<table><thead><tr><th style="width:17%">Datum</th><th style="width:15%">Stand</th><th>Wat</th><th style="width:22%">Door</th>@if($costs)<th class="num" style="width:13%">Bedrag</th>@endif</tr></thead><tbody>
@foreach($done as $e)<tr><td>{{ $day($e->happened_on) }}</td><td>{{ $e->km !== null ? $nf($e->km) . ' km' : '-' }}</td><td><b>{{ $e->label() }}</b>@if($e->notes)<br><span class="note">{!! nl2br(e($e->notes)) !!}</span>@endif @if($e->photos->isNotEmpty())<br><span class="note">Bon of foto aanwezig</span>@endif</td><td>{{ $e->done_by === 'self' ? 'Eigenaar' : ($e->done_by === 'shop' ? ($e->shop_name ?: 'Motorzaak') : '-') }}</td>@if($costs)<td class="num">{{ $e->cost_cents !== null ? '€ ' . number_format($e->cost_cents / 100, 2, ',', '.') : '-' }}</td>@endif</tr>@endforeach
</tbody></table>@endif
@if($bike->readings->count() > 1)<h2>Kilometerstanden</h2><table><tbody>@foreach($bike->readings->reverse()->take(24) as $r)<tr><td style="width:38%">{{ $day($r->read_on) }}</td><td>{{ $nf($r->km) }} km</td></tr>@endforeach</tbody></table>@endif
<p class="foot">De eigenaar heeft dit logboek zelf bijgehouden in Mijn garage op rev-race.nl. RevRace heeft het onderhoud en de kilometerstanden niet gecontroleerd. Vraag bij aankoop naar de bonnen en controleer het kenteken bij de RDW.</p>
</body></html>
