@props([
    'title',
    'description',
    'number',
    'href' => null,
    'icon' => 'map',
])

<article class="service-card">
    <span class="service-card-number" aria-hidden="true">{{ str_pad((string) $number, 2, '0', STR_PAD_LEFT) }}</span>
    <h3>{{ $title }}</h3>
    <p>{{ $description }}</p>
    @if ($href)
        <a class="text-link" href="{{ $href }}">Pelajari layanan <span aria-hidden="true">→</span></a>
    @endif
</article>
