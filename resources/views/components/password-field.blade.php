@props(['id'])
<div class="password-field" data-password-field>
    <input id="{{ $id }}" type="password" {{ $attributes }}>
    <button type="button" class="password-toggle" data-password-toggle
        aria-label="Tampilkan kata sandi" aria-controls="{{ $id }}" aria-pressed="false" hidden>
        <svg data-eye-open viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
        <svg data-eye-closed viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden>
            <path d="m3 3 18 18M10.5 5.2A12 12 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.3 4.1M6.1 6.7A18 18 0 0 0 2 12s3.6 7 10 7a12 12 0 0 0 4-.7M10 10a3 3 0 0 0 4 4"/>
        </svg>
    </button>
</div>
