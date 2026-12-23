@extends('layouts.app')

@section('title', 'Commande #' . $order->order_number)

@section('content')
    <!-- En-tête de la page (Clean & Pro) -->
    <div class="brand-header">
        <div class="d-flex align-items-center gap-2.5">
            <div class="brand-header-icon flex-shrink-0">
                <i class="fas fa-receipt"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 text-muted small mb-1">
                    <a href="{{ route('orders.index') }}" class="text-decoration-none text-muted">Commandes</a>
                    <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    <span class="text-dark fw-semibold font-monospace">#{{ $order->order_number }}</span>
                    <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    <span class="text-muted">Détails</span>
                </div>
                <h1 class="brand-title">Commande <span class="font-monospace">#{{ $order->order_number }}</span></h1>
                <p class="brand-subtitle">
                    Passée le <strong>{{ $order->created_at->format('d/m/Y') }}</strong> à {{ $order->created_at->format('H:i') }} &bull; 
                    Client : <strong>{{ $order->customer_name ?: 'Client invité' }}</strong>
                </p>
            </div>
        </div>

        <!-- Boutons d'action responsive -->
        <div class="brand-header-actions d-flex align-items-center gap-2 flex-wrap">
            <!-- Retour -->
            <a href="{{ route('orders.index') }}" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 text-secondary d-inline-flex align-items-center gap-1.5 shadow-2xs" title="Retour aux commandes">
                <i class="fas fa-arrow-left"></i> <span>Retour</span>
            </a>

            <!-- Modifier -->
            <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-danger rounded-pill px-3.5 py-1.5 shadow-xs d-inline-flex align-items-center gap-1.5 text-white" style="background: #dc2626; border-color: #dc2626;">
                <i class="fas fa-pencil-alt"></i> <span>Modifier</span>
            </a>
        </div>
    </div>

    <!-- Alerte Blacklist si client sur liste noire -->
    @if($order->is_blacklisted)
        <div class="alert alert-danger border-danger border-2 rounded-4 shadow-sm mb-4 d-flex align-items-start gap-3 p-3.5 bg-danger-subtle text-danger" role="alert">
            <div style="font-size: 1.6rem;" class="text-danger flex-shrink-0 mt-0.5">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="alert-heading fw-bold mb-0 text-danger d-flex align-items-center gap-2">
                        <span>ATTENTION : Client sur Liste Noire</span>
                        <span class="badge bg-danger text-white">Alerte sécurité</span>
                    </h5>
                    <form method="POST" action="{{ route('orders.toggle-blacklist', $order) }}" onsubmit="return confirm('Confirmer le retrait de ce client de la liste noire ?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger bg-white shadow-2xs rounded-pill px-3 py-1 fw-semibold">
                            <i class="fas fa-check-circle me-1 text-success"></i> Retirer de la liste noire
                        </button>
                    </form>
                </div>
                <div class="mt-1 text-danger-emphasis small">
                    <strong>Motif :</strong> {{ $order->blacklist_reason ?: 'Client blacklisté (motif non spécifié).' }}
                    @if($order->customer_record && $order->customer_record->blacklisted_at)
                        <span class="opacity-75 ms-2">&bull; Date d'inscription : {{ $order->customer_record->blacklisted_at->format('d/m/Y à H:i') }}</span>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Stepper de progression de la commande -->
    @php
        $steps = ['pending', 'processing', 'shipped', 'delivered'];
        $currentStatusIndex = array_search(strtolower($order->status), $steps);
        if (strtolower($order->status) === 'cancelled') $currentStatusIndex = -1;
    @endphp

    @if(strtolower($order->status) === 'cancelled')
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center gap-3 p-3">
            <i class="fas fa-times-circle fs-3 text-danger"></i>
            <div>
                <h6 class="fw-bold mb-0">Commande Annulée</h6>
                <div class="small opacity-75">Cette commande a été annulée le {{ $order->updated_at->format('d/m/Y à H:i') }}. Aucun envoi n'est prévu.</div>
            </div>
        </div>
    @else
        <div class="order-stepper-wrap mb-4">
            <div class="order-stepper">
                @php
                    $stepPercent = match($currentStatusIndex) {
                        0 => 0,
                        1 => 33,
                        2 => 66,
                        3 => 100,
                        default => 0
                    };
                @endphp
                <div class="order-stepper-track">
                    <div class="order-stepper-progress" style="width: {{ $stepPercent }}%;"></div>
                </div>

                @php
                    $stepLabels = [
                        'pending' => ['name' => 'En attente', 'icon' => 'fa-clock'],
                        'processing' => ['name' => 'En préparation', 'icon' => 'fa-cog'],
                        'shipped' => ['name' => 'Expédiée', 'icon' => 'fa-truck-fast'],
                        'delivered' => ['name' => 'Livrée', 'icon' => 'fa-circle-check'],
                    ];
                @endphp

                @foreach($steps as $idx => $stKey)
                    @php
                        $isDone = $idx < $currentStatusIndex;
                        $isCur = $idx === $currentStatusIndex;
                        $stClass = $isDone ? 'completed' : ($isCur ? 'active' : '');
                    @endphp
                    <div class="order-step-item {{ $stClass }}">
                        <div class="order-step-circle">
                            @if($isDone)
                                <i class="fas fa-check"></i>
                            @else
                                <i class="fas {{ $stepLabels[$stKey]['icon'] }}"></i>
                            @endif
                        </div>
                        <div class="order-step-text">
                            {{ $stepLabels[$stKey]['name'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row g-4">
        <!-- Colonne Principale (Gauche) : Articles et Notes -->
        <div class="col-12 col-lg-8">
            <!-- Articles commandés -->
            <div class="product-form-card mb-4">
                <div class="product-form-card-header">
                    <h2 class="product-form-card-title">
                        <i class="fas fa-box-open text-danger"></i> Articles commandés
                        <span class="badge rounded-pill bg-light text-secondary border px-2.5 ms-1" style="font-size: 0.72rem;">
                            {{ $order->items->count() }} article{{ $order->items->count() > 1 ? 's' : '' }}
                        </span>
                    </h2>
                </div>

                <!-- Desktop Table View -->
                <div class="table-responsive d-none d-md-block">
                    <table class="table align-middle mb-0">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th class="border-0 ps-3">Produit</th>
                                <th class="border-0 text-center">P.U. TTC</th>
                                <th class="border-0 text-center">Quantité</th>
                                <th class="border-0 text-end pe-3">Total TTC</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td class="ps-3 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div style="width: 48px; height: 48px; border-radius: 10px; overflow: hidden; background: #f8fafc; border: 1px solid #e2e8f0; flex-shrink: 0;">
                                                <img src="{{ $item->product ? $item->product->thumbnail : asset('images/camera/cat_cameras.jpg') }}" 
                                                     alt="{{ $item->product_name }}" 
                                                     style="width: 100%; height: 100%; object-fit: cover;"
                                                     onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                                            </div>
                                            <div>
                                                @if($item->product)
                                                    <a href="{{ route('products.edit', $item->product) }}" class="fw-bold text-dark text-decoration-none d-block hover-danger">
                                                        {{ $item->product_name }}
                                                    </a>
                                                @else
                                                    <span class="fw-bold text-dark d-block">{{ $item->product_name }}</span>
                                                @endif
                                                <div class="d-flex align-items-center gap-1.5 flex-wrap mt-0.5">
                                                    <span class="text-muted small font-monospace">SKU: {{ $item->product_sku ?: ($item->product->sku ?? 'N/A') }}</span>
                                                    @if($item->variant_name)
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-normal" style="font-size: 0.72rem;">
                                                            <i class="fas fa-layer-group me-1"></i>{{ $item->variant_name }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center py-3 fw-semibold text-secondary">
                                        {{ currency($item->price) }}
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge bg-light text-dark border px-2.5 py-1.5 fw-bold" style="border-radius: 8px;">
                                            x{{ $item->quantity }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-3 py-3 fw-bold text-dark font-heading">
                                        {{ currency($item->price * $item->quantity) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Items Cards (Touch-friendly) -->
                <div class="d-block d-md-none">
                    @foreach($order->items as $item)
                        <div class="p-3 border rounded-3 mb-2 bg-light bg-opacity-25">
                            <div class="d-flex align-items-start gap-2.5">
                                <div style="width: 50px; height: 50px; border-radius: 10px; overflow: hidden; background: #f8fafc; border: 1px solid #e2e8f0; flex-shrink: 0;">
                                    <img src="{{ $item->product ? $item->product->thumbnail : asset('images/camera/cat_cameras.jpg') }}" 
                                         alt="{{ $item->product_name }}" 
                                         style="width: 100%; height: 100%; object-fit: cover;"
                                         onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    @if($item->product)
                                        <a href="{{ route('products.edit', $item->product) }}" class="fw-bold text-dark text-decoration-none text-truncate d-block" style="font-size: 0.9rem;">
                                            {{ $item->product_name }}
                                        </a>
                                    @else
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 0.9rem;">
                                            {{ $item->product_name }}
                                        </div>
                                    @endif
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap mt-0.5">
                                        <span class="text-muted small font-monospace">SKU: {{ $item->product_sku ?: ($item->product->sku ?? 'N/A') }}</span>
                                        @if($item->variant_name)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-normal" style="font-size: 0.7rem;">
                                                <i class="fas fa-layer-group me-1"></i>{{ $item->variant_name }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                        <span class="badge bg-white text-dark border px-2 py-1">
                                            {{ currency($item->price) }} &times; {{ $item->quantity }}
                                        </span>
                                        <span class="fw-bold text-dark font-heading">
                                            {{ currency($item->price * $item->quantity) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Notes de la commande -->
            @if($order->notes)
                <div class="product-form-card">
                    <div class="product-form-card-header">
                        <h2 class="product-form-card-title">
                            <i class="fas fa-comment-dots text-warning"></i> Notes & Remarques
                        </h2>
                    </div>
                    <div class="p-3 rounded-3 bg-light border text-secondary" style="font-style: italic; line-height: 1.6; border-left: 3px solid #dc2626 !important;">
                        &ldquo;{{ $order->notes }}&rdquo;
                    </div>
                </div>
            @endif
        </div>

        <!-- Colonne Latérale (Droite) : Récapitulatif, Client & Paiement -->
        <div class="col-12 col-lg-4">
            <!-- Récapitulatif Financier -->
            <div class="product-form-card mb-4">
                <div class="product-form-card-header">
                    <h2 class="product-form-card-title">
                        <i class="fas fa-calculator text-success"></i> Récapitulatif Financier
                    </h2>
                </div>

                <div class="d-flex flex-column gap-2.5">
                    <div class="d-flex justify-content-between align-items-center text-secondary small">
                        <span>Sous-total HT</span>
                        <span class="fw-semibold text-dark">{{ currency($order->subtotal) }}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-secondary small">
                        <span>{{ setting('tax_label', 'TVA') }} ({{ floatval(setting('tax_rate', 20)) }}%)</span>
                        <span class="fw-semibold text-dark">{{ currency($order->tax) }}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-secondary small">
                        <span>Frais de livraison</span>
                        <span class="fw-semibold text-dark">{{ $order->shipping_cost > 0 ? currency($order->shipping_cost) : 'Gratuit' }}</span>
                    </div>

                    @if($order->discount > 0)
                        <div class="d-flex justify-content-between align-items-center text-success small">
                            <span>Remise</span>
                            <span class="fw-semibold">-{{ currency($order->discount) }}</span>
                        </div>
                    @endif

                    <div class="pt-2.5 mt-1 border-top d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark fs-6">Total TTC</span>
                        <span class="fw-extrabold font-heading text-danger fs-4">{{ currency($order->total) }}</span>
                    </div>

                    <!-- Statut du Paiement -->
                    @php
                        $payLower = strtolower($order->payment_status);
                        $payBadgeClass = match($payLower) {
                            'paid', 'payé' => 'pay-badge-paid',
                            'failed', 'échoué' => 'pay-badge-failed',
                            'refunded', 'remboursé' => 'pay-badge-refunded',
                            default => 'pay-badge-pending'
                        };
                        $payText = match($payLower) {
                            'paid' => 'Règlement Confirmé (Payé)',
                            'failed' => 'Paiement Échoué',
                            'refunded' => 'Commande Remboursée',
                            default => 'En attente de paiement'
                        };
                    @endphp
                    <div class="mt-2 text-center p-2.5 rounded-pill {{ $payBadgeClass }} fw-semibold small">
                        <i class="fas fa-credit-card me-1.5"></i> {{ $payText }}
                    </div>
                </div>
            </div>

            <!-- Fiche Client & Livraison -->
            <div class="product-form-card mb-4 {{ $order->is_blacklisted ? 'border-danger' : '' }}">
                <div class="product-form-card-header d-flex align-items-center justify-content-between">
                    <h2 class="product-form-card-title m-0">
                        <i class="fas fa-user-circle text-primary"></i> Client & Livraison
                    </h2>
                    @if($order->is_blacklisted)
                        <span class="badge bg-danger text-white fw-bold px-2 py-1" style="font-size: 0.72rem;">
                            <i class="fas fa-ban me-1"></i>Liste Noire
                        </span>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                    <div style="width: 44px; height: 44px; border-radius: 10px; background: {{ $order->is_blacklisted ? '#FBF3F1' : '#F2ECE1' }}; color: {{ $order->is_blacklisted ? '#8C3B32' : '#8D6C3A' }}; font-weight: 700; font-size: 1.05rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid {{ $order->is_blacklisted ? '#E5C8C3' : '#D5C7B2' }};">
                        @if($order->is_blacklisted)
                            <i class="fas fa-ban"></i>
                        @else
                            {{ strtoupper(substr($order->customer_name ?: 'C', 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-bold text-dark fs-6 text-truncate">{{ $order->customer_name ?: 'Client invité' }}</div>
                        <div class="text-muted small">
                            @if($order->customer_record)
                                {{ $order->customer_record->total_orders }} commande(s) &bull; {{ currency($order->customer_record->total_spent) }}
                            @else
                                Client de passage
                            @endif
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3">
                    @if($order->customer_phone)
                        <div>
                            <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 0.68rem; letter-spacing: 0.08em;">Téléphone</div>
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <a href="tel:{{ $order->customer_phone }}" class="text-decoration-none text-dark fw-semibold">
                                    <i class="fas fa-phone-alt me-1.5 text-muted" style="font-size: 0.8rem;"></i>{{ $order->customer_phone }}
                                </a>
                                @php
                                    $cleanPhone = preg_replace('/[^0-9]/', '', $order->customer_phone);
                                    if (str_starts_with($cleanPhone, '0')) {
                                        $cleanPhone = '212' . substr($cleanPhone, 1);
                                    }
                                @endphp
                                <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none px-2.5 py-1" title="Contacter sur WhatsApp">
                                    <i class="fab fa-whatsapp me-1"></i>WhatsApp
                                </a>
                            </div>
                        </div>
                    @endif

                    @if($order->customer_email)
                        <div>
                            <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 0.68rem; letter-spacing: 0.08em;">Adresse e-mail</div>
                            <a href="mailto:{{ $order->customer_email }}" class="text-decoration-none text-dark text-break d-inline-flex align-items-center gap-1.5" style="font-size: 0.9rem;">
                                <i class="far fa-envelope text-muted" style="font-size: 0.8rem;"></i>{{ $order->customer_email }}
                            </a>
                        </div>
                    @endif

                    @if($order->shipping_city || $order->shipping_address)
                        <div class="pt-2 border-top">
                            <div class="text-uppercase text-muted fw-semibold mb-1.5" style="font-size: 0.68rem; letter-spacing: 0.08em;">Adresse de livraison</div>
                            <div class="p-2.5 rounded-3" style="background: #F8F4ED; border: 1px solid #E5DCCF;">
                                @if($order->shipping_city)
                                    <div class="fw-bold text-dark mb-0.5" style="font-size: 0.92rem;">
                                        <i class="fas fa-location-dot me-1.5" style="color: #8D6C3A;"></i>{{ $order->shipping_city }}
                                    </div>
                                @endif
                                @if($order->shipping_address)
                                    <div class="text-dark" style="font-size: 0.88rem; line-height: 1.45;">{{ $order->shipping_address }}</div>
                                @endif
                                @if($order->shipping_zip && $order->shipping_zip !== 'N/A')
                                    <div class="text-muted small mt-0.5">Code postal : {{ $order->shipping_zip }}</div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Détails du Règlement -->
            <div class="product-form-card">
                <div class="product-form-card-header">
                    <h2 class="product-form-card-title">
                        <i class="fas fa-money-check-dollar text-secondary"></i> Modalités de Paiement
                    </h2>
                </div>

                <div class="d-flex flex-column gap-2.5 small">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Mode :</span>
                        <span class="fw-bold text-dark text-capitalize">{{ str_replace('_', ' ', $order->payment_method ?: 'Non spécifié') }}</span>
                    </div>

                    @if($order->transaction_id)
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Réf. Transaction :</span>
                            <span class="font-monospace fw-semibold text-dark">{{ $order->transaction_id }}</span>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Date d'enregistrement :</span>
                        <span class="text-dark">{{ $order->created_at->format('d/m/Y à H:i') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal d'ajout à la Liste Noire -->
    <div class="modal fade" id="blacklistOrderModal" tabindex="-1" aria-labelledby="blacklistOrderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom px-4 pt-4 pb-3" style="background: #fef2f2; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                    <div class="d-flex align-items-center gap-2.5">
                        <div style="width: 38px; height: 38px; border-radius: 10px; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; border: 1px solid #fecaca;">
                            <i class="fas fa-ban"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-danger mb-0" id="blacklistOrderModalLabel">Placer sur Liste Noire</h5>
                            <div class="text-muted small">Ce client sera signalé sur toutes ses commandes futures</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <form method="POST" action="{{ route('orders.toggle-blacklist', $order) }}">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="small text-muted mb-1">Client concerné :</div>
                            <div class="fw-bold text-dark fs-6">{{ $order->customer_name ?: 'Client sans nom' }}</div>
                            <div class="small text-secondary">{{ $order->customer_phone ?: $order->customer_email }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark small">Motif du blacklistage <span class="text-danger">*</span></label>
                            <select name="reason_preset" class="form-select form-select-sm mb-2" onchange="if(this.value){ document.getElementById('customReason').value = this.value; }">
                                <option value="">-- Choisir un motif fréquent --</option>
                                <option value="Colis refusé à la livraison sans motif">Colis refusé à la livraison sans motif</option>
                                <option value="Fausse commande / Numéro injoignable">Fausse commande / Numéro injoignable</option>
                                <option value="Impayé / Chèque rejeté">Impayé / Chèque rejeté</option>
                                <option value="Comportement abusif / Harcèlement">Comportement abusif / Harcèlement</option>
                                <option value="Retours répétés injustifiés">Retours répétés injustifiés</option>
                            </select>
                            <textarea name="reason" id="customReason" class="form-control" rows="3" placeholder="Précisez la raison détaillée du blacklistage..." required>Colis refusé à la livraison sans motif</textarea>
                            <div class="form-text small">Cette note sera visible par tous les administrateurs lors de la réception de nouvelles commandes.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3 bg-light" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-sm btn-danger rounded-pill px-4 py-1.5 fw-semibold shadow-xs" style="background: #dc2626; border-color: #dc2626;">
                            <i class="fas fa-ban me-1.5"></i> Confirmer le Blacklistage
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
