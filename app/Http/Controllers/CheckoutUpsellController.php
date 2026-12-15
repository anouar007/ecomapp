<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\ProductSearchService;
use Illuminate\Http\Request;

class CheckoutUpsellController extends Controller
{
    public function index()
    {
        $enabled = (bool) setting('checkout_upsell_enabled', true);
        $smartCount = max(0, min(12, (int) setting('checkout_upsell_smart_count', 5)));
        $customCount = max(0, min(12, (int) setting('checkout_upsell_custom_count', 0)));
        $orderMode = (string) setting('checkout_upsell_order_mode', 'smart_first');

        $rawIds = setting('checkout_upsell_custom_product_ids', '[]');
        $decoded = is_array($rawIds) ? $rawIds : json_decode((string) $rawIds, true);
        $customProductIds = is_array($decoded)
            ? array_values(array_unique(array_filter(array_map('intval', $decoded), fn ($id) => $id > 0)))
            : [];

        $productsById = !empty($customProductIds)
            ? Product::with(['images', 'primaryImage', 'brand', 'productCategory'])
                ->whereIn('id', $customProductIds)
                ->get()
                ->keyBy('id')
            : collect();

        $customProducts = collect($customProductIds)
            ->map(fn ($id) => $productsById->get($id))
            ->filter()
            ->values();

        return view('checkout-upsell.index', compact(
            'enabled',
            'smartCount',
            'customCount',
            'orderMode',
            'customProducts'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'checkout_upsell_enabled' => ['nullable', 'boolean'],
            'checkout_upsell_smart_count' => ['required', 'integer', 'min:0', 'max:12'],
            'checkout_upsell_custom_count' => ['required', 'integer', 'min:0', 'max:12'],
            'checkout_upsell_order_mode' => ['required', 'in:smart_first,custom_first'],
            'custom_product_ids' => ['nullable', 'array'],
            'custom_product_ids.*' => ['integer', 'exists:products,id'],
        ]);

        $enabled = $request->boolean('checkout_upsell_enabled');
        $smartCount = (int) $validated['checkout_upsell_smart_count'];
        $customCount = (int) $validated['checkout_upsell_custom_count'];
        $orderMode = (string) $validated['checkout_upsell_order_mode'];
        $customIds = array_values(array_unique(array_filter(array_map('intval', $validated['custom_product_ids'] ?? []), fn ($id) => $id > 0)));

        Setting::set('checkout_upsell_enabled', $enabled ? '1' : '0', 'boolean', 'marketing');
        Setting::set('checkout_upsell_smart_count', (string) $smartCount, 'integer', 'marketing');
        Setting::set('checkout_upsell_custom_count', (string) $customCount, 'integer', 'marketing');
        Setting::set('checkout_upsell_order_mode', $orderMode, 'string', 'marketing');
        Setting::set('checkout_upsell_custom_product_ids', json_encode($customIds), 'json', 'marketing');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Configuration des propositions post-checkout enregistrée.',
            ]);
        }

        return redirect()
            ->route('checkout-upsell.index')
            ->with('success', 'Configuration des propositions post-checkout enregistrée avec succès.');
    }

    public function searchProducts(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $matchedIds = $q !== ''
            ? ProductSearchService::getSearchProductIds($q, true)
            : [];

        $orderMap = $q !== '' && !empty($matchedIds) ? array_flip($matchedIds) : [];

        $products = Product::where('status', 'active')
            ->when($q !== '', function ($query) use ($matchedIds) {
                if (empty($matchedIds)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('id', $matchedIds);
                }
            })
            ->when($q === '', fn ($query) => $query->orderByDesc('stock')->orderBy('name'))
            ->with(['images', 'primaryImage', 'brand', 'productCategory'])
            ->get()
            ->when($q !== '' && !empty($orderMap), fn ($collection) => $collection->sortBy(fn (Product $p) => $orderMap[$p->id] ?? 999999))
            ->take(24)
            ->map(function (Product $p) {
                return [
                    'id' => (int) $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku ?: 'N/A',
                    'price' => round((float) $p->active_price, 2),
                    'price_formatted' => currency((float) $p->active_price),
                    'stock' => (int) ($p->stock ?? 0),
                    'track_inventory' => (bool) ($p->track_inventory ?? true),
                    'image' => $p->thumbnail,
                    'brand' => $p->brand?->name,
                    'category' => $p->productCategory?->name,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }
}
