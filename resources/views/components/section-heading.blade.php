@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'align' => 'center',
])

<div {{ $attributes->class(['section-heading', 'section-heading-left' => $align === 'left']) }}>
    @if (filled($eyebrow))
        <p class="section-eyebrow">{{ $eyebrow }}</p>
    @endif
    <h2>{{ $title }}</h2>
    @if ($subtitle)
        <p class="section-subtitle">{{ $subtitle }}</p>
    @endif
</div>
