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
