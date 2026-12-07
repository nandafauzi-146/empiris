@props(['name', 'image' => null])

@php
    $logoPath = $image;

    if (! $logoPath) {
        static $clientLogos = null;

        if ($clientLogos === null) {
            $clientLogos = [];
            $directory = public_path('images/clients');

            if (is_dir($directory)) {
                foreach (scandir($directory) ?: [] as $file) {
                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg'], true)) {
                        $clientLogos[\Illuminate\Support\Str::slug(pathinfo($file, PATHINFO_FILENAME))] = 'images/clients/'.$file;
                    }
                }
            }
        }

        $aliases = [
            'universitas-widya-mataram-yogyakarta' => 'universitas-widya-mataram',
            'poltek-ykpn' => 'politeknik-ykpn',
            'kemenag-lembaga' => 'kementrian-republik-indonesia',
            'pendheza' => 'pendhoza',
        ];
        $slug = \Illuminate\Support\Str::slug($name);
        $logoPath = $clientLogos[$slug] ?? $clientLogos[$aliases[$slug] ?? ''] ?? null;
    }

    $logoSize = ($logoPath && is_file(public_path($logoPath))) ? @getimagesize(public_path($logoPath)) : false;
    $logoSrc = $logoPath
        ? (str_starts_with($logoPath, 'http')
            ? $logoPath
            : asset(implode('/', array_map('rawurlencode', explode('/', ltrim($logoPath, '/'))))))
        : null;
@endphp

@if ($logoSrc)
    <div class="client-logo">
        <img
            src="{{ $logoSrc }}"
            alt=""
            @if (is_array($logoSize)) width="{{ $logoSize[0] }}" height="{{ $logoSize[1] }}" @endif
            loading="lazy"
        >
        <span class="sr-only">{{ $name }}</span>
    </div>
@else
    <div class="client-logo" role="img" aria-label="{{ $name }}">
        <span>{{ $name }}</span>
    </div>
@endif
