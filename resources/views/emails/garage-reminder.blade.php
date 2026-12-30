Hoi{!! $user->mailName() !!},

Even vanuit de pitbox:
@foreach($bikes as $b)

{!! $b['name'] !!}
@foreach($b['lines'] as $line)
- {!! $line !!}
@endforeach
Bekijk of werk bij: {!! $b['url'] !!}
@endforeach

Groet,
Jake en Rory van RevRace
{!! config('revrace.brand.slogan') !!}

Geen herinneringen meer? {!! $stop !!}
