@php
    $siteKey = config('services.turnstile.site_key') ?: (app()->isLocal() ? '1x00000000000000000000AA' : null);
@endphp

@if (filled($siteKey))
    <div class="form-field">
        <div
            class="cf-turnstile"
            data-sitekey="{{ $siteKey }}"
            data-theme="light"
            data-language="id"
        ></div>
        @error('cf-turnstile-response')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>
@endif
