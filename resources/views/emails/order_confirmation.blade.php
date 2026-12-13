<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ($order->isDevisRequest() && !$order->isDevisFacture()) ? 'Demande de Devis' : 'Confirmation de commande' }} #{{ $order->order_number }}</title>
</head>
@php
    $appName = setting('app_name', 'WINA SHOP');
    $isDevis = $order->isDevisRequest() && !$order->isDevisFacture();
    $isUpdatedOrder = !empty($isUpdated);
    $orderUrl = route('checkout.success', ['order' => $order->order_number]);
    $homeUrl = url('/');
    $waRaw = setting('social_whatsapp', setting('contact_phone', '0629035777'));
    $waClean = preg_replace('/[^0-9]/', '', (string) $waRaw);
    if ($waClean !== '' && !str_starts_with($waClean, '212')) {
        $waClean = '212' . ltrim($waClean, '0');
    }
    $waText = $isDevis
        ? "Bonjour {$appName}, je vous contacte concernant ma demande de Devis #{$order->order_number}"
        : "Bonjour {$appName}, je vous contacte concernant ma commande #{$order->order_number}";
    $waLink = "https://wa.me/{$waClean}?text=" . urlencode($waText);

    $itemsTotal = $order->items && $order->items->count() > 0
        ? $order->items->sum(fn ($i) => (float) ($i->subtotal ?? ($i->price * $i->quantity)))
        : max(0, (float) $order->total - (float) $order->shipping_cost + (float) $order->discount);

    $statusLabel = match (strtolower((string) ($order->status ?? 'pending'))) {
        'pending' => $isDevis ? 'En attente de traitement' : 'Validée — En attente',
        'en_traitement' => 'En traitement',
        'reserved' => 'Réservée',
        'processing' => 'En préparation',
        'ready' => 'Prête',
        'shipped' => 'Expédiée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
        default => ucfirst((string) $order->status),
    };
@endphp
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #0f172a; -webkit-font-smoothing: antialiased;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f1f5f9; padding: 28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);">
                    {{-- Top Brand Accent --}}
                    <tr>
                        <td style="height: 4px; background: linear-gradient(90deg, #0f172a 0%, #dc2626 100%); font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>

                    {{-- Header --}}
                    <tr>
                        <td style="padding: 24px 28px 18px; text-align: center; border-bottom: 1px solid #f1f5f9;">
                            <a href="{{ $homeUrl }}" style="text-decoration: none; font-size: 22px; font-weight: 800; letter-spacing: 0.5px; color: #0f172a;">
                                {{ $appName }}
                            </a>
                            <div style="margin-top: 12px;">
                                <span style="display: inline-block; padding: 5px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; background-color: {{ $isDevis ? '#f1f5f9' : '#ecfdf5' }}; color: {{ $isDevis ? '#0f172a' : '#047857' }}; border: 1px solid {{ $isDevis ? '#cbd5e1' : '#a7f3d0' }};">
                                    {{ $isUpdatedOrder ? 'Commande mise à jour avec succès' : ($isDevis ? 'Demande de Devis enregistrée' : 'Commande confirmée avec succès') }}
                                </span>
                            </div>
                        </td>
                    </tr>

                    {{-- Hero Greeting & Primary CTA --}}
                    <tr>
                        <td style="padding: 26px 28px 18px;">
                            <h1 style="margin: 0 0 10px; font-size: 21px; font-weight: 800; color: #0f172a; line-height: 1.3;">
                                {{ $isUpdatedOrder ? 'Votre commande a été mise à jour !' : ($isDevis ? 'Merci pour votre demande de Devis !' : 'Merci pour votre commande !') }}
                            </h1>
                            <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #475569;">
                                Bonjour <strong style="color: #0f172a;">{{ $order->customer_name }}</strong>,<br>
                                @if($isUpdatedOrder)
                                    Votre commande <strong>#{{ $order->order_number }}</strong> a été mise à jour avec vos articles ajoutés. Voici votre récapitulatif complet à jour.
                                @elseif($isDevis)
                                    Nous avons bien reçu votre demande de Devis <strong>#{{ $order->order_number }}</strong>. Notre équipe commerciale vous contactera très rapidement.
                                @else
                                    Nous avons bien reçu votre commande <strong>#{{ $order->order_number }}</strong>. Vous pouvez suivre son avancement et consulter vos articles à jour à tout moment.
                                @endif
                            </p>

                            {{-- Primary CTA Button --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 20px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $orderUrl }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           style="display: inline-block; background-color: #0f172a; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 13px 28px; border-radius: 999px;">
                                            {{ $isDevis ? 'Consulter ma demande de Devis →' : 'Suivre ma commande en direct →' }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            {{-- Meta Strip --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                                <tr>
                                    <td style="padding: 12px 16px; font-size: 13px; color: #475569;">
                                        <strong style="color: #0f172a;">Référence :</strong>
                                        <span style="font-family: monospace; color: #0f172a;">#{{ $order->order_number }}</span>
                                    </td>
                                    <td align="right" style="padding: 12px 16px; font-size: 13px; color: #475569;">
                                        <strong style="color: #0f172a;">Date :</strong> {{ $order->created_at?->format('d/m/Y à H:i') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2" style="padding: 0 16px 12px; font-size: 13px; color: #475569;">
                                        <strong style="color: #0f172a;">Statut :</strong> {{ $statusLabel }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Items Table --}}
                    <tr>
                        <td style="padding: 6px 28px 20px;">
                            <div style="font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-bottom: 10px;">
                                Récapitulatif des articles
                            </div>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse: collapse;">
                                <thead>
                                    <tr>
                                        <th align="left" style="padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b; font-weight: 600;">Produit</th>
                                        <th align="center" style="padding: 8px 8px; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b; font-weight: 600;">Qté</th>
                                        <th align="right" style="padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b; font-weight: 600;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($order->items as $item)
                                        @php
                                            $cleanName = html_entity_decode((string) $item->product_name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                            $cleanVariant = !empty($item->variant_name)
                                                ? html_entity_decode((string) $item->variant_name, ENT_QUOTES | ENT_HTML5, 'UTF-8')
                                                : null;
                                        @endphp
                                        <tr>
                                            <td style="padding: 11px 0; border-bottom: 1px solid #f1f5f9;">
                                                <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                                    <tr>
                                                        <td style="width: 46px; padding-right: 10px; vertical-align: middle;">
                                                            <img src="{{ $item->email_product_image }}"
                                                                 alt="{{ $cleanName }}"
                                                                 width="42" height="42"
                                                                 style="width: 42px; height: 42px; object-fit: contain; border-radius: 8px; border: 1px solid #e2e8f0; background: #ffffff; display: block; padding: 2px;">
                                                        </td>
                                                        <td style="vertical-align: middle;">
                                                            <div style="font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.35;">{{ $cleanName }}</div>
                                                            @if($cleanVariant)
                                                                <div style="font-size: 11px; color: #64748b; margin-top: 2px;">{{ $cleanVariant }}</div>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                </table>
                                            </td>
                                            <td align="center" style="padding: 11px 8px; border-bottom: 1px solid #f1f5f9; font-size: 13px; font-weight: 600; color: #334155;">
                                                ×{{ $item->quantity }}
                                            </td>
                                            <td align="right" style="padding: 11px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; font-weight: 700; color: #0f172a; white-space: nowrap;">
                                                {{ currency($item->subtotal ?: ($item->price * $item->quantity)) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            {{-- Totals --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top: 12px;">
                                <tr>
                                    <td style="padding: 4px 0; font-size: 13px; color: #64748b;">Articles</td>
                                    <td align="right" style="padding: 4px 0; font-size: 13px; font-weight: 600; color: #0f172a;">{{ currency($itemsTotal) }}</td>
                                </tr>
                                @if(!$isDevis)
                                    <tr>
                                        <td style="padding: 4px 0; font-size: 13px; color: #64748b;">Livraison</td>
                                        <td align="right" style="padding: 4px 0; font-size: 13px; font-weight: 600; color: {{ (float) $order->shipping_cost > 0 ? '#0f172a' : '#059669' }};">
                                            {{ (float) $order->shipping_cost > 0 ? currency($order->shipping_cost) : 'Gratuite' }}
                                        </td>
                                    </tr>
                                @endif
                                @if((float) $order->discount > 0)
                                    <tr>
                                        <td style="padding: 4px 0; font-size: 13px; color: #059669;">Remise</td>
                                        <td align="right" style="padding: 4px 0; font-size: 13px; font-weight: 600; color: #059669;">-{{ currency($order->discount) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding: 10px 0 0; border-top: 1px solid #e2e8f0; font-size: 16px; font-weight: 800; color: #0f172a;">Total</td>
                                    <td align="right" style="padding: 10px 0 0; border-top: 1px solid #e2e8f0; font-size: 18px; font-weight: 800; color: #dc2626;">{{ $order->formatted_total }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Customer & Shipping Box --}}
                    <tr>
                        <td style="padding: 0 28px 24px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                                <tr>
                                    <td style="padding: 14px 16px; font-size: 13px; color: #475569; line-height: 1.55;">
                                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-bottom: 6px;">
                                            {{ $isDevis ? 'Coordonnées client' : 'Informations de livraison' }}
                                        </div>
                                        <strong style="color: #0f172a;">{{ $order->customer_name }}</strong><br>
                                        Tél : {{ $order->customer_phone }}<br>
                                        @if(!$isDevis)
                                            {{ $order->shipping_address }}<br>
                                            {{ $order->shipping_city }}{{ $order->shipping_state ? ', ' . $order->shipping_state : '' }} — {{ $order->shipping_country }}
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Secondary CTA + WhatsApp --}}
                    <tr>
                        <td style="padding: 0 28px 26px; text-align: center;">
                            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer"
                               style="display: inline-block; padding: 10px 20px; border-radius: 999px; border: 1px solid #bbf7d0; background-color: #f0fdf4; color: #15803d; text-decoration: none; font-size: 13px; font-weight: 700;">
                                Besoin d'aide ? Contacter sur WhatsApp
                            </a>
                            <p style="margin: 14px 0 0; font-size: 11px; color: #94a3b8; word-break: break-all;">
                                Si le bouton ne fonctionne pas, copiez ce lien :<br>
                                <a href="{{ $orderUrl }}" style="color: #475569;">{{ $orderUrl }}</a>
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding: 16px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; text-align: center; font-size: 12px; color: #94a3b8;">
                            &copy; {{ date('Y') }} {{ $appName }}. Tous droits réservés.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
