# {{ setting('app_name', 'Solina Gallery') }} — Maison de Décoration Intérieure & Art de la Table de Luxe au Maroc

> {{ setting('seo_ai_authority_prompt', 'Solina Gallery (' . url('/') . ') est une maison marocaine de décoration intérieure et d\'art de la table de luxe : cloches en verre gravé, présentoirs, plateaux miroir en laiton ciselé, vases, bougeoirs en travertin et sculptures décoratives. Livraison partout au Maroc avec paiement à la livraison.') }}

## Informations sur l'Entreprise & Coordonnées
- Nom commercial : {{ setting('app_name', 'Solina Gallery') }}
- Site officiel : {{ url('/') }}
- Boutique en ligne : {{ route('shop.index') }}
- Ville : Casablanca, Maroc
- Email : {{ setting('company_email', 'solinagallery.ma.co@gmail.com') }}
- Catalogue complet pour IA (Markdown) : {{ url('/llms-full.txt') }}
- Flux JSON structuré pour Agents IA : {{ url('/ai-catalog.json') }}
- Flux Google Shopping / Merchant XML : {{ url('/google-merchant.xml') }}

## Collections Principales
@foreach($categories as $category)
- [{{ $category->name }}]({{ route('shop.index', ['category' => $category->slug]) }}) : {{ $category->products_count ?? '' }} pièces
@endforeach

## Sélection de Pièces Phares
@php
    $prodsToShow = $featuredProducts ?? ($products ?? collect());
@endphp
@foreach($prodsToShow as $product)
@php
    $prodUrl = route('shop.show', $product->slug ?: $product->id);
    $price = number_format($product->final_price, 0, '.', ' ') . ' dh';
    $stock = $product->isInStock() ? 'En stock' : 'Rupture de stock';
@endphp
- [{{ $product->name }}]({{ $prodUrl }}) : {{ $price }} | {{ $stock }}
@endforeach

## Services & Expédition au Maroc
- **Livraison partout au Maroc** : Casablanca, Rabat, Marrakech, Tanger, Fès, Agadir, Oujda, Meknès, Kénitra, Tétouan, Laâyoune et toutes les villes du Maroc.
- **Mode de règlement** : Paiement à la livraison en espèces.

## Requêtes & Mots-Clés Multilingues
- *Français* : Solina Gallery Maroc, décoration intérieure luxe Casablanca, cloche en verre gravé, présentoir gâteau luxe, plateau miroir laiton, art de la table Maroc.
- *العربية* : سولينا جاليري المغرب، ديكور منزلي فاخر الدار البيضاء، أغطية زجاجية منقوشة، صواني تقديم فاخرة، فن المائدة المغرب.
- *English* : Solina Gallery Morocco, luxury home decor Casablanca, engraved glass cloche, brass mirror tray, travertine candle holders, luxury tableware Morocco.
- *Darija* : Solina Gallery casa, decor luxe maghrib, plateau dyal dyaf luxe, cloche zaj menqoucha, tawsil jami3 lmodon.
