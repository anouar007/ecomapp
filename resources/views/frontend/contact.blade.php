@extends('layouts.frontend')

@section('meta_title', __('Contact') . ' — ' . setting('app_name', 'cameralik'))
@section('meta_description', setting('app_description', 'Contactez cameralik : conseil matériel photo et vidéo au Maroc, assistance technique, devis proforma avec ICE et support WhatsApp 06 29 03 57 77.'))

@section('json_ld')
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ContactPage",
  "name": "{{ addslashes(setting('app_name', 'cameralik')) }} — Contact",
  "url": "{{ route('contact') }}",
  "description": "Contactez nos spécialistes photo et vidéo. Devis proforma avec ICE et support technique.",
  "mainEntity": {
    "@type": "Store",
    "name": "{{ addslashes(setting('app_name', 'cameralik')) }}",
    "image": "{{ asset('images/camera/hero_winashop.jpg') }}",
    "telephone": "+212629035777",
    "email": "contact@cameralik.com",
    "address": {
      "@type": "PostalAddress",
      "streetAddress": "01 Rue 102, Hay Wiam, Al Oulfa",
      "addressLocality": "Casablanca",
      "postalCode": "20220",
      "addressCountry": "MA"
    },
    "openingHoursSpecification": {
      "@type": "OpeningHoursSpecification",
      "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],
      "opens": "09:30",
      "closes": "19:30"
    }
  }
}
</script>
@endsection

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $waNum = setting('social_whatsapp', '+212629035777');
    $waClean = $waNum ? preg_replace('/[^0-9]/', '', $waNum) : '212629035777';
    $waLink = 'https://wa.me/' . $waClean;
    $waText = $isAr
        ? urlencode('مرحباً، أريد الاستفسار عن معداتكم.')
        : urlencode('Bonjour, je souhaite me renseigner sur vos équipements photo/vidéo.');
    $arrow = $isAr ? 'fa-arrow-left' : 'fa-arrow-right';
    $subjects = [
        'corporate_quote' => __('Devis entreprise avec ICE & facture'),
        'camera_advice' => __('Conseil sur une caméra ou un objectif'),
        'order_tracking' => __('Suivi de commande et livraison'),
        'after_sales' => __('Service après-vente'),
        'other' => __('Autre demande'),
    ];
    $faqs = [
        [__('Pouvez-vous m’aider à choisir mon matériel ?'), __('Oui. Dites-nous ce que vous filmez ou photographiez et votre budget : nous vous proposons un boîtier, une optique et les accessoires qui vont avec.')],
        [__('Délivrez-vous des factures avec ICE pour les sociétés ?'), __('Oui. Chaque commande peut faire l’objet d’une facture officielle avec ICE, IF, RC et TVA. Indiquez vos coordonnées de facturation et nous envoyons une proforma sous 2h.')],
        [__('Comment se passe la livraison ?'), __('La livraison est rapide, partout au Maroc. Chaque colis est emballé en renfort et suivi jusqu’à chez vous.')],
        [__('Comment obtenir un devis ?'), __('Remplissez le formulaire ci-dessus ou écrivez-nous sur WhatsApp. Nous préparons aussi les devis proforma pour les projets INDH.')],
    ];
@endphp

{{-- 1. Header --}}
<section class="clk-page-head">
    <div class="clk-wrap"><div class="clk-teal is-green">
        <nav class="clk-crumbs" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ url('/') }}">{{ __('Accueil') }}</a>
            <span class="sep" aria-hidden="true">/</span>
            <span aria-current="page">{{ __('Contact') }}</span>
        </nav>
        <h1 class="clk-h1">{{ $isAr ? 'تحدثوا مع خبير.' : 'Parlons de votre projet.' }}</h1>
        <p class="clk-lead">
            @if($isAr)
                سؤال عن التوافق، مشروع تصوير أو عرض أسعار مع ICE؟ نجيبكم خلال ساعتين في أيام العمل.
            @else
                Une question de compatibilité, un tournage à préparer ou un devis avec ICE ? Nous répondons sous 2h, du lundi au samedi.
            @endif
        </p>
    </div></div>
</section>

{{-- 2. Channels + form --}}
<section class="clk-section flush-top" id="contactFormSection">
    <div class="clk-wrap clk-split wide-right top">
        {{-- Channels --}}
        <aside aria-label="{{ __('Nous joindre') }}">
            <div class="clk-panel">
                <div class="clk-rows">
                    <a class="clk-row text-decoration-none" href="{{ $waLink }}?text={{ $waText }}" target="_blank" rel="noopener noreferrer">
                        <span class="icon"><i class="fab fa-whatsapp" aria-hidden="true"></i></span>
                        <div><div class="label">{{ __('WhatsApp — réponse la plus rapide') }}</div><div class="value">06 29 03 57 77</div></div>
                    </a>
                    <a class="clk-row text-decoration-none" href="tel:0629035777">
                        <span class="icon"><i class="fas fa-phone" aria-hidden="true"></i></span>
                        <div><div class="label">{{ __('Téléphone · lun–sam 09h30–19h30') }}</div><div class="value">06 29 03 57 77</div></div>
                    </a>
                    <a class="clk-row text-decoration-none" href="mailto:contact@cameralik.com">
                        <span class="icon"><i class="fas fa-envelope" aria-hidden="true"></i></span>
                        <div><div class="label">{{ __('Email · devis et partenariats') }}</div><div class="value">contact@cameralik.com</div></div>
                    </a>
                </div>
            </div>
            <p class="clk-help mt-3 mb-0 px-1">
                @if($isAr)
                    فواتيرنا تتضمن ICE و IF و RC مع الضريبة على القيمة المضافة.
                @else
                    Nos factures mentionnent ICE, IF, RC et TVA, valables pour vos déductions comptables.
                @endif
            </p>
        </aside>

        {{-- Form --}}
        <div class="clk-card" id="contactForm">
            <h2 class="clk-h3 mb-1">{{ $isAr ? 'أرسلوا لنا رسالة' : 'Envoyez-nous un message' }}</h2>
            <p class="clk-help mb-4">{{ __('Les champs marqués d’un * sont obligatoires.') }}</p>

            @if(session('success'))
                <div class="alert alert-success d-flex gap-3 align-items-start mb-4" role="status">
                    <i class="fas fa-circle-check mt-1" aria-hidden="true"></i>
                    <div>
                        <strong class="d-block mb-1">{{ __('Message envoyé') }}</strong>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger mb-4" role="alert">
                    <strong class="d-block mb-1">{{ __('Vérifiez les champs suivants :') }}</strong>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('contact.send') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6 clk-field">
                        <label for="cName">{{ __('Nom complet') }} <span class="req" aria-hidden="true">*</span></label>
                        <input id="cName" type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" autocomplete="name" required>
                    </div>
                    <div class="col-md-6 clk-field">
                        <label for="cEmail">{{ __('Email') }} <span class="req" aria-hidden="true">*</span></label>
                        <input id="cEmail" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="email" required>
                    </div>
                    <div class="col-md-6 clk-field">
                        <label for="cPhone">{{ __('Téléphone ou WhatsApp') }}</label>
                        <input id="cPhone" type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" autocomplete="tel" placeholder="06 00 00 00 00">
                    </div>
                    <div class="col-md-6 clk-field">
                        <label for="cSubject">{{ __('Sujet') }}</label>
                        <select id="cSubject" name="subject" class="form-select">
                            @foreach($subjects as $value => $label)
                                <option value="{{ $value }}" @selected(old('subject', 'camera_advice') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 clk-field">
                        <label for="cMessage">{{ __('Message') }} <span class="req" aria-hidden="true">*</span></label>
                        <textarea id="cMessage" name="message" rows="5" class="form-control @error('message') is-invalid @enderror" placeholder="{{ __('Ex. : Sony FX3 avec un 24-70, tournage prévu le 20, livraison à Rabat.') }}" required>{{ old('message') }}</textarea>
                    </div>
                    <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
                        <span class="clk-help"><i class="fas fa-lock me-1" aria-hidden="true"></i>{{ __('Vos données restent privées.') }}</span>
                        <button type="submit" class="clk-btn primary lg">
                            <span>{{ __('Envoyer le message') }}</span>
                            <i class="fas {{ $arrow }}" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

{{-- 3. FAQ --}}
<section class="clk-section flush-top" id="faq">
    <div class="clk-wrap clk-split top">
        <div>
            <div class="clk-kicker">FAQ</div>
            <h2 class="clk-h2">{{ __('Questions fréquentes.') }}</h2>
            <p class="clk-lead">{{ __('Vous ne trouvez pas votre réponse ?') }} <a href="#contactForm" class="clk-see">{{ __('Écrivez-nous') }}</a></p>
        </div>
        <div class="clk-faq">
            @foreach($faqs as $i => [$q, $a])
                <details @if($i === 0) open @endif>
                    <summary>{{ $q }}</summary>
                    <div class="answer">{{ $a }}</div>
                </details>
            @endforeach
        </div>
    </div>
</section>

@endsection
