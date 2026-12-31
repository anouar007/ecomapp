<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OzonExpressService
{
    public const BASE_URL = 'https://api.ozonexpress.ma';

    /**
     * Status catalog metadata (label & badge color) matching OzonExpress API statuses.
     */
    public const STATUS_CATALOG = [
        'NEW_PARCEL' => ['name' => 'Nouveau Colis', 'color' => '#17171F'],
        'WAITING_PICKUP' => ['name' => 'Attente De Ramassage', 'color' => '#FFCC0F'],
        'PRE_PICKED_UP' => ['name' => 'Pré ramassé', 'color' => '#17171F'],
        'PICKED_UP' => ['name' => 'Ramassé', 'color' => '#FFCC0F'],
        'SENT' => ['name' => 'Expédié', 'color' => '#17171F'],
        'RECEIVED' => ['name' => 'Reçu', 'color' => '#16A34A'],
        'DISTRIBUTION' => ['name' => 'Mise en distribution', 'color' => '#17171F'],
        'IN_PROGRESS' => ['name' => 'En cours', 'color' => '#FFCC0F'],
        'SENT_TO_AGENCY' => ['name' => "Envoyé à l'agence", 'color' => '#17171F'],
        'RECEIVED_IN_AGENCY' => ['name' => 'Reçu En Agence De Livraison', 'color' => '#17171F'],
        'DELIVERED' => ['name' => 'Livré', 'color' => '#16A34A'],
        'RETURNED' => ['name' => 'Retourné', 'color' => '#E31B29'],
        'POSTPONED' => ['name' => 'Reporté', 'color' => '#17171F'],
        'POSTPONED_TEAM' => ['name' => 'Reporté (SUIVI)', 'color' => '#17171F'],
        'RPO' => ['name' => "Reporté aujourd'hui", 'color' => '#FFCC0F'],
        'PROGRAMED' => ['name' => 'Programmé', 'color' => '#17171F'],
        'NOANSWER' => ['name' => 'Pas de réponse + SMS', 'color' => '#17171F'],
        'NOANSWER_DAY_2' => ['name' => 'Pas de réponse J+2', 'color' => '#17171F'],
        'NOANSWER_DAY_3' => ['name' => 'Pas de réponse J+3', 'color' => '#17171F'],
        'NOANSWER_TEAM' => ['name' => 'Pas de réponse (SUIVI)', 'color' => '#17171F'],
        'UNREACHABLE' => ['name' => 'Injoignable', 'color' => '#17171F'],
        'UNREACHABLE_TEAM' => ['name' => 'Injoignable (SUIVI)', 'color' => '#17171F'],
        'VOICEMAIL' => ['name' => 'Boite Vocal', 'color' => '#17171F'],
        'VOICEMAIL_TEAM' => ['name' => 'Boite Vocal (SUIVI)', 'color' => '#17171F'],
        'OUT_OF_AREA' => ['name' => 'Hors-zone', 'color' => '#17171F'],
        'CANCELED' => ['name' => 'Annulé', 'color' => '#E31B29'],
        'CANCELED_TEAM' => ['name' => 'Annulé (SUIVI)', 'color' => '#E31B29'],
        'REFUSE' => ['name' => 'Refusé', 'color' => '#E31B29'],
        'DECLINED' => ['name' => 'Refusé', 'color' => '#E31B29'],
        'SENT_BY_AMANA' => ['name' => 'Expédié par AMANA', 'color' => '#E31B29'],
        'RETURN_BY_AMANA' => ['name' => 'En retour par AMANA', 'color' => '#E31B29'],
        'BAM_SEIZED' => ['name' => 'Saisi par Barid Al-Maghrib', 'color' => '#E31B29'],
        'ONV' => ['name' => 'En Voyage', 'color' => '#17171F'],
        'EN' => ['name' => 'Erreur Numéro', 'color' => '#E31B29'],
        'INT' => ['name' => 'Client intéressé', 'color' => '#17171F'],
        'SANS_ADRE' => ['name' => 'Sans adresse', 'color' => '#E31B29'],
        'DEPLA' => ['name' => 'Pas réponse + déplacement', 'color' => '#17171F'],
        'DEPLA_DAY_2' => ['name' => 'Pas réponse + déplacement J+2', 'color' => '#FFCC0F'],
        'DEPLA_DAY_3' => ['name' => 'Pas réponse + déplacement J+3', 'color' => '#FFCC0F'],
        'REMBOURSED' => ['name' => 'Remboursé', 'color' => '#FFCC0F'],
        'DAMAGED' => ['name' => 'Endommagé', 'color' => '#E31B29'],
        'DELAYED' => ['name' => 'Retardé', 'color' => '#E31B29'],
        'VLMN' => ['name' => 'Retard Livraison 48h-72h', 'color' => '#FFCC0F'],
        'SCTR' => ['name' => 'Hors Secteur', 'color' => '#000000'],
        'NCVRT' => ['name' => 'Zone Non-couverte', 'color' => '#000000'],
    ];

    public function getCustomerId(): string
    {
        return trim((string) setting('ozonexpress_customer_id', ''));
    }

    public function getApiKey(): string
    {
        return trim((string) setting('ozonexpress_api_key', ''));
    }

    public function isConfigured(): bool
    {
        return $this->getCustomerId() !== '' && $this->getApiKey() !== '';
    }

    public function isAutoStatusUpdateEnabled(): bool
    {
        $val = setting('ozonexpress_auto_update_status', '1');
        return in_array((string) $val, ['1', 'true', 'on', 'yes'], true);
    }

    /**
     * Build merchant endpoint URL.
     */
    protected function endpoint(string $action): string
    {
        return self::BASE_URL . '/customers/' . rawurlencode($this->getCustomerId()) . '/' . rawurlencode($this->getApiKey()) . '/' . ltrim($action, '/');
    }

    /**
     * Fetch and cache OzonExpress cities from https://api.ozonexpress.ma/cities.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function getCities(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget('ozonexpress_cities_v1');
        }

        return Cache::remember('ozonexpress_cities_v1', now()->addHours(24), function () {
            try {
                $response = Http::timeout(15)->get(self::BASE_URL . '/cities');
                if (!$response->successful()) {
                    return [];
                }

                $raw = $response->json();
                $list = $raw['CITIES'] ?? $raw['cities'] ?? $raw['data'] ?? $raw;
                if (!is_array($list)) {
                    return [];
                }

                $cities = [];
                foreach ($list as $key => $item) {
                    if (is_array($item)) {
                        $id = (string) ($item['ID'] ?? $item['id'] ?? $item['CITY_ID'] ?? $item['city_id'] ?? $key);
                        $name = trim((string) ($item['NAME'] ?? $item['name'] ?? $item['CITY_NAME'] ?? $item['city_name'] ?? ''));
                        if ($id !== '' && $name !== '') {
                            $cities[] = ['id' => $id, 'name' => $name];
                        }
                    } elseif (is_string($item) && trim($item) !== '') {
                        $cities[] = ['id' => (string) $key, 'name' => trim($item)];
                    }
                }

                usort($cities, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
                return $cities;
            } catch (\Throwable $e) {
                Log::warning('OzonExpress cities fetch failed: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Match an order's shipping city name (and optional address) to an OzonExpress city entry.
     */
    public function matchCity(?string $cityName, ?string $address = null): ?array
    {
        $rawCity = trim((string) $cityName);
        if ($rawCity === '') {
            return null;
        }

        // Translate Arabic or variant city names via DeliveryService (config/delivery_cities.php)
        $knownCity = DeliveryService::findCity($rawCity);
        if ($knownCity && !empty($knownCity['name_en'])) {
            $rawCity = $knownCity['name_en'];
        }

        $norm = static fn (string $s): string => trim((string) preg_replace('/\s+/', ' ', Str::ascii(mb_strtolower($s))));
        $needle = $norm($rawCity);
        if ($needle === '') {
            return null;
        }

        $cities = $this->getCities();
        if (empty($cities)) {
            return null;
        }

        // 1. Exact match (e.g., "Agadir", "Rabat", "Fes", "Tanger", "SALE")
        foreach ($cities as $city) {
            if ($norm($city['name']) === $needle) {
                return $city;
            }
        }

        // 2. Address-aware neighborhood match for multi-zone cities (e.g., Casablanca – Maarif)
        $normAddress = $address ? $norm($address) : '';
        if ($normAddress !== '') {
            foreach ($cities as $city) {
                $cand = $norm($city['name']);
                if (str_starts_with($cand, $needle . ' ')) {
                    $sub = trim((string) preg_replace('/^' . preg_quote($needle, '/') . '[\s\-–—]+/', '', $cand));
                    if ($sub !== '' && strlen($sub) >= 3 && str_contains($normAddress, $sub)) {
                        return $city;
                    }
                }
            }
        }

        // 3. Preferred "Ville" / "Centre Ville" match (e.g., "KENITRA VILLE", "Casablanca – Centre Ville")
        foreach ($cities as $city) {
            $cand = $norm($city['name']);
            if (in_array($cand, [$needle . ' ville', $needle . ' centre', $needle . ' - centre ville', $needle . ' centre ville'], true)
                || str_contains($cand, $needle) && (str_contains($cand, 'centre ville') || $cand === $needle . ' ville')) {
                return $city;
            }
        }

        // 4. Starts with city name
        foreach ($cities as $city) {
            $cand = $norm($city['name']);
            if (str_starts_with($cand, $needle . ' ') || str_starts_with($cand, $needle . '-') || str_starts_with($cand, $needle)) {
                return $city;
            }
        }

        // 5. Fallback substring match
        foreach ($cities as $city) {
            $cand = $norm($city['name']);
            if (str_contains($cand, $needle) || str_contains($needle, $cand)) {
                return $city;
            }
        }

        return null;
    }

    /**
     * Create a parcel (colis) on OzonExpress from an Order.
     *
     * @throws \RuntimeException
     */
    public function addParcel(Order $order, array $options = []): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException("Veuillez d'abord configurer votre Customer ID et API Key OzonExpress dans les Paramètres.");
        }

        if (!empty($order->ozon_tracking_number)) {
            throw new \RuntimeException("Un colis OzonExpress ({$order->ozon_tracking_number}) est déjà créé pour cette commande.");
        }

        $order->loadMissing('items.product');

        $receiver = trim((string) ($options['receiver'] ?? $order->customer_name ?? ''));
        $phone = preg_replace('/\s+/', '', trim((string) ($options['phone'] ?? $order->customer_phone ?? '')));
        $cityId = trim((string) ($options['city_id'] ?? ''));
        $address = trim((string) ($options['address'] ?? $order->shipping_address ?? ''));

        if ($receiver === '' || $phone === '' || $cityId === '' || $address === '') {
            throw new \RuntimeException('Destinataire, téléphone, ville OzonExpress et adresse sont obligatoires.');
        }

        $defaultPrice = $this->computeDefaultCodPrice($order);
        $price = isset($options['price']) && $options['price'] !== '' ? (float) $options['price'] : $defaultPrice;
        $stockMode = (string) ($options['stock'] ?? setting('ozonexpress_default_stock', '0'));
        $openMode = (string) ($options['open'] ?? setting('ozonexpress_default_open', '1'));
        $fragile = !empty($options['fragile']) ? '1' : '0';
        $replace = !empty($options['replace']) ? '1' : '0';

        $nature = trim((string) ($options['nature'] ?? $order->items->map(fn ($it) => $it->clean_product_name . ' x' . $it->quantity)->implode(', ')));
        $note = trim((string) ($options['note'] ?? $order->notes ?? ''));

        $payload = [
            'parcel-receiver' => $receiver,
            'parcel-phone' => $phone,
            'parcel-city' => $cityId,
            'parcel-address' => $address,
            'parcel-price' => (string) round($price, 2),
            'parcel-stock' => $stockMode === '1' ? '1' : '0',
            'parcel-open' => $openMode === '2' ? '2' : '1',
            'parcel-fragile' => $fragile,
            'parcel-replace' => $replace,
        ];

        if (!empty($options['tracking_number'])) {
            $payload['tracking-number'] = trim((string) $options['tracking_number']);
        }
        if ($note !== '') {
            $payload['parcel-note'] = Str::limit($note, 250, '');
        }
        if ($nature !== '') {
            $payload['parcel-nature'] = Str::limit($nature, 250, '');
        }

        if ($payload['parcel-stock'] === '1' && $order->items->isNotEmpty()) {
            $productsJson = $order->items->map(function ($item) {
                return [
                    'ref' => $item->product_sku ?: ($item->product?->sku ?? ('ITEM-' . $item->id)),
                    'qnty' => (int) $item->quantity,
                ];
            })->values()->all();
            $payload['products'] = json_encode($productsJson);
        }

        $response = Http::asForm()->timeout(20)->post($this->endpoint('add-parcel'), $payload);
        $data = $response->json();

        if (!$response->successful() || !is_array($data)) {
            Log::error('OzonExpress add-parcel HTTP error', [
                'order_id' => $order->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException('Erreur de communication avec OzonExpress (HTTP ' . $response->status() . ').');
        }

        // OzonExpress returns error message in CHECK_API / MESSAGE / ERROR when invalid
        if (!empty($data['ERROR']) || !empty($data['error']) || (isset($data['CHECK_API']['RESULT']) && strtoupper((string) $data['CHECK_API']['RESULT']) === 'ERROR')) {
            $errMsg = $data['ERROR'] ?? $data['error'] ?? ($data['CHECK_API']['MESSAGE'] ?? 'Requête refusée par OzonExpress.');
            throw new \RuntimeException((string) $errMsg);
        }

        $parcelData = $data['ADD-PARCEL']['NEW-PARCEL'] ?? $data['NEW-PARCEL'] ?? $data;
        $trackingNumber = trim((string) ($parcelData['TRACKING-NUMBER'] ?? $parcelData['tracking_number'] ?? $data['TRACKING-NUMBER'] ?? ''));

        if ($trackingNumber === '') {
            Log::warning('OzonExpress add-parcel missing TRACKING-NUMBER', ['order_id' => $order->id, 'response' => $data]);
            $msg = $data['MESSAGE'] ?? $data['message'] ?? ($data['ADD-PARCEL']['MESSAGE'] ?? 'Réponse OzonExpress invalide : numéro de suivi manquant.');
            throw new \RuntimeException((string) $msg);
        }

        $resolvedCityName = $parcelData['CITY_NAME'] ?? $parcelData['CITY-NAME'] ?? ($options['city_name'] ?? $order->shipping_city);

        DB::transaction(function () use ($order, $trackingNumber, $parcelData, $cityId, $resolvedCityName, $data) {
            $order->delivery_type = 'ozon';
            $order->ozon_tracking_number = $trackingNumber;
            $order->ozon_city_id = (string) ($parcelData['CITY_ID'] ?? $parcelData['CITY-ID'] ?? $cityId);
            $order->ozon_city_name = $resolvedCityName;
            $order->ozon_status_code = 'NEW_PARCEL';
            $order->ozon_status_label = self::STATUS_CATALOG['NEW_PARCEL']['name'];
            $order->ozon_status_color = self::STATUS_CATALOG['NEW_PARCEL']['color'];
            $order->ozon_delivered_fee = isset($parcelData['DELIVERED-PRICE']) ? (float) $parcelData['DELIVERED-PRICE'] : null;
            $order->ozon_returned_fee = isset($parcelData['RETURNED-PRICE']) ? (float) $parcelData['RETURNED-PRICE'] : null;
            $order->ozon_refused_fee = isset($parcelData['REFUSED-PRICE']) ? (float) $parcelData['REFUSED-PRICE'] : null;
            $order->ozon_synced_at = now();
            $order->ozon_payload = $data;

            if ($this->isAutoStatusUpdateEnabled()) {
                $this->applyInternalStatusTransition($order, 'NEW_PARCEL', Auth::id());
            }

            $order->save();
        });

        return [
            'tracking_number' => $trackingNumber,
            'city_name' => $resolvedCityName,
            'response' => $data,
        ];
    }

    /**
     * Query OzonExpress tracking for an order and sync its Ozon & internal statuses.
     *
     * @throws \RuntimeException
     */
    public function syncOrderTracking(Order $order): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException("Veuillez configurer votre Customer ID et API Key OzonExpress dans les Paramètres.");
        }

        $tracking = trim((string) $order->ozon_tracking_number);
        if ($tracking === '') {
            throw new \RuntimeException("Cette commande n'a pas encore de numéro de suivi OzonExpress.");
        }

        $response = Http::asForm()->timeout(15)->post($this->endpoint('tracking'), [
            'tracking-number' => $tracking,
        ]);

        $data = $response->json();
        if (!$response->successful() || !is_array($data)) {
            throw new \RuntimeException('Erreur OzonExpress lors du suivi (HTTP ' . $response->status() . ').');
        }

        [$statusCode, $statusLabel] = $this->extractStatusFromTrackingPayload($data);

        if ($statusCode === '' && $statusLabel === '') {
            // Fallback to parcel-info endpoint if tracking returned only metadata
            $infoRes = Http::asForm()->timeout(15)->post($this->endpoint('parcel-info'), [
                'tracking-number' => $tracking,
            ]);
            if ($infoRes->successful() && is_array($infoRes->json())) {
                $infoData = $infoRes->json();
                [$statusCode, $statusLabel] = $this->extractStatusFromTrackingPayload($infoData);
                $data = array_merge($data, ['parcel_info' => $infoData]);
            }
        }

        if ($statusCode === '' && $statusLabel === '') {
            throw new \RuntimeException("Statut OzonExpress introuvable dans la réponse de suivi.");
        }

        return $this->updateOrderFromOzonStatus($order, $statusCode ?: $statusLabel, $statusLabel ?: null, $data, Auth::id());
    }

    /**
     * Ensure an OzonExpress delivery note (Bon de livraison) exists for this order's parcel
     * and return its printable PDF URLs (10x10cm label, A4 label, standard BL).
     *
     * @throws \RuntimeException
     */
    public function ensureDeliveryNoteForOrder(Order $order): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException("Veuillez configurer votre Customer ID et API Key OzonExpress dans les Paramètres.");
        }

        $tracking = trim((string) $order->ozon_tracking_number);
        if ($tracking === '') {
            throw new \RuntimeException("Veuillez d'abord créer un colis OzonExpress pour cette commande.");
        }

        $blRef = trim((string) $order->ozon_delivery_note_ref);

        if ($blRef === '') {
            // 0. Check parcel-info first in case this parcel is already attached to a BL in OzonExpress
            try {
                $infoRes = Http::asForm()->timeout(15)->post($this->endpoint('parcel-info'), [
                    'tracking-number' => $tracking,
                ]);
                if ($infoRes->successful() && is_array($infoRes->json())) {
                    $infoJson = $infoRes->json();
                    $pInfo = $infoJson['PARCEL-INFO']['INFOS'] ?? $infoJson['PARCEL-INFO'] ?? $infoJson;
                    if (is_array($pInfo)) {
                        $existingBl = trim((string) ($pInfo['DN_REF'] ?? $pInfo['BL'] ?? $pInfo['DELIVERY_NOTE'] ?? $pInfo['DELIVERY-NOTE'] ?? ''));
                        if ($existingBl !== '') {
                            $blRef = $existingBl;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Ignore parcel-info lookup failure and proceed to add-delivery-note
            }
        }

        if ($blRef === '') {
            // 1. Create Delivery Note (official 3-step OzonExpress BL flow)
            $res1 = Http::timeout(20)->post($this->endpoint('add-delivery-note'));
            $data1 = $res1->json();
            if (!$res1->successful() || !is_array($data1)) {
                throw new \RuntimeException('Erreur OzonExpress lors de la création du bon de livraison (HTTP ' . $res1->status() . ').');
            }

            if (isset($data1['ADD-BL']['RESULT']) && strtoupper((string) $data1['ADD-BL']['RESULT']) === 'ERROR') {
                $err = (string) ($data1['ADD-BL']['MESSAGE'] ?? 'Impossible de créer le bon de livraison OzonExpress.');
                if (stripos($err, 'au moins 1 colis') !== false) {
                    throw new \RuntimeException("OzonExpress : aucun colis en statut « Nouveau Colis » disponible pour générer un nouveau BL (ce colis est peut-être déjà dans un BL sur OzonExpress). Renseignez la référence du BL existant sur la fiche commande pour imprimer l'étiquette officielle OzonExpress.");
                }
                throw new \RuntimeException('OzonExpress : ' . $err);
            }

            $blRef = trim((string) (
                $data1['ref']
                ?? $data1['REF']
                ?? $data1['ADD-BL']['REF']
                ?? $data1['ADD-BL']['ref']
                ?? $data1['ADD-BL']['NEW-BL']['REF']
                ?? $data1['ADD-BL']['NEW-BL']['ref']
                ?? $data1['ADD-DELIVERY-NOTE']['REF']
                ?? $data1['ADD-DELIVERY-NOTE']['ref']
                ?? ''
            ));
            if ($blRef === '') {
                Log::warning('OzonExpress add-delivery-note unexpected response', ['response' => $data1]);
                $err = $data1['ERROR'] ?? $data1['error'] ?? $data1['MESSAGE'] ?? ($data1['ADD-BL']['MESSAGE'] ?? 'Impossible de récupérer la référence du bon de livraison OzonExpress.');
                throw new \RuntimeException((string) $err);
            }

            // 2. Attach Parcel to Delivery Note
            $res2 = Http::asForm()->timeout(20)->post($this->endpoint('add-parcel-to-delivery-note'), [
                'Ref' => $blRef,
                'Codes' => [0 => $tracking],
            ]);
            if (!$res2->successful()) {
                throw new \RuntimeException('Erreur lors de l\'ajout du colis au bon de livraison (HTTP ' . $res2->status() . ').');
            }
            $data2 = $res2->json();
            if (is_array($data2) && isset($data2['ADD-PARCEL-TO-BL']['RESULT']) && strtoupper((string) $data2['ADD-PARCEL-TO-BL']['RESULT']) === 'ERROR') {
                throw new \RuntimeException('OzonExpress : ' . (string) ($data2['ADD-PARCEL-TO-BL']['MESSAGE'] ?? 'Impossible d\'ajouter ce colis au BL.'));
            }

            // 3. Save Delivery Note
            $res3 = Http::asForm()->timeout(20)->post($this->endpoint('save-delivery-note'), [
                'Ref' => $blRef,
            ]);
            if (!$res3->successful()) {
                throw new \RuntimeException('Erreur lors de la sauvegarde du bon de livraison (HTTP ' . $res3->status() . ').');
            }
            $data3 = $res3->json();
            if (is_array($data3) && isset($data3['SAVE-BL']['RESULT']) && strtoupper((string) $data3['SAVE-BL']['RESULT']) === 'ERROR') {
                throw new \RuntimeException('OzonExpress : ' . (string) ($data3['SAVE-BL']['MESSAGE'] ?? 'Impossible de sauvegarder le BL.'));
            }

            $order->ozon_delivery_note_ref = $blRef;
            $order->save();
        }

        $encodedRef = rawurlencode($blRef);

        return [
            'ref' => $blRef,
            'label_10x10' => "https://client.ozoneexpress.ma/pdf-delivery-note-tickets-4-4?dn-ref={$encodedRef}",
            'label_a4' => "https://client.ozoneexpress.ma/pdf-delivery-note-tickets?dn-ref={$encodedRef}",
            'bl_pdf' => "https://client.ozoneexpress.ma/pdf-delivery-note?dn-ref={$encodedRef}",
        ];
    }

    /**
     * Handle incoming OzonExpress webhook payload.
     */
    public function handleWebhook(array $payload): array
    {
        $tracking = trim((string) ($payload['orderId'] ?? $payload['tracking_number'] ?? $payload['TRACKING-NUMBER'] ?? ''));
        $statusCode = strtoupper(trim((string) ($payload['orderStatus'] ?? $payload['status'] ?? $payload['STATUT'] ?? '')));
        $situation = trim((string) ($payload['situation'] ?? $payload['note'] ?? ''));

        if ($tracking === '' || $statusCode === '') {
            return ['updated' => false, 'reason' => 'missing_fields'];
        }

        $order = Order::where('ozon_tracking_number', $tracking)->first();
        if (!$order) {
            Log::info('OzonExpress webhook: order not found for tracking ' . $tracking);
            return ['updated' => false, 'reason' => 'order_not_found'];
        }

        $result = $this->updateOrderFromOzonStatus($order, $statusCode, $situation !== '' ? $situation : null, $payload, null);
        return array_merge(['updated' => true, 'order_id' => $order->id], $result);
    }

    /**
     * Persist Ozon status onto the order and optionally auto-update internal order status.
     */
    public function updateOrderFromOzonStatus(Order $order, string $rawCode, ?string $situation = null, array $payload = [], ?int $actorId = null): array
    {
        $code = strtoupper(trim($rawCode));
        $meta = self::STATUS_CATALOG[$code] ?? null;
        $label = $meta['name'] ?? ($situation ?: $code);
        $color = $meta['color'] ?? '#17171F';

        $previousInternal = $order->status;

        DB::transaction(function () use ($order, $code, $label, $color, $payload, $actorId) {
            $order->ozon_status_code = $code;
            $order->ozon_status_label = $label;
            $order->ozon_status_color = $color;
            $order->ozon_synced_at = now();
            if (!empty($payload)) {
                $order->ozon_payload = $payload;
            }

            if ($this->isAutoStatusUpdateEnabled()) {
                $this->applyInternalStatusTransition($order, $code, $actorId);
            }

            $order->save();
        });

        return [
            'ozon_status_code' => $code,
            'ozon_status_label' => $label,
            'ozon_status_color' => $color,
            'internal_status' => $order->status,
            'internal_status_changed' => $previousInternal !== $order->status,
        ];
    }

    /**
     * Map OzonExpress status to internal Order status and handle stock deduction/restoration safely.
     */
    protected function applyInternalStatusTransition(Order $order, string $ozonCode, ?int $actorId = null): void
    {
        $target = $this->mapOzonStatusToInternal($ozonCode, $order);
        if ($target === null || $target === $order->status) {
            return;
        }

        $current = strtolower((string) $order->status);

        // Never downgrade a delivered order back to transit/ready
        if ($current === 'delivered' && in_array($target, ['ready', 'shipped'], true)) {
            return;
        }

        $order->loadMissing('items.product');

        if ($target === 'retour' || $target === 'cancelled') {
            if ($order->stock_deducted) {
                $order->restoreStock($actorId, "OzonExpress ({$ozonCode}) - Commande #{$order->order_number}");
            }
            $order->status = $target;
            if ($target === 'retour') {
                $order->retour_reason = $order->retour_reason ?: ('OzonExpress : ' . (self::STATUS_CATALOG[$ozonCode]['name'] ?? $ozonCode));
                $order->retour_at = $order->retour_at ?? now();
                $order->retour_by = $order->retour_by ?? $actorId;
            } else {
                $order->cancellation_reason = $order->cancellation_reason ?: ('OzonExpress : ' . (self::STATUS_CATALOG[$ozonCode]['name'] ?? $ozonCode));
                $order->cancelled_at = $order->cancelled_at ?? now();
                $order->cancelled_by = $order->cancelled_by ?? $actorId;
            }
            return;
        }

        $order->status = $target;

        if (in_array($target, Order::STOCK_DEDUCTED_STATUSES, true) && !$order->stock_deducted) {
            $order->deductStock($actorId, "OzonExpress ({$ozonCode}) - Commande #{$order->order_number}");
        }
    }

    /**
     * Determine target internal order status from an OzonExpress status code.
     */
    public function mapOzonStatusToInternal(string $ozonCode, Order $order): ?string
    {
        $code = strtoupper(trim($ozonCode));
        $current = strtolower((string) $order->status);

        if ($code === 'DELIVERED') {
            return 'delivered';
        }

        if (in_array($code, ['RETURNED', 'RETURN_BY_AMANA', 'DAMAGED'], true)) {
            return 'retour';
        }

        if (in_array($code, ['CANCELED', 'CANCELED_TEAM', 'REFUSE', 'DECLINED'], true)) {
            return $order->stock_deducted || $current === 'shipped' ? 'retour' : 'cancelled';
        }

        if (in_array($code, [
            'PICKED_UP', 'PRE_PICKED_UP', 'SENT', 'RECEIVED', 'DISTRIBUTION', 'IN_PROGRESS',
            'SENT_TO_AGENCY', 'RECEIVED_IN_AGENCY', 'DELAYED', 'VLMN', 'POSTPONED', 'POSTPONED_TEAM',
            'RPO', 'PROGRAMED', 'INT', 'ONV', 'NOANSWER', 'NOANSWER_DAY_2', 'NOANSWER_DAY_3',
            'NOANSWER_TEAM', 'UNREACHABLE', 'UNREACHABLE_TEAM', 'VOICEMAIL', 'VOICEMAIL_TEAM',
            'DEPLA', 'DEPLA_DAY_2', 'DEPLA_DAY_3', 'OUT_OF_AREA', 'SCTR', 'NCVRT', 'EN', 'SANS_ADRE',
        ], true)) {
            if (in_array($current, ['pending', 'en_traitement', 'en_demande', 'reserved', 'processing', 'ready'], true)) {
                return 'shipped';
            }
            return null;
        }

        if (in_array($code, ['NEW_PARCEL', 'WAITING_PICKUP'], true)) {
            if (in_array($current, ['pending', 'en_traitement', 'en_demande', 'reserved', 'processing'], true)) {
                return 'ready';
            }
            return null;
        }

        return null;
    }

    /**
     * Compute default COD price to collect for a parcel.
     */
    public function computeDefaultCodPrice(Order $order): float
    {
        if ((float) ($order->remaining_amount ?? 0) > 0) {
            return round((float) $order->remaining_amount, 2);
        }
        $payStatus = strtolower((string) $order->payment_status);
        $isPaidNonPos = in_array($payStatus, ['paid', 'payé'], true)
            && !$order->isPosOrder()
            && strtolower((string) $order->payment_method) !== 'cod';
        if ($isPaidNonPos) {
            return 0.0;
        }
        return round((float) $order->total, 2);
    }

    /**
     * Extract [code, label] defensively from OzonExpress tracking/parcel-info JSON.
     *
     * @return array{0: string, 1: string}
     */
    protected function extractStatusFromTrackingPayload(array $data): array
    {
        $history = $data['TRACKING']['HISTORY'] ?? $data['HISTORY'] ?? $data['history'] ?? null;
        if (is_array($history) && !empty($history)) {
            $last = end($history);
            if (is_array($last)) {
                $code = strtoupper(trim((string) ($last['STATUT'] ?? $last['STATUS'] ?? $last['status'] ?? $last['code'] ?? '')));
                $label = trim((string) ($last['COMMENT'] ?? $last['MESSAGE'] ?? $last['situation'] ?? $last['name'] ?? ''));
                if ($code !== '' || $label !== '') {
                    return [$code, $label];
                }
            }
        }

        $root = $data['TRACKING'] ?? $data['PARCEL-INFO'] ?? $data['RESULT'] ?? $data;
        if (is_array($root)) {
            $code = strtoupper(trim((string) ($root['LAST_STATUT'] ?? $root['STATUT'] ?? $root['STATUS'] ?? $root['orderStatus'] ?? $root['status'] ?? '')));
            $label = trim((string) ($root['SITUATION'] ?? $root['situation'] ?? $root['STATUT_NAME'] ?? $root['status_name'] ?? ''));
            return [$code, $label];
        }

        return ['', ''];
    }
}
