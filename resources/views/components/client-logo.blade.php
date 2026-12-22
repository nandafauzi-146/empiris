@props(['name'])

@php
    $slug = str()->slug(str_replace("'", '', $name));
    $logoPath = "images/clients/{$slug}.webp";
    $hasLogo = $slug !== '' && is_file(public_path($logoPath));
@endphp

<div class="client-logo" @if ($hasLogo) title="{{ $name }}" @else role="img" aria-label="{{ $name }}" @endif>
    @if ($hasLogo)
        <img class="client-logo-img" src="{{ asset($logoPath) }}" alt="{{ $name }}" loading="lazy">
        <span class="sr-only">{{ $name }}</span>
    @else
        <span>{{ $name }}</span>
    @endif
</div>
