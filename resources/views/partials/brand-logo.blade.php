{{-- Port of components/BrandLogo.jsx --}}
<span class="brand-logo {{ $class ?? '' }}" aria-label="{{ config('app.name') }}">
    <svg class="brand-logo-icon" viewBox="0 0 64 64" role="img" aria-hidden="true">
        <rect width="64" height="64" rx="14" fill="var(--color-primary)" />
        <path d="M15 30 L26 19 L34 27 L49 12" fill="none" stroke="var(--color-on-primary)" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round" />
        <path d="M18 34 L27 43 L46 24" fill="none" stroke="var(--color-gold, #c69a4c)" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    @unless ($compact ?? false)
        <span class="brand-logo-text">{{ config('app.name') }}</span>
    @endunless
</span>
