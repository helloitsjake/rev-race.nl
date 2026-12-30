@extends('layouts.app')

@section('title', 'Herinneringen uitzetten | RevRace')
@section('robots', 'noindex, nofollow')

@section('content')
<div class="wrap gar"><div class="gar__narrow">
    @if($done)
        <h1>Je herinneringen staan uit</h1><p class="lede" style="margin-top:.6em">Je krijgt geen mails meer over je garage, ook niet over terugroepacties. Weer aanzetten kan in je garage.</p>
        <p style="margin-top:24px"><a class="btn btn--ghost" href="{{ route('garage.index') }}">Naar mijn garage</a></p>
    @else
        <h1>Herinneringen uitzetten?</h1><p class="lede" style="margin-top:.6em">Je krijgt dan geen mails meer over onderhoud, je kilometerstand en terugroepacties. Je logboek blijft staan.</p>
        <form method="post" action="{{ request()->fullUrl() }}" style="margin-top:24px">@csrf<button class="btn btn--primary" type="submit">Zet herinneringen uit</button></form>
    @endif
</div></div>
@endsection
