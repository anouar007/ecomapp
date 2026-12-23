@extends('layouts.frontend')

@section('meta_title', __('Contact') . ' — ' . setting('app_name', 'Solina Gallery'))
@section('meta_description', __('Une question sur une pièce, une commande ou un cadeau ? Écrivez à Solina Gallery : nous répondons rapidement, y compris sur WhatsApp.'))

@section('json_ld')
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'ContactPage',
    'name' => setting('app_name', 'Solina Gallery') . ' — Contact',
    'url' => route('contact'),
    'mainEntity' => array_filter([
        '@type' => 'Store',
        'name' => setting('app_name', 'Solina Gallery'),
        'image' => asset('images/solina/hero-editorial.jpg'),
        'telephone' => setting('company_phone') ?: null,
        'email' => setting('company_email') ?: null,
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Casablanca', 'addressCountry' => 'MA'],
    ]),
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endsection

@push('theme_styles')
<link rel="stylesheet" href="{{ asset('css/solina-contact.css') }}?v={{ filemtime(public_path('css/solina-contact.css')) }}">
@endpush

@section('content')
@php
    $arrow = app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right';
    $phone = setting('company_phone');
    $email = setting('company_email');
    $waClean = preg_replace('/[^0-9]/', '', (string) setting('social_whatsapp'));
    $waLink = $waClean ? 'https://wa.me/' . $waClean . '?text=' . rawurlencode(__('Bonjour, je souhaite me renseigner sur une pièce de votre collection.')) : null;
    $subjects = [
        'piece_advice'   => __('Conseil sur une pièce'),
        'order_tracking' => __('Suivi de commande et livraison'),
        'gift'           => __('Idée cadeau'),
        'after_sales'    => __('Service après-vente'),
        'other'          => __('Autre demande'),
    ];
    $faqs = [
        [__('Comment passer commande ?'), __('Ajoutez vos pièces au panier et validez : vous réglez à la livraison, à réception de votre colis.')],
        [__('Livrez-vous partout au Maroc ?'), __('Oui. Chaque pièce est emballée avec soin, expédiée sous 24–48h et livrée partout au Maroc.')],
        [__('Puis-je être conseillé avant d’acheter ?'), __('Bien sûr. Écrivez-nous ou contactez-nous sur WhatsApp : nous vous aidons à choisir la pièce qui convient à votre intérieur.')],
        [__('Que faire si une pièce arrive abîmée ?'), __('Contactez-nous dès la réception avec une photo : nous trouvons une solution rapidement.')],
    ];
@endphp

<section class="solina-contact">
    <div class="clk-wrap">
        <header class="solina-contact-head">
            <span class="solina-sec-kicker">{{ __('Service Client') }}</span>
            <h1 class="solina-contact-title">{{ __('Parlons de votre intérieur') }}</h1>
            <p class="solina-sec-sub">{{ __('Une question sur une pièce, une commande ou un cadeau ? Écrivez-nous, nous vous répondons rapidement.') }}</p>
        </header>

        <div class="solina-contact-grid">
            <aside class="solina-contact-channels" aria-label="{{ __('Nous joindre') }}">
                @if($waLink)
                <a class="solina-contact-row" href="{{ $waLink }}" target="_blank" rel="noopener noreferrer">
                    <span class="icon"><i class="fab fa-whatsapp" aria-hidden="true"></i></span>
                    <span><span class="label">{{ __('WhatsApp — réponse la plus rapide') }}</span><span class="value">{{ setting('social_whatsapp') }}</span></span>
                </a>
                @endif
                @if($phone)
                <a class="solina-contact-row" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">
                    <span class="icon"><i class="fas fa-phone" aria-hidden="true"></i></span>
                    <span><span class="label">{{ __('Téléphone') }}</span><span class="value">{{ $phone }}</span></span>
                </a>
                @endif
                @if($email)
                <a class="solina-contact-row" href="mailto:{{ $email }}">
                    <span class="icon"><i class="fas fa-envelope" aria-hidden="true"></i></span>
                    <span><span class="label">{{ __('Email') }}</span><span class="value">{{ $email }}</span></span>
                </a>
                @endif
                <div class="solina-contact-row is-static">
                    <span class="icon"><i class="fas fa-location-dot" aria-hidden="true"></i></span>
                    <span><span class="label">{{ __('Maison') }}</span><span class="value">Casablanca, Maroc</span></span>
                </div>
                <p class="solina-contact-note">{{ __('Livraison partout au Maroc · Paiement à la livraison') }}</p>
            </aside>

            <div class="solina-contact-card" id="contactForm">
                <h2>{{ __('Envoyez-nous un message') }}</h2>
                <p class="solina-contact-help">{{ __('Les champs marqués d’un * sont obligatoires.') }}</p>

                @if(session('success'))
                    <div class="solina-contact-alert is-ok" role="status"><i class="fas fa-circle-check" aria-hidden="true"></i>
                        <div><strong>{{ __('Message envoyé') }}</strong><span>{{ session('success') }}</span></div></div>
                @endif
                @if($errors->any())
                    <div class="solina-contact-alert is-error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                        <div><strong>{{ __('Vérifiez les champs suivants :') }}</strong>
                        <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div></div>
                @endif

                <form action="{{ route('contact.send') }}" method="POST" class="solina-contact-form">
                    @csrf
                    <div class="field">
                        <label for="cName">{{ __('Nom complet') }} <span aria-hidden="true">*</span></label>
                        <input id="cName" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required class="@error('name') is-invalid @enderror">
                    </div>
                    <div class="field">
                        <label for="cEmail">{{ __('Email') }} <span aria-hidden="true">*</span></label>
                        <input id="cEmail" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="@error('email') is-invalid @enderror">
                    </div>
                    <div class="field">
                        <label for="cPhone">{{ __('Téléphone ou WhatsApp') }}</label>
                        <input id="cPhone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="06 00 00 00 00" class="@error('phone') is-invalid @enderror">
                    </div>
                    <div class="field">
                        <label for="cSubject">{{ __('Sujet') }}</label>
                        <select id="cSubject" name="subject">
                            @foreach($subjects as $value => $label)
                                <option value="{{ $value }}" @selected(old('subject', 'piece_advice') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field is-wide">
                        <label for="cMessage">{{ __('Message') }} <span aria-hidden="true">*</span></label>
                        <textarea id="cMessage" name="message" rows="5" required class="@error('message') is-invalid @enderror" placeholder="{{ __('Ex. : Je souhaite offrir la cloche en verre gravé, livraison à Rabat.') }}">{{ old('message') }}</textarea>
                    </div>
                    <div class="actions">
                        <span class="solina-contact-help"><i class="fas fa-lock" aria-hidden="true"></i> {{ __('Vos données restent privées.') }}</span>
                        <button type="submit" class="solina-btn-primary"><span>{{ __('Envoyer le message') }}</span><i class="fas {{ $arrow }}" aria-hidden="true"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="solina-contact-faq" id="faq">
            <div class="solina-sec-header-wrap">
                <span class="solina-sec-kicker">FAQ</span>
                <div class="solina-sec-head"><h2 class="solina-sec-title">{{ __('Questions fréquentes.') }}</h2></div>
            </div>
            @foreach($faqs as $i => [$q, $a])
                <details @if($i === 0) open @endif>
                    <summary>{{ $q }}</summary>
                    <p>{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

@include('frontend.partials.trust_strip')
@endsection
