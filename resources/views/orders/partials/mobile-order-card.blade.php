@php
    $stLower = strtolower($order->status);
    $normalizedStatus = match($stLower) {
        'delivered', 'livrée' => 'delivered',
        'livraison_incomplete', 'livraison incomplète' => 'livraison_incomplete',
        'shipped', 'expédiée' => 'shipped',
        'ready', 'prête', 'prete' => 'ready',
        'processing', 'en cours' => 'processing',
        'en_traitement', 'en traitement' => 'en_traitement',
        'en_demande' => 'en_demande',
        'reserved', 'réservé' => 'reserved',
        'cancelled', 'annulée' => 'cancelled',
        'retour' => 'retour',
        default => 'pending'
    };
    $statusStyle = match($normalizedStatus) {
        'delivered' => ['bg' => 'rgb(70 163 0)', 'color' => '#ffffff', 'border' => 'rgb(56 130 0)', 'dot' => 'dot-green', 'text' => 'Livrée'],
        'livraison_incomplete' => ['bg' => '#059669', 'color' => '#ffffff', 'border' => '#047857', 'dot' => 'dot-livraison-incomplete', 'text' => 'Livraison incomplète'],
        'shipped' => ['bg' => '#0093ac', 'color' => '#ffffff', 'border' => '#0e7490', 'dot' => 'dot-teal', 'text' => 'Expédiée'],
        'ready' => ['bg' => 'rgb(133 144 0)', 'color' => '#ffffff', 'border' => 'rgb(107 116 0)', 'dot' => 'dot-lime', 'text' => 'Prête'],
        'processing' => ['bg' => '#2563eb', 'color' => '#ffffff', 'border' => '#1d4ed8', 'dot' => 'dot-blue', 'text' => 'En cours'],
        'en_traitement' => ['bg' => '#ffc708', 'color' => '#000000', 'border' => '#d9a400', 'dot' => 'dot-gold', 'text' => 'En Traitement'],
        'en_demande' => ['bg' => '#c61aff', 'color' => '#ffffff', 'border' => '#a800e0', 'dot' => 'dot-indigo', 'text' => 'Sur Commande'],
        'reserved' => ['bg' => '#7c3aed', 'color' => '#ffffff', 'border' => '#6d28d9', 'dot' => 'dot-purple', 'text' => 'Réservé'],
        'cancelled' => ['bg' => '#dc2626', 'color' => '#ffffff', 'border' => '#b91c1c', 'dot' => 'dot-red', 'text' => 'Annulée'],
        'retour' => ['bg' => '#ea580c', 'color' => '#ffffff', 'border' => '#c2410c', 'dot' => 'dot-retour', 'text' => 'Retour'],
        default => ['bg' => '#c06700', 'color' => '#ffffff', 'border' => '#9e5400', 'dot' => 'dot-amber', 'text' => 'En attente']
    };
@endphp

<div class="mobile-order-card mobile-order-status-{{ $normalizedStatus }} my-2" id="mobile-order-card-{{ $order->id }}">
    <!-- Top Header: Clean 3-Row Stack (ID+Total, Date+Channel+Benefit, Tax+Payment+Facture) -->
    <div class="mobile-order-header">
        {{-- Row 1: Order Number + Copy & Total Price --}}
        <div class="d-flex align-items-center justify-content-between gap-2 w-100">
            <div class="d-flex align-items-center gap-1 min-w-0">
                <a href="{{ route('orders.show', $order) }}" class="mobile-order-num text-truncate" title="Voir la commande">
                    <i class="fas fa-receipt text-danger opacity-75"></i>
                    #{{ $order->order_number }}
                </a>
                <button type="button" 
                        class="mobile-copy-btn flex-shrink-0" 
                        onclick="copyOrderNumber('{{ $order->order_number }}', this)" 
                        title="Copier le N°">
                    <i class="far fa-copy"></i>
                </button>
                <span id="mob-client-inv-icon-{{ $order->id }}"
                      class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0 {{ $order->shouldHighlightClientInvoice() ? '' : 'd-none' }}"
                      style="width: 22px; height: 22px; background: #dc2625; color: #ffffff; font-size: 0.68rem;"
                      title="Facture client à envoyer (non encore envoyée)">
                    <i class="fas fa-file-invoice"></i>
                </span>
            </div>
            <div class="mobile-order-price tabular-nums flex-shrink-0" id="mob-order-total-{{ $order->id }}">
                {{ $order->formatted_total }}
            </div>
        </div>

        {{-- Row 2: Channel, Date, Status Chips & Benefit --}}
        <div class="d-flex align-items-center justify-content-between gap-1.5 flex-wrap w-100">
            <div class="d-flex align-items-center gap-1.5 flex-wrap min-w-0">
                @if(!empty($showChannelBadge))
                    @php $cardIsPos = $order->isPosOrder(); @endphp
                    <span class="order-channel-pill is-compact {{ $cardIsPos ? 'is-pos' : 'is-web' }}">
                        <i class="fas {{ $cardIsPos ? 'fa-cash-register' : 'fa-globe' }}"></i>
                        <span>{{ $cardIsPos ? 'POS' : 'Site Web' }}</span>
                    </span>
                @endif
                <span class="mobile-order-date m-0">
                    <i class="far fa-clock me-1 opacity-75"></i>{{ $order->created_at->format('d/m/Y') }} à {{ $order->created_at->format('H:i') }}
                </span>
                @if($order->isDevisRequest())
                    <span class="badge {{ $order->isDevisFacture() ? 'bg-success-subtle text-success border-success-subtle' : 'bg-secondary-subtle text-dark border-secondary-subtle' }} border rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">
                        <i class="fas {{ $order->isDevisFacture() ? 'fa-file-invoice' : 'fa-file-signature' }} me-1"></i>{{ $order->isDevisFacture() ? 'Facture' : 'Devis' }}
                    </span>
                @endif
                @if($order->is_edited)
                    <span class="order-edited-pill" title="{{ $order->edited_tooltip }}">
                        <i class="fas fa-pen-to-square"></i>
                        <span>Modifiée</span>
                    </span>
                @endif
                @php $forcedOosItems = $order->forcedOutOfStockItems(); @endphp
                @if($forcedOosItems->isNotEmpty())
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0.5"
                          style="font-size: 0.65rem;"
                          title="Produit hors stock (forcé) : {{ $forcedOosItems->pluck('display_name')->implode(', ') }}">
                        <i class="fas fa-triangle-exclamation text-warning me-1"></i>Rupture ({{ $forcedOosItems->count() }})
                    </span>
                @endif
            </div>

            @if(!empty($canViewBenefit) && !empty($orderBenefit))
                @php
                    $mbCancelled = !empty($orderBenefit['is_cancelled']);
                    $mbHasCost = !empty($orderBenefit['has_cost']);
                    $mbProfit = (float) ($orderBenefit['profit'] ?? 0);
                    $mbMargin = (float) ($orderBenefit['margin'] ?? 0);
                    $mbCost = (float) ($orderBenefit['cost'] ?? 0);
                    $mbRev = (float) ($orderBenefit['revenue'] ?? 0);
                    $mbPillClass = $mbCancelled || !$mbHasCost ? 'is-muted' : ($mbProfit >= 0 ? 'is-positive' : 'is-negative');
                    $mbPrefix = $mbProfit > 0 ? '+' : '';
                    $mbTitle = $mbCancelled
                        ? 'Commande annulée — Bénéfice non comptabilisé'
                        : ($mbHasCost
                            ? 'Bénéfice ' . (!empty($orderBenefit['is_fifo']) ? 'FIFO' : 'catalogue') . ' • Coût : ' . currency($mbCost) . ' • CA articles : ' . currency($mbRev) . (!empty($orderBenefit['has_missing_cost']) ? ' (coût manquant sur certains articles)' : '')
                            : 'Prix d\'achat non défini pour les articles de cette commande');
                @endphp
                <div class="d-flex align-items-center flex-shrink-0" id="mob-order-benefit-{{ $order->id }}">
                    <span class="order-benefit-pill {{ $mbPillClass }}" style="font-size: 0.63rem; padding: 2px 7px;" title="{{ $mbTitle }}">
                        @if($mbCancelled)
                            <span>—</span>
                        @elseif(!$mbHasCost)
                            <span>N/D</span>
                        @else
                            <span>{{ $mbPrefix }}{{ currency($mbProfit) }}</span>
                            <span class="order-benefit-margin">({{ number_format($mbMargin, 1, ',', '') }}%)</span>
                        @endif
                    </span>
                </div>
            @endif
        </div>

        {{-- Row 3: Payment Status, Tax Mode, Invoice Request --}}
        @php
            $mobTaxMode = $order->normalized_tax_mode;
            $payStatus = strtolower($order->payment_status);
            $isPaid = in_array($payStatus, ['paid', 'payé']);
            $payPillClass = match($payStatus) {
                'paid', 'payé' => 'paid',
                'partial', 'partiel' => 'partial',
                'failed', 'échoué' => 'failed',
                'refunded', 'remboursé' => 'refunded',
                default => 'pending'
            };
            $payPillLabel = match($payStatus) {
                'paid', 'payé' => 'Payé',
                'partial', 'partiel' => 'Avance',
                'failed', 'échoué' => 'Échoué',
                'refunded', 'remboursé' => 'Remboursé',
                default => 'En attente'
            };
            $payPillIcon = match($payStatus) {
                'paid', 'payé' => 'fa-check-circle',
                'partial', 'partiel' => 'fa-circle-half-stroke',
                'failed', 'échoué' => 'fa-exclamation-circle',
                'refunded', 'remboursé' => 'fa-undo',
                default => 'fa-clock'
            };
        @endphp
        <div class="mobile-order-price-badges d-flex align-items-center gap-1.5 flex-wrap w-100">
            @php
                $mobNormPayStatus = match($payStatus) {
                    'paid', 'payé' => 'paid',
                    'partial', 'partiel' => 'partial',
                    'failed', 'échoué' => 'failed',
                    'refunded', 'remboursé' => 'refunded',
                    default => 'pending'
                };
            @endphp
            <!-- Interactive Payment Status Dropdown -->
            <div class="dropdown d-inline-block">
                <button type="button"
                        class="mobile-order-pay-pill {{ $payPillClass }} dropdown-toggle"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="true"
                        data-bs-boundary="viewport"
                        data-bs-popper-config='{"strategy":"fixed"}'
                        data-total="{{ round((float) $order->total, 2) }}"
                        data-paid-amount="{{ round((float) ($order->paid_amount ?? 0), 2) }}"
                        data-due-date="{{ $order->payment_due_date?->format('Y-m-d') ?? '' }}"
                        aria-expanded="false"
                        id="mob-pay-pill-{{ $order->id }}"
                        title="Changer le statut de paiement">
                    <i class="fas {{ $payPillIcon }}" id="mob-pay-icon-{{ $order->id }}"></i>
                    <span id="mob-pay-label-{{ $order->id }}">{{ $payPillLabel }}</span>
                    <i class="fas fa-chevron-down ms-0.5" style="font-size: 0.55rem;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5 status-dropdown-menu text-start" aria-labelledby="mob-pay-pill-{{ $order->id }}">
                    <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut de paiement</li>
                    <li>
                        <button type="button" data-payment-status="pending" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobNormPayStatus === 'pending' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'pending')">
                            <span><span class="status-dot dot-amber me-1.5"></span> En attente</span>
                            @if($mobNormPayStatus === 'pending') <i class="fas fa-check text-warning small"></i> @endif
                        </button>
                    </li>
                    <li>
                        <button type="button" data-payment-status="partial" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobNormPayStatus === 'partial' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'partial')">
                            <span><span class="status-dot dot-blue me-1.5"></span> Avance</span>
                            @if($mobNormPayStatus === 'partial') <i class="fas fa-check text-primary small"></i> @endif
                        </button>
                    </li>
                    <li>
                        <button type="button" data-payment-status="paid" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobNormPayStatus === 'paid' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'paid')">
                            <span><span class="status-dot dot-green me-1.5"></span> Payé</span>
                            @if($mobNormPayStatus === 'paid') <i class="fas fa-check text-success small"></i> @endif
                        </button>
                    </li>
                    <li>
                        <button type="button" data-payment-status="failed" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobNormPayStatus === 'failed' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'failed')">
                            <span><span class="status-dot dot-red me-1.5"></span> Échoué</span>
                            @if($mobNormPayStatus === 'failed') <i class="fas fa-check text-danger small"></i> @endif
                        </button>
                    </li>
                    <li>
                        <button type="button" data-payment-status="refunded" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobNormPayStatus === 'refunded' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'refunded')">
                            <span><span class="status-dot dot-gray me-1.5"></span> Remboursé</span>
                            @if($mobNormPayStatus === 'refunded') <i class="fas fa-check text-secondary small"></i> @endif
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Régime Fiscal (TTC / HT) after Payment Status -->
            <div class="dropdown d-inline-block">
                <button type="button"
                        class="tax-mode-pill tax-mode-{{ $mobTaxMode }} dropdown-toggle"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="true"
                        data-bs-boundary="viewport"
                        data-bs-popper-config='{"strategy":"fixed"}'
                        aria-expanded="false"
                        id="mob-tax-pill-{{ $order->id }}"
                        title="Changer le régime TTC / HT">
                    <span id="mob-tax-label-{{ $order->id }}">{{ $order->tax_mode_label }}</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5 status-dropdown-menu tax-dropdown-menu text-start" aria-labelledby="mob-tax-pill-{{ $order->id }}">
                    <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Régime fiscal</li>
                    <li>
                        <button type="button" data-tax-mode="ttc" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobTaxMode === 'ttc' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'tax_mode', 'ttc')">
                            <span><span class="status-dot tax-dot-ttc me-1.5"></span> TTC</span>
                            @if($mobTaxMode === 'ttc') <i class="fas fa-check text-primary small"></i> @endif
                        </button>
                    </li>
                    <li>
                        <button type="button" data-tax-mode="ht" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobTaxMode === 'ht' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'tax_mode', 'ht')">
                            <span><span class="status-dot tax-dot-ht me-1.5"></span> HT</span>
                            @if($mobTaxMode === 'ht') <i class="fas fa-check text-warning small"></i> @endif
                        </button>
                    </li>
                </ul>
            </div>

                @if($order->needs_invoice)
                    @php
                        $mobInvReqStatus = $order->invoice_request_status ?: 'en_attente';
                        $mobInvReqLabel = match ($mobInvReqStatus) {
                            'created' => 'Créée',
                            'sent' => 'Envoyée',
                            default => 'En attente',
                        };
                        $mobInvReqIcon = match ($mobInvReqStatus) {
                            'created' => 'fa-file-circle-check',
                            'sent' => 'fa-paper-plane',
                            default => 'fa-clock',
                        };
                    @endphp
                    <div class="dropdown d-inline-block">
                        <button type="button"
                                class="invreq-pill invreq-{{ $mobInvReqStatus }} dropdown-toggle"
                                data-bs-toggle="dropdown"
                                data-bs-auto-close="true"
                                data-bs-boundary="viewport"
                                data-bs-popper-config='{"strategy":"fixed"}'
                                aria-expanded="false"
                                id="mob-invreq-pill-{{ $order->id }}"
                                title="Statut de la facture{{ $order->invoice_request_type ? ' (' . ucfirst($order->invoice_request_type) . ')' : '' }}">
                            <span class="status-dot" id="mob-invreq-icon-{{ $order->id }}"></span>
                            <span id="mob-invreq-label-{{ $order->id }}">{{ $mobInvReqLabel }}</span>
                            @if($order->invoice_request_type)
                                <span class="opacity-75" style="font-size: 0.6rem;">({{ ucfirst($order->invoice_request_type) }})</span>
                            @endif
                            <i class="fas fa-chevron-down ms-0.5"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5 status-dropdown-menu text-start" aria-labelledby="mob-invreq-pill-{{ $order->id }}">
                            <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut Facture</li>
                            <li>
                                <button type="button" data-invreq-status="en_attente" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobInvReqStatus === 'en_attente' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'invoice_request_status', 'en_attente')">
                                    <span><i class="fas fa-clock text-warning me-1.5"></i> En attente</span>
                                    @if($mobInvReqStatus === 'en_attente') <i class="fas fa-check text-warning small"></i> @endif
                                </button>
                            </li>
                            <li>
                                <button type="button" data-invreq-status="created" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobInvReqStatus === 'created' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'invoice_request_status', 'created')">
                                    <span><i class="fas fa-file-circle-check text-primary me-1.5"></i> Créée</span>
                                    @if($mobInvReqStatus === 'created') <i class="fas fa-check text-primary small"></i> @endif
                                </button>
                            </li>
                            <li>
                                <button type="button" data-invreq-status="sent" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobInvReqStatus === 'sent' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'invoice_request_status', 'sent')">
                                    <span><i class="fas fa-paper-plane text-success me-1.5"></i> Envoyée</span>
                                    @if($mobInvReqStatus === 'sent') <i class="fas fa-check text-success small"></i> @endif
                                </button>
                            </li>
                        </ul>
                    </div>
                @endif
        </div>

        {{-- Row 4: Remaining Amount under Payment Status --}}
        <div class="d-flex align-items-center w-100 {{ (float) ($order->remaining_amount ?? 0) > 0 ? '' : 'd-none' }}" id="mob-order-remaining-wrap-{{ $order->id }}">
            <span class="order-remaining-pill" id="mob-order-remaining-{{ $order->id }}">
                Reste : {{ currency($order->remaining_amount ?? 0) }}
            </span>
        </div>
    </div>

    <!-- Customer Info Row -->
    @php
        $mobCleanPhone = '';
        if ($order->customer_phone) {
            $mobCleanPhone = preg_replace('/[^0-9]/', '', (string) $order->customer_phone);
            if (str_starts_with($mobCleanPhone, '0')) {
                $mobCleanPhone = '212' . substr($mobCleanPhone, 1);
            }
        }
    @endphp
    <div class="mobile-order-customer">
        <div class="mobile-order-cust-avatar" style="{{ $order->is_blacklisted ? 'background: #fee2e2; color: #dc2626; border-color: #fca5a5;' : '' }}">
            @if($order->is_blacklisted)
                <i class="fas fa-ban"></i>
            @else
                {{ strtoupper(substr($order->customer_name ?: 'C', 0, 1)) }}
            @endif
        </div>
        <div class="min-w-0 flex-grow-1">
            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                <span class="mobile-order-cust-name text-truncate {{ $order->is_blacklisted ? 'text-danger' : '' }}" style="{{ $order->is_blacklisted ? 'color: #dc2626 !important;' : '' }}">
                    {{ $order->customer_name ?: 'Client invité' }}
                </span>
                @php $mobPriorCount = (int) ($priorOrderCount ?? 0); @endphp
                @if($mobPriorCount === 1)
                    <span class="order-repeat-badge is-returning" title="Ce client a 1 commande livrée">
                        <i class="fas fa-user-check"></i>
                        <span>Déjà client</span>
                    </span>
                @elseif($mobPriorCount > 1)
                    <span class="order-repeat-badge is-vip" title="Ce client a {{ $mobPriorCount }} commandes livrées">
                        <i class="fas fa-crown"></i>
                        <span>Fidèle · {{ $mobPriorCount }} cmds</span>
                    </span>
                @endif
                @php $mobCancelledCount = (int) ($cancelledOrderCount ?? 0); @endphp
                @if($mobCancelledCount > 0)
                    <span class="order-repeat-badge is-cancelled-history" title="Ce client a déjà annulé {{ $mobCancelledCount }} commande(s)">
                        <i class="fas fa-ban"></i>
                        <span>Annulé · {{ $mobCancelledCount }} cmd{{ $mobCancelledCount > 1 ? 's' : '' }}</span>
                    </span>
                @endif
                @if($order->is_blacklisted)
                    <span class="badge bg-danger text-white fw-bold py-0.5 px-1.5 d-none" style="font-size: 0.65rem;" title="Client sur liste noire : {{ $order->blacklist_reason ?: 'Sans motif' }}">
                        <i class="fas fa-ban me-0.5"></i>Liste Noire
                    </span>
                @endif
                @php $tier = $order->customer_tier; @endphp
                <span class="badge {{ $tier['badge_class'] }} py-0.5 px-1.5 d-none" style="font-size: 0.65rem;" title="{{ $tier['description'] }}">
                    <i class="fas {{ $tier['icon'] }} me-0.5"></i>{{ $tier['short'] }}
                </span>
            </div>
            <div class="mobile-order-cust-sub d-flex align-items-center flex-wrap gap-2 mt-1">
                @if($order->customer_phone)
                    <span class="fw-semibold text-dark">
                        <i class="fas fa-phone-alt text-primary me-1"></i>{{ $order->customer_phone }}
                    </span>
                @endif
                @if($order->shipping_city)
                    <span class="text-secondary">
                        <i class="fas fa-map-marker-alt text-danger me-1"></i>{{ $order->shipping_city }}
                    </span>
                @endif
                @if($order->customer_email)
                    <span class="text-truncate" style="max-width: 190px;">
                        <i class="far fa-envelope me-1 opacity-75"></i>{{ $order->customer_email }}
                    </span>
                @elseif(!$order->customer_phone && !$order->shipping_city)
                    <span class="fst-italic">Aucun contact</span>
                @endif
            </div>
        </div>
        @if($order->customer_phone || $order->customer_record)
            <div class="d-flex align-items-center gap-1.5 flex-shrink-0 ms-1">
                @if($order->customer_phone)
                    <a href="tel:{{ $order->customer_phone }}" class="mobile-order-quick-btn is-call" title="Appeler {{ $order->customer_name ?: 'le client' }}">
                        <i class="fas fa-phone-alt"></i>
                    </a>
                @endif
                @if($mobCleanPhone)
                    <a href="https://wa.me/{{ $mobCleanPhone }}" target="_blank" rel="noopener" class="mobile-order-quick-btn is-whatsapp" title="WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                @endif
                @if($order->customer_record && !$order->customer_phone)
                    <a href="{{ route('customers.show', $order->customer_record) }}" class="mobile-order-quick-btn is-call" title="Voir fiche client">
                        <i class="fas fa-user"></i>
                    </a>
                @endif
            </div>
        @endif
    </div>

    <!-- Zone 3: Order Items Preview Snippet + Depot -->
    @php
        $undeliveredItems = $normalizedStatus === 'livraison_incomplete'
            ? $order->items->filter(fn($it) => (int) ($it->delivered_quantity ?? 0) < (int) $it->quantity)
            : collect();
        $previewItems = $undeliveredItems->isNotEmpty() ? $undeliveredItems : $order->items;
        $firstItem = $previewItems->first();
        $firstItemDisplayQty = $firstItem
            ? ($undeliveredItems->isNotEmpty()
                ? max(1, (int) $firstItem->quantity - (int) ($firstItem->delivered_quantity ?? 0))
                : (int) $firstItem->quantity)
            : 0;
        $previewOtherCount = max(0, $previewItems->count() - 1);
        $totalItemsCount = $order->items->count();
        $totalQtyCount = (int) $order->items->sum('quantity');
        $mobStores = $previewItems->pluck('store')->filter()->unique('id');
        $mobUnassigned = $previewItems->whereNull('store_id')->isNotEmpty();
    @endphp
    @if($firstItem)
        <div class="mobile-order-item-snippet">
            <div style="width: 48px; height: 48px; border-radius: 10px; overflow: hidden; background: #ffffff; border: 1px solid #e2e8f0; flex-shrink: 0; padding: 3px; display: flex; align-items: center; justify-content: center;">
                <img src="{{ $firstItem->product_image }}" 
                     alt="{{ $firstItem->clean_product_name }}" 
                     style="width: 100%; height: 100%; object-fit: contain;"
                     onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"
                     loading="lazy">
            </div>
            <div class="min-w-0 flex-grow-1">
                <div class="mobile-order-item-name-clamp">
                    {{ $firstItem->clean_product_name }}
                    @if($firstItem->variant_name)
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-normal ms-1" style="font-size: 0.65rem;">{{ $firstItem->variant_name }}</span>
                    @endif
                </div>
                <div class="mobile-order-item-meta">
                    <span class="badge bg-light text-dark border px-1.5 py-0.5">x{{ $firstItemDisplayQty }}</span>
                    <span class="text-muted">{{ currency($firstItem->price) }}</span>
                    @if($previewOtherCount > 0)
                        <span class="badge bg-light text-secondary border px-1.5 py-0.5 ms-auto">
                            +{{ $previewOtherCount }} autre{{ $previewOtherCount > 1 ? 's' : '' }}
                        </span>
                    @endif
                </div>
                @if($firstItem->product?->tags && $firstItem->product->tags->isNotEmpty())
                    <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                        @foreach($firstItem->product->tags as $pTag)
                            <span class="product-card-tag-badge" style="{{ $pTag->inline_style }} font-size: 0.56rem !important; padding: 1px 5px !important;">
                                @if(!empty($pTag->icon))
                                    <i class="{{ $pTag->icon }}"></i>
                                @endif
                                <span>{{ $pTag->name }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif
                @if($mobStores->isNotEmpty() || $mobUnassigned)
                    <div class="mobile-order-item-depot">
                        @foreach($mobStores as $mst)
                            <span class="badge store-badge-themed px-2 py-0.5" style="font-size: 0.66rem; {{ $mst->badge_style }}">
                                <i class="fas fa-warehouse me-1"></i>{{ $mst->name }}
                            </span>
                        @endforeach
                        @if($mobUnassigned)
                            <a href="{{ route('orders.show', $order) }}" class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5 text-decoration-none" style="font-size: 0.66rem;">
                                <i class="fas fa-store-slash me-1"></i>Dépôt à affecter
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Zone 4: Interactive Controls Row (Status, Delivery Type, Payment Method) -->
    <div class="mobile-order-controls-row">
        <!-- Delivery Status Pill (Interactive Quick Switcher) -->
        <div class="dropdown d-inline-block">
            <button type="button" 
                    class="mobile-order-badge {{ $normalizedStatus === 'en_traitement' ? 'status-pill-en_traitement' : '' }} dropdown-toggle border-0" 
                    data-bs-toggle="dropdown" 
                    data-bs-auto-close="true"
                    data-bs-boundary="viewport"
                    data-bs-popper-config='{"strategy":"fixed"}'
                    data-current-status="{{ $normalizedStatus }}"
                    data-en-traitement-reason="{{ $order->en_traitement_reason ?? '' }}"
                    data-cancellation-reason="{{ $order->cancellation_reason ?? '' }}"
                    data-retour-reason="{{ $order->retour_reason ?? '' }}"
                    data-items='{{ json_encode($order->items->map(fn($it) => ["id" => $it->id, "name" => $it->clean_product_name, "variant" => $it->variant_name, "image" => $it->product_image, "quantity" => (int) $it->quantity, "delivered_quantity" => (int) ($it->delivered_quantity ?? 0)])->values(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}'
                    aria-expanded="false"
                    id="mob-status-pill-{{ $order->id }}"
                    style="background: {{ $statusStyle['bg'] }}; color: {{ $statusStyle['color'] }}; border: 1px solid #000000 !important; cursor: pointer;"
                    title="Changer le statut de livraison">
                <span class="status-dot {{ $statusStyle['dot'] }}" id="mob-status-dot-{{ $order->id }}"></span>
                <span id="mob-status-label-{{ $order->id }}">{{ $statusStyle['text'] }}</span>
                <i class="fas fa-chevron-down ms-0.5" style="font-size: 0.55rem;"></i>
            </button>
            <ul class="dropdown-menu shadow-lg border rounded-3 p-1.5 status-dropdown-menu" aria-labelledby="mob-status-pill-{{ $order->id }}">
                <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut de livraison</li>
                <li>
                    <button type="button" data-status="pending" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'pending' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'pending')">
                        <span><span class="status-dot dot-amber me-1.5"></span> En attente</span>
                        @if($normalizedStatus === 'pending') <i class="fas fa-check text-amber small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="en_traitement" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'en_traitement' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'en_traitement')">
                        <span><span class="status-dot dot-gold me-1.5"></span> En Traitement</span>
                        @if($normalizedStatus === 'en_traitement') <i class="fas fa-check text-gold small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="en_demande" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'en_demande' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'en_demande')">
                        <span><span class="status-dot dot-indigo me-1.5"></span> Sur Commande</span>
                        @if($normalizedStatus === 'en_demande') <i class="fas fa-check text-indigo small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="reserved" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'reserved' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'reserved')">
                        <span><span class="status-dot dot-purple me-1.5"></span> Réservé</span>
                        @if($normalizedStatus === 'reserved') <i class="fas fa-check text-purple small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="processing" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'processing' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'processing')">
                        <span><span class="status-dot dot-blue me-1.5"></span> En cours</span>
                        @if($normalizedStatus === 'processing') <i class="fas fa-check text-primary small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="ready" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'ready' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'ready')">
                        <span><span class="status-dot dot-lime me-1.5"></span> Prête</span>
                        @if($normalizedStatus === 'ready') <i class="fas fa-check text-lime small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="shipped" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'shipped' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'shipped')">
                        <span><span class="status-dot dot-teal me-1.5"></span> Expédiée</span>
                        @if($normalizedStatus === 'shipped') <i class="fas fa-check text-teal small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="livraison_incomplete" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'livraison_incomplete' ? 'active' : '' }}" style="color: #047857;" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'livraison_incomplete')">
                        <span><span class="status-dot dot-livraison-incomplete me-1.5"></span> Livraison incomplète</span>
                        @if($normalizedStatus === 'livraison_incomplete') <i class="fas fa-check small" style="color: #059669;"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="delivered" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'delivered' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'delivered')">
                        <span><span class="status-dot dot-green me-1.5"></span> Livrée</span>
                        @if($normalizedStatus === 'delivered') <i class="fas fa-check text-delivered small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="retour" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'retour' ? 'active' : '' }}" style="color: #c2410c;" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'retour')">
                        <span><span class="status-dot dot-retour me-1.5"></span> Retour</span>
                        @if($normalizedStatus === 'retour') <i class="fas fa-check small" style="color: #ea580c;"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-status="cancelled" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between text-danger {{ $normalizedStatus === 'cancelled' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'cancelled')">
                        <span><span class="status-dot dot-red me-1.5"></span> Annulée</span>
                        @if($normalizedStatus === 'cancelled') <i class="fas fa-check text-danger small"></i> @endif
                    </button>
                </li>
            </ul>
        </div>

        @php
            $mobDeliveryType = $order->effective_delivery_type;
            $mobDeliveryIcon = match ($mobDeliveryType) {
                'our_team' => 'fa-people-carry-box',
                'ozon' => 'fa-box-open',
                'autre' => 'fa-truck-arrow-right',
                default => 'fa-store',
            };
        @endphp
        <div class="dropdown d-inline-block">
            <button type="button"
                    class="delivery-type-pill delivery-type-{{ $mobDeliveryType }} dropdown-toggle"
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="true"
                    data-bs-boundary="viewport"
                    data-bs-popper-config='{"strategy":"fixed"}'
                    data-shipping-cost="{{ round((float) ($order->shipping_cost ?? 0), 2) }}"
                    data-suggested-shipping="{{ \App\Services\DeliveryService::getDeliveryCost($order->shipping_city, 40.0) }}"
                    data-shipping-city="{{ $order->shipping_city ?? '' }}"
                    aria-expanded="false"
                    id="mob-delivery-pill-{{ $order->id }}"
                    title="Changer le type de livraison">
                <i class="fas {{ $mobDeliveryIcon }}" id="mob-delivery-icon-{{ $order->id }}"></i>
                <span id="mob-delivery-label-{{ $order->id }}">{{ $order->effective_delivery_type_label }}</span>
                <i class="fas fa-chevron-down"></i>
            </button>
            <ul class="dropdown-menu shadow-lg border rounded-3 p-1.5 status-dropdown-menu text-start" aria-labelledby="mob-delivery-pill-{{ $order->id }}">
                <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Type de livraison</li>
                <li>
                    <button type="button" data-delivery-type="store" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobDeliveryType === 'store' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'delivery_type', 'store')">
                        <span><span class="status-dot delivery-dot-store me-1.5"></span> Store</span>
                        @if($mobDeliveryType === 'store') <i class="fas fa-check text-danger small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-delivery-type="our_team" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobDeliveryType === 'our_team' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'delivery_type', 'our_team')">
                        <span><span class="status-dot delivery-dot-our_team me-1.5"></span> Livreur</span>
                        @if($mobDeliveryType === 'our_team') <i class="fas fa-check text-primary small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-delivery-type="ozon" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobDeliveryType === 'ozon' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'delivery_type', 'ozon')">
                        <span><span class="status-dot delivery-dot-ozon me-1.5"></span> Ozon</span>
                        @if($mobDeliveryType === 'ozon') <i class="fas fa-check text-warning small"></i> @endif
                    </button>
                </li>
                <li>
                    <button type="button" data-delivery-type="autre" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $mobDeliveryType === 'autre' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'delivery_type', 'autre')">
                        <span><span class="status-dot delivery-dot-autre me-1.5"></span> Autre</span>
                        @if($mobDeliveryType === 'autre') <i class="fas fa-check text-purple small"></i> @endif
                    </button>
                </li>
            </ul>
        </div>

        @php
            $canEditMobOrder = auth()->user()?->can('manage_orders') || auth()->user()?->can('edit_orders');
        @endphp
        @if($order->ozon_tracking_number)
            <span class="badge text-white fw-semibold px-2 py-1 d-inline-flex align-items-center gap-1"
                  style="font-size: 0.66rem; background: {{ $order->ozon_status_color ?: '#17171F' }}; border-radius: 9999px;"
                  title="Tracking OzonExpress : {{ $order->ozon_tracking_number }}">
                <i class="fas fa-box-open"></i>
                <span>{{ $order->ozon_status_label ?: $order->ozon_tracking_number }}</span>
            </span>
            @if($canEditMobOrder)
                <button type="button"
                        class="btn btn-sm btn-light border rounded-pill px-2 py-0.5"
                        style="font-size: 0.66rem;"
                        onclick="syncListOrderOzon({{ $order->id }}, this)"
                        title="Actualiser statut OzonExpress">
                    <i class="fas fa-rotate"></i>
                </button>
            @endif
        @elseif($mobDeliveryType === 'ozon' && $canEditMobOrder && strtolower((string) $order->status) !== 'cancelled')
            <a href="{{ route('orders.show', $order) }}?ozon=create"
               class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle text-decoration-none px-2 py-1"
               style="font-size: 0.66rem; border-radius: 9999px;">
                <i class="fas fa-box-open me-1"></i>Créer colis Ozon
            </a>
        @endif

        @if($order->payment_method)
            @php
                $mobPayMethodLabel = match(strtolower((string) $order->payment_method)) {
                    'cod', 'cash_on_delivery' => 'COD',
                    'cash' => 'Espèces',
                    'card' => 'Carte',
                    'virement', 'bank_transfer' => 'Virement',
                    'cheque', 'chèque' => 'Chèque',
                    'credit' => 'Crédit',
                    'other' => 'Autre',
                    default => ucfirst(str_replace('_', ' ', (string) $order->payment_method)),
                };
            @endphp
            <span class="mobile-order-badge mobile-order-payment-pill ms-auto" style="background: rgba(255, 255, 255, 0.88); color: #475569; border: 1px solid #cbd5e1;">
                <i class="fas fa-wallet text-muted"></i><span>{{ $mobPayMethodLabel }}</span>
            </span>
        @endif
    </div>

    <div class="mt-1.5 px-2.5 py-1.5 rounded-3 bg-warning-subtle text-dark border border-warning {{ ($normalizedStatus === 'en_traitement' && $order->en_traitement_reason) ? '' : 'd-none' }}"
         id="mob-en-traitement-reason-wrap-{{ $order->id }}"
         style="font-size: 0.72rem; line-height: 1.3;">
        <i class="fas fa-comment-dots text-warning-emphasis me-1"></i><strong>En traitement :</strong>
        <span id="mob-en-traitement-reason-text-{{ $order->id }}">{{ $order->en_traitement_reason }}</span>
    </div>

    <div class="mt-1.5 px-2.5 py-1.5 rounded-3 bg-danger-subtle text-danger border border-danger-subtle {{ ($normalizedStatus === 'cancelled' && $order->cancellation_reason) ? '' : 'd-none' }}"
         id="mob-cancel-reason-wrap-{{ $order->id }}"
         style="font-size: 0.72rem; line-height: 1.3;">
        <i class="fas fa-comment-slash me-1"></i><strong>Raison d'annulation :</strong>
        <span id="mob-cancel-reason-text-{{ $order->id }}">{{ $order->cancellation_reason }}</span>
    </div>

    <div class="mt-1.5 px-2.5 py-1.5 rounded-3 {{ ($normalizedStatus === 'retour' && $order->retour_reason) ? '' : 'd-none' }}"
         id="mob-retour-reason-wrap-{{ $order->id }}"
         style="font-size: 0.72rem; line-height: 1.3; background: #fff7ed; color: #9a3412; border: 1px solid #fdba74;">
        <i class="fas fa-rotate-left me-1" style="color: #ea580c;"></i><strong>Raison du retour :</strong>
        <span id="mob-retour-reason-text-{{ $order->id }}">{{ $order->retour_reason }}</span>
    </div>

    @php
        $mobRemItems = $order->items->filter(fn($it) => (int) ($it->delivered_quantity ?? 0) < (int) $it->quantity)
            ->map(fn($it) => $it->clean_product_name . ' (' . ((int) $it->quantity - (int) ($it->delivered_quantity ?? 0)) . ')')
            ->implode(', ');
    @endphp
    <div class="mt-1.5 px-2.5 py-1.5 rounded-3 {{ $normalizedStatus === 'livraison_incomplete' ? '' : 'd-none' }}"
         id="mob-partial-delivery-wrap-{{ $order->id }}"
         onclick="quickUpdateOrder({{ $order->id }}, 'status', 'livraison_incomplete')"
         style="font-size: 0.72rem; line-height: 1.3; background: #ecfdf5; color: #065f46; border: 1px solid #6ee7b7; cursor: pointer;">
        <i class="fas fa-boxes-packing me-1" style="color: #059669;"></i>
        <span id="mob-partial-delivery-text-{{ $order->id }}">
            Reste à livrer : <strong>{{ $mobRemItems ?: 'Aucun' }}</strong>
        </span>
    </div>

    <!-- Zone 5a: Staff Attribution (Creator / First Confirmer) -->
    @if($order->createdByUser || !$order->isPosOrder() || ($order->confirmedByUser && (int) $order->confirmed_by !== (int) $order->created_by))
        <div class="mobile-order-staff-row {{ (!$order->createdByUser && !$order->confirmedByUser) ? 'd-none' : '' }}" id="mob-staff-row-{{ $order->id }}">
            @if($order->createdByUser)
                <span class="order-staff-chip is-creator" title="Créée par {{ $order->createdByUser->name }}">
                    <i class="fas fa-user-tie"></i>
                    <span>Créée : {{ $order->createdByUser->name }}</span>
                </span>
            @endif
            @if(!$order->isPosOrder() || ($order->confirmedByUser && (int) $order->confirmed_by !== (int) $order->created_by))
                <span class="order-staff-chip is-confirmed {{ $order->confirmedByUser ? '' : 'd-none' }}"
                      id="mob-confirmed-by-{{ $order->id }}"
                      title="{{ $order->confirmedByUser ? 'Confirmée par ' . $order->confirmedByUser->name : '' }}">
                    <i class="fas fa-user-check"></i>
                    <span id="mob-confirmed-name-{{ $order->id }}">{{ $order->confirmedByUser ? 'Confirmée : ' . $order->confirmedByUser->name : '' }}</span>
                </span>
            @endif
        </div>
    @endif

    <!-- Zone 5b: Bottom Actions Toolbar -->
    <div class="mobile-order-toolbar flex-wrap">
        <div class="d-flex align-items-center gap-1.5 flex-wrap">
            <span class="mobile-order-items-pill{{ $totalQtyCount > 1 ? ' is-multi-items' : '' }}">
                <i class="fas fa-box me-1"></i>{{ $totalQtyCount }} article{{ $totalQtyCount > 1 ? 's' : '' }}
            </span>
            @if($order->invoice)
                <a href="{{ route('invoices.show', $order->invoice) }}" class="mobile-order-doc-btn">
                    <i class="fas fa-file-invoice text-success"></i>
                    <span>Facture</span>
                </a>
            @elseif($order->quote)
                <a href="{{ route('invoices.show', $order->quote) }}" class="mobile-order-doc-btn">
                    <i class="fas fa-file-alt text-warning"></i>
                    <span>Devis</span>
                </a>
            @endif
        </div>

        <div class="mobile-action-btns">
            <!-- Voir -->
            <a href="{{ route('orders.show', $order) }}" class="mobile-act-btn mobile-act-view" title="Consulter la commande">
                <i class="fas fa-eye"></i>
                <span>Détails</span>
            </a>

            <!-- Modifier -->
            <a href="{{ route('orders.edit', $order) }}" class="mobile-act-btn mobile-act-edit" title="Modifier la commande">
                <i class="fas fa-pencil-alt"></i>
                <span>Modifier</span>
            </a>

            <!-- Supprimer (if pending or cancelled) -->
            @if(in_array($order->status, ['pending', 'cancelled']))
                <form method="POST" 
                      action="{{ route('orders.destroy', $order->id) }}" 
                      class="m-0 p-0 d-inline"
                      data-confirm-delete="true"
                      data-item-type="order"
                      data-item-name="Commande #{{ $order->order_number }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="mobile-act-btn mobile-act-delete" title="Supprimer la commande">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
