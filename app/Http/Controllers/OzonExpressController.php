<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OzonExpressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OzonExpressController extends Controller
{
    /**
     * Return cached OzonExpress cities for the parcel creation modal.
     */
    public function cities(Request $request, OzonExpressService $ozon): JsonResponse
    {
        $refresh = $request->boolean('refresh');
        $cities = $ozon->getCities($refresh);

        return response()->json([
            'success' => true,
            'cities' => $cities,
        ]);
    }

    /**
     * Create an OzonExpress parcel from an order.
     */
    public function createParcel(Request $request, Order $order, OzonExpressService $ozon): JsonResponse
    {
        $validated = $request->validate([
            'receiver' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'city_id' => ['required', 'string', 'max:32'],
            'city_name' => ['nullable', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'in:0,1'],
            'open' => ['nullable', 'in:1,2'],
            'fragile' => ['nullable', 'boolean'],
            'replace' => ['nullable', 'boolean'],
            'nature' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $result = $ozon->addParcel($order, $validated);
            $order->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Colis OzonExpress créé avec succès (' . $result['tracking_number'] . ').',
                'tracking_number' => $result['tracking_number'],
                'ozon_status_code' => $order->ozon_status_code,
                'ozon_status_label' => $order->ozon_status_label,
                'ozon_status_color' => $order->ozon_status_color,
                'internal_status' => $order->status,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Fetch live tracking status from OzonExpress and auto-update internal order status.
     */
    public function syncTracking(Order $order, OzonExpressService $ozon): JsonResponse
    {
        try {
            $result = $ozon->syncOrderTracking($order);

            return response()->json([
                'success' => true,
                'message' => 'Statut OzonExpress actualisé : ' . $result['ozon_status_label'],
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Generate/reuse OzonExpress delivery note and redirect to the printable delivery label PDF.
     */
    public function deliveryLabel(Request $request, Order $order, OzonExpressService $ozon)
    {
        $format = strtolower(trim((string) $request->query('format', '10x10')));

        if (empty($order->ozon_tracking_number)) {
            return back()->with('error', "Veuillez d'abord créer un colis OzonExpress pour cette commande.");
        }

        try {
            $urls = $ozon->ensureDeliveryNoteForOrder($order);
            $targetUrl = match ($format) {
                'a4' => $urls['label_a4'],
                'bl', 'standard' => $urls['bl_pdf'],
                default => $urls['label_10x10'],
            };

            return redirect()->away($targetUrl);
        } catch (\Throwable $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }
    }

    /**
     * Save an existing OzonExpress BL reference manually onto the order (when BL was created on Ozon portal).
     */
    public function saveDeliveryNoteRef(Request $request, Order $order)
    {
        $validated = $request->validate([
            'ozon_delivery_note_ref' => ['required', 'string', 'max:64'],
        ]);

        $order->ozon_delivery_note_ref = trim($validated['ozon_delivery_note_ref']);
        $order->save();

        return redirect()->route('orders.show', $order)->with('success', 'Référence BL OzonExpress enregistrée : ' . $order->ozon_delivery_note_ref);
    }

    /**
     * Public CSRF-exempt webhook receiver for OzonExpress status notifications.
     */
    public function webhook(Request $request, OzonExpressService $ozon): JsonResponse
    {
        $payload = $request->all();
        if (empty($payload) && $request->getContent() !== '') {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $result = $ozon->handleWebhook(is_array($payload) ? $payload : []);

        return response()->json([
            'ok' => true,
            'result' => $result,
        ], 200);
    }
}
