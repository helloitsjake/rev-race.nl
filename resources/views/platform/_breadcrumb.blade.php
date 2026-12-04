{{-- BreadcrumbList-schema en zichtbare broodkruimel uit één lijst: [[naam, url|null], ...] --}}
@push('scripts')
<script type="application/ld+json">
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => collect([['Home', route('home')], ...$crumbs])->values()->map(fn ($c, $i) => array_filter([
        '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ?? null,
    ]))->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
<nav class="crumb" aria-label="Broodkruimel">
    <a href="{{ route('home') }}">Home</a>
    @foreach($crumbs as $c)
        <span class="sep">&rarr;</span>
        @if(! empty($c[1]) && ! $loop->last)<a href="{{ $c[1] }}">{{ $c[0] }}</a>@else<span>{{ $c[0] }}</span>@endif
    @endforeach
</nav>
