@php
    $mapEnabled = setting('store_map_enabled', '1') == '1';
    $mapAddress = trim((string) (setting('store_map_address') ?: setting('company_address')));
    $displayAddress = $mapAddress !== '' ? $mapAddress : 'Casablanca, Morocco';
    $mapTitle = setting('store_map_title') ?: __('Visit Our Store');
    $mapQuery = urlencode($displayAddress);
@endphp

@if($mapEnabled)
<section id="store-location" class="section-py bg-white">
    <div class="container">
        <div class="row align-items-stretch g-4">
            <div class="col-lg-5 d-flex">
                <div class="p-4 p-lg-5 w-100 d-flex flex-column justify-content-center" style="background: var(--bg-surface, #f7f8fb); border: 1px solid var(--border, #e5e7eb); border-radius: var(--radius-lg, 16px);">
                    <span class="section-eyebrow mb-2" style="width: fit-content;">
                        <i class="fas fa-map-marker-alt me-1"></i> {{ __('Location') }}
                    </span>
                    <h2 class="section-title mb-3" style="font-size: clamp(1.5rem, 2.5vw, 2rem);">{{ $mapTitle }}</h2>
                    <p class="text-muted mb-4">{{ __('Find our store easily and visit us or pick up your order directly.') }}</p>

                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; border-radius: 10px; background: var(--accent-light, rgba(0,168,160,0.12)); color: var(--accent, var(--primary));">
                            <i class="fas fa-location-dot"></i>
                        </div>
                        <div>
                            <div class="fw-bold" style="color: var(--text-dark, #111827);">{{ __('Address') }}</div>
                            <div class="text-muted small">{{ $displayAddress }}</div>
                        </div>
                    </div>

                    @if(setting('company_phone'))
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; border-radius: 10px; background: var(--accent-light, rgba(0,168,160,0.12)); color: var(--accent, var(--primary));">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <div class="fw-bold" style="color: var(--text-dark, #111827);">{{ __('Phone') }}</div>
                            <a href="tel:{{ setting('company_phone') }}" class="text-muted small text-decoration-none">{{ setting('company_phone') }}</a>
                        </div>
                    </div>
                    @endif

                    <div>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary px-4 py-2">
                            <i class="fas fa-directions me-2"></i>{{ __('Open in Google Maps') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="w-100 h-100 overflow-hidden" style="min-height: 360px; border: 1px solid var(--border, #e5e7eb); border-radius: var(--radius-lg, 16px); box-shadow: var(--shadow-sm, 0 4px 16px rgba(0,0,0,.07));">
                    <iframe
                        title="{{ $mapTitle }}"
                        src="https://maps.google.com/maps?q={{ $mapQuery }}&t=&z=15&ie=UTF8&iwloc=&output=embed"
                        width="100%"
                        height="100%"
                        style="border:0; min-height: 360px; display: block;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen>
                    </iframe>
                </div>
            </div>
        </div>
    </div>
</section>
@endif
