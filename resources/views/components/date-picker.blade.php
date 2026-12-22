@props([
    'name',
    'id' => null,
    'value' => '',
    'label' => 'Tanggal',
    'placeholder' => 'Pilih tanggal...',
    'required' => false,
    'clearable' => null,
    'inputAttr' => null,
])

@php
    $rawValue = is_string($value) ? $value : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : '');
    $displayDate = '';
    if (trim($rawValue) !== '') {
        try {
            $displayDate = \Carbon\Carbon::parse($rawValue)->locale('id')->translatedFormat('d M Y');
        } catch (\Throwable) {
            $displayDate = $rawValue;
        }
    }
    $allowClear = $clearable ?? ! $required;
@endphp

<div
    class="admin-date-picker"
    data-date-picker
    data-required="{{ $required ? 'true' : 'false' }}"
    data-placeholder="{{ $placeholder }}"
    data-label="{{ $label }}"
>
    <input
        type="hidden"
        @if ($id) id="{{ $id }}" @endif
        name="{{ $name }}"
        value="{{ $rawValue }}"
        data-date-picker-input
        @if ($inputAttr) {{ $inputAttr }} @endif
    >
    <button class="admin-date-trigger" type="button" data-date-picker-trigger aria-haspopup="dialog">
        <span class="admin-date-trigger-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="17" rx="2" />
                <path d="M8 2v4M16 2v4M3 10h18" />
            </svg>
        </span>
        <span class="admin-date-trigger-text {{ $displayDate === '' ? 'is-placeholder' : '' }}" data-date-picker-display>
            {{ $displayDate !== '' ? $displayDate : $placeholder }}
        </span>
        <span class="admin-date-trigger-right">
            @if ($allowClear)
                <span class="admin-date-trigger-clear" role="button" tabindex="0" data-date-picker-clear @if ($displayDate === '') hidden @endif>Hapus</span>
            @endif
            <svg class="admin-date-trigger-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m6 9 6 6 6-6" />
            </svg>
        </span>
    </button>
</div>
