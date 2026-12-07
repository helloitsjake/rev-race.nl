{{-- Bedrijfsregel voor de juridische pagina's (7-12-2026), uit config/revrace.php. KvK en adres
     verschijnen pas als ze in de .env staan (COMPANY_KVK, COMPANY_ADDRESS). --}}
@php
    $co = config('revrace.company');
    $line = 'RevRace is een product van ' . $co['name'] . ', de eenmanszaak van ' . $co['owner']
        . ($co['kvk'] ? ', ingeschreven bij de KvK onder nummer ' . $co['kvk'] : '')
        . ($co['address'] ? ($co['kvk'] ? ' en' : ',') . ' gevestigd op ' . $co['address'] : '') . '.';
@endphp
{{ $line }}
