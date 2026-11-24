@props([
    'eyebrow',
    'title',
    'subtitle' => null,
    'align' => 'center',
])

<div {{ $attributes->class(['section-heading', 'section-heading-left' => $align === 'left']) }}>
    <p class="section-eyebrow text-[#D32F2F] font-bold text-xs sm:text-sm tracking-widest uppercase mb-2">{{ $eyebrow }}</p>
    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 tracking-tight leading-tight">{{ $title }}</h2>
    @if ($subtitle)
        <p class="section-subtitle text-gray-600 mt-2 text-sm sm:text-base">{{ $subtitle }}</p>
    @endif
</div>
