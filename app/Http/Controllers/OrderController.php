<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CustomerTransaction;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Get active stores / magasins / dépôts ordered consistently.
     */
    protected function activeStores()
    {
        return Store::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Display a listing of website orders (excluding POS orders).
     */
    public function index(Request $request)
    {
        return $this->renderOrdersList($request, 'website');
    }

    /**
     * Display a listing of POS (in-store) orders.
     */
    public function posOrders(Request $request)
    {
        return $this->renderOrdersList($request, 'pos');
    }

    /**
     * Display a unified listing of all orders (Website + POS).
     */
    public function allOrders(Request $request)
    {
        return $this->renderOrdersList($request, 'all');
    }

    /**
     * Display a dedicated listing of checkout Devis requests using the Orders UI.
     */
    public function devisRequests(Request $request)
    {
        return $this->renderOrdersList($request, 'devis');
    }

    /**
     * Shared listing builder for website, POS, and unified orders.
     */
    protected function renderOrdersList(Request $request, string $channel = 'website')
    {
        $isPos = $channel === 'pos';
        $isAll = $channel === 'all';
        $isDevis = $channel === 'devis';
        $indexRoute = match ($channel) {
            'pos' => 'orders.pos',
            'all' => 'orders.all',
            'devis' => 'devis-requests.index',
            default => 'orders.index',
        };

        $stores = $this->activeStores();
        $storeFilter = $request->input('store_id');

        $query = ($isDevis ? Order::devisRequests() : Order::regularOrders())->with([
            'user',
            'createdByUser',
            'confirmedByUser',
            'enTraitementByUser',
            'cancelledByUser',
            'retourByUser',
            'editedByUser',
            'items.product.images',
            'items.product.primaryImage',
            'items.product.tags',
            'items.variant',
            'items.store',
            'invoice',
            'quote',
        ]);

        if ($isPos) {
            $query->pos();
        } elseif (!$isAll && !$isDevis) {
            $query->website();
        }

        // Optional Document Type filter ('devis', 'facture') on /devis-requests
        $docTypeFilter = strtolower(trim((string) $request->input('doc_type', '')));
        if ($isDevis && in_array($docTypeFilter, ['devis', 'facture'], true)) {
            $query->where('devis_document_type', $docTypeFilter);
        }

        // Filter by edited orders
        $onlyEdited = $request->boolean('edited');
        if ($onlyEdited) {
            $query->edited();
        }

        // Filter by delivery status (supports single string, comma-separated, or array status[])
        $rawStatusInput = $request->input('status');
        $selectedStatuses = [];
        if (is_array($rawStatusInput)) {
            $selectedStatuses = $rawStatusInput;
        } elseif (is_string($rawStatusInput) && trim($rawStatusInput) !== '') {
            $selectedStatuses = explode(',', $rawStatusInput);
        }
        $selectedStatuses = array_values(array_unique(array_filter(array_map(
            fn ($s) => strtolower(trim((string) $s)),
            $selectedStatuses
        ))));
        if (count($selectedStatuses) === 1) {
            $query->where('status', $selectedStatuses[0]);
        } elseif (count($selectedStatuses) > 1) {
            $query->whereIn('status', $selectedStatuses);
        }

        // Filter by payment status
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter by TTC / HT tag
        $taxModeFilter = strtolower((string) $request->input('tax_mode', ''));
        if (in_array($taxModeFilter, ['ttc', 'ht'], true)) {
            $query->where('tax_mode', $taxModeFilter);
        }

        // Filter by Need Facture orders & status
        $invReqFilter = strtolower((string) $request->input('invoice_request_status', ''));
        $this->applyInvoiceRequestFilter($query, $invReqFilter, $request->boolean('needs_invoice'));

        // Filter by Delivery Type tag (store / our_team [Livreur] / ozon / autre)
        $deliveryTypeFilter = Order::normalizeDeliveryType($request->input('delivery_type'));
        if ($deliveryTypeFilter !== null) {
            $query->where('delivery_type', $deliveryTypeFilter);
        }

        // Filter by Staff member (POS creator OR first confirming staff on Website)
        $staffFilter = trim((string) $request->input('staff_id', ''));
        $applyStaffFilter = function ($q) use ($staffFilter, $isPos, $isAll) {
            if ($staffFilter === 'unconfirmed' && !$isPos) {
                if ($isAll) {
                    $q->website()->whereNull('confirmed_by');
                } else {
                    $q->whereNull('confirmed_by');
                }
            } elseif (is_numeric($staffFilter) && (int) $staffFilter > 0) {
                $uid = (int) $staffFilter;
                if ($isPos) {
                    $q->where('created_by', $uid);
                } elseif ($isAll) {
                    $q->where(function ($sq) use ($uid) {
                        $sq->where('created_by', $uid)
                            ->orWhere('confirmed_by', $uid);
                    });
                } else {
                    $q->where('confirmed_by', $uid);
                }
            }
        };
        if ($staffFilter !== '') {
            $applyStaffFilter($query);
        }

        // Filter by fulfilling Store / Magasin / Dépôt on items
        $applyStoreFilter = function ($q) use ($storeFilter) {
            if ($storeFilter === 'unassigned') {
                $q->whereHas('items', fn($iq) => $iq->whereNull('store_id'));
            } elseif (!empty($storeFilter) && is_numeric($storeFilter)) {
                $q->whereHas('items', fn($iq) => $iq->where('store_id', (int) $storeFilter));
            }
        };
        if (!empty($storeFilter)) {
            $applyStoreFilter($query);
        }

        // Resolve date range / presets
        $datePreset = $request->input('date_preset');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($datePreset === 'today') {
            $dateFrom = now()->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($datePreset === 'yesterday') {
            $dateFrom = now()->subDay()->toDateString();
            $dateTo = now()->subDay()->toDateString();
        } elseif ($datePreset === 'this_week') {
            $dateFrom = now()->startOfWeek()->toDateString();
            $dateTo = now()->endOfWeek()->toDateString();
        } elseif ($datePreset === 'this_month') {
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->endOfMonth()->toDateString();
        } elseif ($datePreset === 'last_month') {
            $dateFrom = now()->subMonth()->startOfMonth()->toDateString();
            $dateTo = now()->subMonth()->endOfMonth()->toDateString();
        } elseif ($request->filled('date')) {
            $dateFrom = $request->date;
            $dateTo = $request->date;
        }

        // Filter orders listing by date:
        // If only start date (date_from) is provided without end date (date_to), filter for that exact day.
        if (!empty($dateFrom) && !empty($dateTo)) {
            $query->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo);
        } elseif (!empty($dateFrom)) {
            $query->whereDate('created_at', '=', $dateFrom);
        } elseif (!empty($dateTo)) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        // Search by phone number, city, customer name, email, and order number
        $applySearch = null;
        if ($request->filled('search')) {
            $search = trim($request->search);
            $cleanPhone = preg_replace('/[^0-9]/', '', $search);

            $applySearch = function ($q) use ($search, $cleanPhone) {
                $q->where(function ($sub) use ($search, $cleanPhone) {
                    $sub->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%")
                        ->orWhere('shipping_city', 'like', "%{$search}%")
                        ->orWhere('shipping_address', 'like', "%{$search}%");

                    if (!empty($cleanPhone) && strlen($cleanPhone) >= 4) {
                        $sub->orWhere('customer_phone', 'like', "%{$cleanPhone}%");
                    }

                    // Also match in linked customer profile
                    $sub->orWhereHas('customer', function ($cq) use ($search, $cleanPhone) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%");
                        if (!empty($cleanPhone) && strlen($cleanPhone) >= 4) {
                            $cq->orWhere('phone', 'like', "%{$cleanPhone}%");
                        }
                    });
                });
            };

            $applySearch($query);
        }

        // Search by ordered product name, variant, or SKU
        $applyProductSearch = null;
        if ($request->filled('product_search')) {
            $productSearch = trim((string) $request->input('product_search'));
            $tokens = array_values(array_filter(preg_split('/\s+/', $productSearch) ?: []));
            if (!empty($tokens)) {
                $applyProductSearch = function ($q) use ($tokens) {
                    $q->whereHas('items', function ($iq) use ($tokens) {
                        foreach ($tokens as $token) {
                            $iq->where(function ($sub) use ($token) {
                                $sub->where('product_name', 'like', "%{$token}%")
                                    ->orWhere('product_sku', 'like', "%{$token}%")
                                    ->orWhere('variant_name', 'like', "%{$token}%")
                                    ->orWhereHas('product', function ($pq) use ($token) {
                                        $pq->where('name', 'like', "%{$token}%")
                                           ->orWhere('sku', 'like', "%{$token}%");
                                    });
                            });
                        }
                    });
                };

                $applyProductSearch($query);
            }
        }

        // Base query for top KPI cards synchronized with active filters
        $statsQuery = $isDevis ? Order::devisRequests() : Order::regularOrders();
        if ($isPos) {
            $statsQuery->pos();
        } elseif (!$isAll && !$isDevis) {
            $statsQuery->website();
        }
        if ($isDevis && in_array($docTypeFilter, ['devis', 'facture'], true)) {
            $statsQuery->where('devis_document_type', $docTypeFilter);
        }
        if (!empty($dateFrom)) {
            $statsQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if (!empty($dateTo)) {
            $statsQuery->whereDate('created_at', '<=', $dateTo);
        }
        if ($request->filled('payment_status')) {
            $statsQuery->where('payment_status', $request->payment_status);
        }
        if (in_array($taxModeFilter, ['ttc', 'ht'], true)) {
            $statsQuery->where('tax_mode', $taxModeFilter);
        }
        $this->applyInvoiceRequestFilter($statsQuery, $invReqFilter, $request->boolean('needs_invoice'));
        if ($deliveryTypeFilter !== null) {
            $statsQuery->where('delivery_type', $deliveryTypeFilter);
        }
        if ($staffFilter !== '') {
            $applyStaffFilter($statsQuery);
        }
        if (!empty($storeFilter)) {
            $applyStoreFilter($statsQuery);
        }
        if ($applySearch) {
            $applySearch($statsQuery);
        }
        if ($applyProductSearch) {
            $applyProductSearch($statsQuery);
        }

        $editedTotalCount = (clone $statsQuery)->edited()->count();
        if ($onlyEdited) {
            $statsQuery->edited();
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'edited_count' => $editedTotalCount,
            'pending' => (clone $statsQuery)->where('status', 'pending')->count(),
            'en_traitement' => (clone $statsQuery)->where('status', 'en_traitement')->count(),
            'en_demande' => (clone $statsQuery)->where('status', 'en_demande')->count(),
            'reserved' => (clone $statsQuery)->where('status', 'reserved')->count(),
            'processing' => (clone $statsQuery)->where('status', 'processing')->count(),
            'ready' => (clone $statsQuery)->where('status', 'ready')->count(),
            'shipped' => (clone $statsQuery)->where('status', 'shipped')->count(),
            'delivered' => (clone $statsQuery)->where('status', 'delivered')->count(),
            'livraison_incomplete' => (clone $statsQuery)->where('status', 'livraison_incomplete')->count(),
            'cancelled' => (clone $statsQuery)->where('status', 'cancelled')->count(),
            'retour' => (clone $statsQuery)->where('status', 'retour')->count(),
            'revenue' => (float) (clone $query)->whereNotIn('status', ['cancelled', 'retour'])->sum('total'),
            'total_items' => (int) DB::table('order_items')->whereIn('order_id', (clone $query)->reorder()->select('orders.id'))->sum('quantity'),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'date_preset' => $datePreset,
        ];
        if ($isAll) {
            $stats['web_count'] = (clone $statsQuery)->website()->count();
            $stats['pos_count'] = (clone $statsQuery)->pos()->count();
        }

        $referencedStaffIds = Order::select('confirmed_by')
            ->whereNotNull('confirmed_by')
            ->pluck('confirmed_by')
            ->merge(Order::select('created_by')->whereNotNull('created_by')->pluck('created_by'))
            ->unique()
            ->filter()
            ->values()
            ->all();

        $staffUsers = User::where(function ($q) use ($referencedStaffIds) {
            if (!empty($referencedStaffIds)) {
                $q->whereIn('id', $referencedStaffIds);
            }
            $q->orWhereHas('roles', function ($rq) {
                $rq->whereNotIn('name', ['Customer', 'customer']);
            });
        })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $filteredOrdersQuery = clone $query;
        $canViewBenefit = Auth::check() && Auth::user()->hasAnyRole(['Admin', 'Super Admin']);
        $profitabilityService = $canViewBenefit ? app(\App\Services\ProfitabilityService::class) : null;

        $sort = strtolower((string) $request->input('sort', ''));
        if ($sort === 'total_desc') {
            $query->orderByDesc('orders.total')->orderByDesc('orders.id');
        } elseif ($sort === 'total_asc') {
            $query->orderBy('orders.total', 'asc')->orderByDesc('orders.id');
        } elseif ($sort === 'benefit_desc' && $canViewBenefit) {
            $profitabilityService->applyOrderBenefitSort($query, 'desc');
        } elseif ($sort === 'benefit_asc' && $canViewBenefit) {
            $profitabilityService->applyOrderBenefitSort($query, 'asc');
        } else {
            $sort = '';
            $query->latest('orders.created_at');
        }

        $orders = $query->paginate(15)->withQueryString();
        $orderBenefits = $canViewBenefit
            ? $profitabilityService->getOrderBenefitsMap($orders->pluck('id')->all())
            : [];
        if ($canViewBenefit) {
            $filteredBenefit = $profitabilityService->getFilteredOrdersBenefitSummary(
                (clone $filteredOrdersQuery)->reorder()->select('orders.id')
            );
            $stats['benefit'] = $filteredBenefit['profit'];
            $stats['benefit_margin'] = $filteredBenefit['margin'];
            $stats['benefit_cost'] = $filteredBenefit['cost'];
            $stats['benefit_revenue'] = $filteredBenefit['revenue'];
        }

        $priorOrderCounts = $this->computePriorOrderCounts($orders->getCollection());
        $cancelledOrderCounts = $this->computePriorOrderCounts($orders->getCollection(), 'cancelled', true);

        return view('orders.index', compact('orders', 'stats', 'stores', 'staffUsers', 'channel', 'indexRoute', 'canViewBenefit', 'orderBenefits', 'priorOrderCounts', 'cancelledOrderCounts'));
    }

    private function applyInvoiceRequestFilter($query, string $invReqFilter, bool $needsInvoiceFlag): void
    {
        $invReqFilter = strtolower(trim($invReqFilter));
        $needsInvoiceFilter = $needsInvoiceFlag
            || in_array($invReqFilter, ['all', 'client_pending', 'en_attente', 'created', 'sent'], true);

        if (!$needsInvoiceFilter) {
            return;
        }

        $query->where('needs_invoice', true);
        if ($invReqFilter === 'client_pending') {
            $query->where('invoice_request_type', 'client')
                ->where(function ($q) {
                    $q->whereNull('invoice_request_status')
                        ->orWhere('invoice_request_status', '!=', 'sent');
                });
        } elseif ($invReqFilter === 'en_attente') {
            $query->where(function ($q) {
                $q->where('invoice_request_status', 'en_attente')
                    ->orWhereNull('invoice_request_status');
            });
        } elseif (in_array($invReqFilter, ['created', 'sent'], true)) {
            $query->where('invoice_request_status', $invReqFilter);
        }
    }

    /**
     * Compute how many prior delivered regular orders each order's customer has.
     *
     * @return array<int, int>
     */
    protected function computePriorOrderCounts($orders, string $status = 'delivered', bool $excludeCurrent = false): array
    {
        if ($orders->isEmpty()) {
            return [];
        }

        $normalizePhone = static function (?string $phone): ?string {
            $digits = preg_replace('/\D+/', '', (string) $phone);
            if (strlen($digits) < 8) {
                return null;
            }
            return strlen($digits) > 9 ? substr($digits, -9) : $digits;
        };

        $customerIds = [];
        $userIds = [];
        $phones = [];
        $emails = [];

        foreach ($orders as $o) {
            $isWalkInGuest = strcasecmp(trim((string) $o->customer_name), 'Client de passage') === 0;
            $np = $normalizePhone($o->customer_phone);
            $em = strtolower(trim((string) $o->customer_email));

            if ($isWalkInGuest && $np === null && $em === '') {
                continue;
            }
            if (!empty($o->customer_id)) {
                $customerIds[] = (int) $o->customer_id;
            }
            // Only use user_id when order was placed by a logged-in website customer (not POS staff)
            if (!empty($o->user_id) && empty($o->created_by)) {
                $userIds[] = (int) $o->user_id;
            }
            if ($np !== null) {
                $phones[] = $np;
            }
            if ($em !== '') {
                $emails[] = $em;
            }
        }

        $customerIds = array_values(array_unique($customerIds));
        $userIds = array_values(array_unique($userIds));
        $phones = array_values(array_unique($phones));
        $emails = array_values(array_unique($emails));

        if (empty($customerIds) && empty($userIds) && empty($phones) && empty($emails)) {
            return [];
        }

        $candidates = Order::regularOrders()
            ->where('status', $status)
            ->select(['id', 'customer_id', 'user_id', 'created_by', 'customer_phone', 'customer_email', 'created_at'])
            ->where(function ($q) use ($customerIds, $userIds, $phones, $emails) {
                if (!empty($customerIds)) {
                    $q->orWhereIn('customer_id', $customerIds);
                }
                if (!empty($userIds)) {
                    $q->orWhere(function ($uq) use ($userIds) {
                        $uq->whereIn('user_id', $userIds)->whereNull('created_by');
                    });
                }
                if (!empty($emails)) {
                    $q->orWhereIn(DB::raw('LOWER(TRIM(customer_email))'), $emails);
                }
                foreach ($phones as $ph) {
                    $q->orWhere('customer_phone', 'like', '%' . $ph);
                }
            })
            ->get();

        $byCustomer = [];
        $byUser = [];
        $byPhone = [];
        $byEmail = [];

        foreach ($candidates as $c) {
            $entry = [
                'id' => (int) $c->id,
                'ts' => $c->created_at ? $c->created_at->getTimestamp() : 0,
            ];
            if (!empty($c->customer_id)) {
                $byCustomer[(int) $c->customer_id][$entry['id']] = $entry;
            }
            if (!empty($c->user_id) && empty($c->created_by)) {
                $byUser[(int) $c->user_id][$entry['id']] = $entry;
            }
            $np = $normalizePhone($c->customer_phone);
            if ($np !== null) {
                $byPhone[$np][$entry['id']] = $entry;
            }
            $em = strtolower(trim((string) $c->customer_email));
            if ($em !== '') {
                $byEmail[$em][$entry['id']] = $entry;
            }
        }

        $result = [];
        foreach ($orders as $o) {
            $isWalkInGuest = strcasecmp(trim((string) $o->customer_name), 'Client de passage') === 0;
            $np = $normalizePhone($o->customer_phone);
            $em = strtolower(trim((string) $o->customer_email));
            $curId = (int) $o->id;

            if ($isWalkInGuest && $np === null && $em === '') {
                $result[$curId] = 0;
                continue;
            }

            $matched = [];
            if (!empty($o->customer_id) && isset($byCustomer[(int) $o->customer_id])) {
                $matched += $byCustomer[(int) $o->customer_id];
            }
            if (!empty($o->user_id) && empty($o->created_by) && isset($byUser[(int) $o->user_id])) {
                $matched += $byUser[(int) $o->user_id];
            }
            if ($np !== null && isset($byPhone[$np])) {
                $matched += $byPhone[$np];
            }
            if ($em !== '' && isset($byEmail[$em])) {
                $matched += $byEmail[$em];
            }

            if ($excludeCurrent) {
                unset($matched[$curId]);
            }

            $result[$curId] = count($matched);
        }

        return $result;
    }

    /**
     * Show the form for creating a new order.
     */
    public function create()
    {
        $stores = $this->activeStores();
        $defaultStore = $stores->firstWhere('is_default', true) ?? $stores->first();

        $products = Product::where('status', 'active')
            ->where('stock', '>', 0)
            ->with(['images', 'primaryImage', 'variants', 'storeStocks.store'])
            ->orderBy('name')
            ->get();

        return view('orders.create', compact('products', 'stores', 'defaultStore'));
    }

    /**
     * Store a newly created order.
     */
    public function store(Request $request)
    {
        if (!$request->filled('shipping_country')) {
            $request->merge(['shipping_country' => 'Maroc']);
        }
        if (!$request->filled('shipping_zip')) {
            $request->merge(['shipping_zip' => '20000']);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'shipping_address' => ['required', 'string'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_state' => ['nullable', 'string', 'max:100'],
            'shipping_zip' => ['required', 'string', 'max:20'],
            'shipping_country' => ['required', 'string', 'max:100'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'tax_mode' => ['nullable', 'in:ttc,ht'],
            'invoice_request_type' => ['nullable', 'in:client,wina'],
            'customer_company' => ['nullable', 'string', 'max:255'],
            'ice' => ['nullable', 'string', 'max:50'],
            'invoice_request_status' => ['nullable', 'in:en_attente,created,sent'],
            'delivery_type' => ['nullable', 'in:store,our_team,livreur,ozon,autre'],
            'default_store_id' => ['nullable', 'exists:stores,id'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.variant_id' => ['nullable'],
            'items.*.variant_name' => ['nullable', 'string'],
            'items.*.store_id' => ['nullable', 'exists:stores,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $fallbackStoreId = !empty($validated['default_store_id']) ? (int) $validated['default_store_id'] : null;

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $items = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);
                $variantId = !empty($itemData['variant_id']) ? $itemData['variant_id'] : null;
                $variant = $variantId ? $product->variants()->find($variantId) : null;
                $qty = (int) $itemData['quantity'];
                $storeId = !empty($itemData['store_id']) ? (int) $itemData['store_id'] : $fallbackStoreId;

                $itemLabel = $variant ? "{$product->name} ({$variant->name})" : $product->name;

                if ((bool) ($product->track_inventory ?? true)) {
                    $availableStock = $variant ? (int) $variant->stock : (int) $product->stock;
                    if ($availableStock < $qty) {
                        DB::rollBack();
                        return back()->with('error', "Stock insuffisant pour {$itemLabel} ({$availableStock} restant(s)).")->withInput();
                    }

                    if ($storeId) {
                        $hasStoreAllocations = ProductStock::where('product_id', $product->id)->exists();
                        if ($hasStoreAllocations) {
                            $storeAvail = (int) (ProductStock::where('product_id', $product->id)
                                ->where('store_id', $storeId)
                                ->value('quantity') ?? 0);
                            if ($storeAvail < $qty) {
                                $storeName = Store::where('id', $storeId)->value('name') ?? "#{$storeId}";
                                DB::rollBack();
                                return back()->with('error', "Stock insuffisant dans « {$storeName} » pour {$itemLabel} ({$storeAvail} disponible(s), {$qty} demandé(s)).")->withInput();
                            }
                        }
                    }
                }

                $effectivePrice = $variant ? (float) $variant->price : (float) $product->active_price;
                $itemSubtotal = $effectivePrice * $qty;
                $subtotal += $itemSubtotal;

                $items[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant ? $variant->id : null,
                    'store_id' => $storeId,
                    'variant_name' => $variant ? $variant->name : ($itemData['variant_name'] ?? null),
                    'product_name' => $product->name,
                    'product_sku' => $variant ? ($variant->sku ?: $product->sku) : $product->sku,
                    'price' => $effectivePrice,
                    'quantity' => $qty,
                    'subtotal' => $itemSubtotal,
                ];
            }

            $taxRate = floatval(setting('tax_rate', 20)) / 100;
            $total = max(0, $subtotal + ($validated['shipping_cost'] ?? 0) - ($validated['discount'] ?? 0));
            $tax = $taxRate > 0 ? ($total - ($total / (1 + $taxRate))) : 0;
            $subtotalNet = $total - $tax;

            $order = Order::create([
                'user_id' => Auth::id(),
                'created_by' => Auth::id(),
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'] ?? null,
                'shipping_address' => $validated['shipping_address'],
                'shipping_city' => $validated['shipping_city'],
                'shipping_state' => $validated['shipping_state'] ?? null,
                'shipping_zip' => $validated['shipping_zip'],
                'shipping_country' => $validated['shipping_country'],
                'subtotal' => $subtotalNet,
                'tax' => $tax,
                'shipping_cost' => $validated['shipping_cost'] ?? 0,
                'discount' => $validated['discount'] ?? 0,
                'total' => $total,
                'tax_mode' => $validated['tax_mode'] ?? 'ht',
                'delivery_type' => Order::normalizeDeliveryType($validated['delivery_type'] ?? 'ozon') ?? 'ozon',
                'status' => 'pending',
                'stock_deducted' => false,
                'payment_method' => $validated['payment_method'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($items as $itemData) {
                OrderItem::create(array_merge($itemData, ['order_id' => $order->id]));
            }

            // Deduct per-store + global/variant stock and log movements immediately
            $order->syncStockState(Auth::id(), "Création commande #{$order->order_number}");

            DB::commit();

            return redirect()->route('orders.show', $order)->with('success', 'Commande créée avec succès et stock mis à jour.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create order: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order)
    {
        if ($order->trashed() && !Auth::user()?->hasAnyRole(['Admin', 'Super Admin'])) {
            abort(404);
        }

        $order->load([
            'items.product.images',
            'items.product.primaryImage',
            'items.product.tags',
            'items.product.storeStocks.store',
            'items.variant',
            'items.store',
            'items.batchAllocations',
            'user',
            'createdByUser',
            'confirmedByUser',
            'enTraitementByUser',
            'cancelledByUser',
            'retourByUser',
            'editedByUser',
            'deletedByUser',
        ]);
        $stores = $this->activeStores();
        $orderHistory = $this->buildOrderHistory($order);
        $clientCancelledCount = $this->computePriorOrderCounts(collect([$order]), 'cancelled', true)[$order->id] ?? 0;

        return view('orders.show', compact('order', 'stores', 'orderHistory', 'clientCancelledCount'));
    }

    /**
     * Build a unified, chronologically sorted history timeline for an order.
     */
    private function buildOrderHistory(Order $order)
    {
        $storeNames = Store::pluck('name', 'id');
        $itemLabels = $order->items->mapWithKeys(fn ($item) => [
            $item->id => $item->product_name . ($item->variant_name ? " ({$item->variant_name})" : ''),
        ]);

        $fieldLabels = [
            'status' => 'Statut commande',
            'en_traitement_reason' => 'Raison mise en traitement',
            'en_traitement_by' => 'Mis en traitement par',
            'en_traitement_at' => 'Date mise en traitement',
            'cancellation_reason' => 'Raison d\'annulation',
            'cancelled_by' => 'Annulée par',
            'cancelled_at' => 'Date d\'annulation',
            'retour_reason' => 'Raison du retour',
            'retour_by' => 'Retour enregistré par',
            'retour_at' => 'Date du retour',
            'payment_status' => 'Statut paiement',
            'payment_method' => 'Mode de paiement',
            'transaction_id' => 'Réf. transaction',
            'store_id' => 'Dépôt / Magasin',
            'subtotal' => 'Sous-total',
            'tax' => 'TVA',
            'shipping_cost' => 'Frais de livraison',
            'discount' => 'Remise',
            'total' => 'Total',
            'tax_mode' => 'Régime (TTC/HT)',
            'needs_invoice' => "Besoin d'une facture",
            'invoice_request_type' => 'Type demande facture',
            'invoice_request_status' => 'Statut demande facture',
            'customer_company' => 'Entreprise',
            'ice' => 'ICE',
            'delivery_type' => 'Type de livraison',
            'ozon_tracking_number' => 'Suivi OzonExpress',
            'ozon_status_label' => 'Statut OzonExpress',
            'ozon_status_code' => 'Code statut OzonExpress',
            'ozon_city_name' => 'Ville OzonExpress',
            'confirmed_by' => 'Confirmée par',
            'confirmed_at' => 'Date confirmation',
            'created_by' => 'Créée par',
            'product_name' => 'Produit',
            'quantity' => 'Quantité',
            'delivered_quantity' => 'Quantité livrée',
            'price' => 'Prix unitaire',
            'notes' => 'Notes',
            'stock_deducted' => 'Stock déduit',
            'customer_name' => 'Nom client',
            'customer_phone' => 'Téléphone',
            'customer_email' => 'Email',
            'shipping_address' => 'Adresse',
            'shipping_city' => 'Ville',
        ];

        $valueLabels = [
            'pending' => 'En attente',
            'en_traitement' => 'En Traitement',
            'en_demande' => 'Sur Commande',
            'reserved' => 'Réservé',
            'processing' => 'En cours',
            'ready' => 'Prête',
            'shipped' => 'Expédiée',
            'delivered' => 'Livrée',
            'livraison_incomplete' => 'Livraison incomplète',
            'cancelled' => 'Annulée',
            'retour' => 'Retour',
            'paid' => 'Payé',
            'partial' => 'Avance',
            'failed' => 'Échoué',
            'refunded' => 'Remboursé',
            'cash' => 'Espèces',
            'card' => 'Carte',
            'virement' => 'Virement',
            'bank_transfer' => 'Virement',
            'cheque' => 'Chèque',
            'chèque' => 'Chèque',
            'credit' => 'Crédit client',
            'cod' => 'COD',
            'ttc' => 'TTC',
            'ht' => 'HT',
            'en_attente' => 'En attente',
            'created' => 'Créée',
            'sent' => 'Envoyée',
            'client' => 'Client',
            'wina' => 'Wina',
            'store' => 'Store',
            'our_team' => 'Livreur',
            'ozon' => 'Ozon',
            'autre' => 'Autre',
        ];

        $formatValue = function ($key, $val) use ($storeNames, $valueLabels) {
            if ($val === null || $val === '') {
                return '—';
            }
            if ($key === 'store_id') {
                return $storeNames->get((int) $val, "Dépôt #{$val}");
            }
            if (in_array($key, ['confirmed_by', 'created_by', 'en_traitement_by', 'cancelled_by', 'retour_by'], true) && is_numeric($val)) {
                return User::where('id', (int) $val)->value('name') ?? "Utilisateur #{$val}";
            }
            if (in_array($key, ['stock_deducted', 'needs_invoice'], true)) {
                return $val ? 'Oui' : 'Non';
            }
            if (in_array($key, ['subtotal', 'tax', 'shipping_cost', 'discount', 'total'], true) && is_numeric($val)) {
                return number_format((float) $val, 2, ',', ' ') . ' DH';
            }
            if (is_string($val) && isset($valueLabels[strtolower($val)])) {
                return $valueLabels[strtolower($val)];
            }
            if (is_array($val)) {
                return json_encode($val, JSON_UNESCAPED_UNICODE);
            }
            return (string) $val;
        };

        $events = collect();
        $itemIds = $order->items->pluck('id')->all();

        // 1. Activity Logs on Order & OrderItems
        $logs = ActivityLog::with('user')
            ->where(function ($q) use ($order, $itemIds) {
                $q->where(function ($sub) use ($order) {
                    $sub->where('subject_type', Order::class)
                        ->where('subject_id', $order->id);
                });
                if (!empty($itemIds)) {
                    $q->orWhere(function ($sub) use ($itemIds) {
                        $sub->where('subject_type', OrderItem::class)
                            ->whereIn('subject_id', $itemIds);
                    });
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $hasCreatedLog = false;

        foreach ($logs as $log) {
            if ($log->subject_type === Order::class && $log->event === 'created') {
                $hasCreatedLog = true;
            }

            $isItemLog = $log->subject_type === OrderItem::class;
            $itemName = $isItemLog ? ($itemLabels->get($log->subject_id) ?? "Article #{$log->subject_id}") : null;
            $props = is_array($log->properties) ? $log->properties : [];
            $old = $props['old'] ?? [];
            $new = $props['new'] ?? [];

            $changes = [];
            if ($log->event === 'created') {
                $summaryKeys = $isItemLog
                    ? ['product_name', 'quantity', 'price', 'store_id']
                    : ['order_number', 'status', 'payment_status', 'payment_method', 'total', 'customer_name'];
                foreach ($summaryKeys as $k) {
                    if (array_key_exists($k, $new) && $new[$k] !== null && $new[$k] !== '') {
                        $changes[] = [
                            'field' => $fieldLabels[$k] ?? ucfirst(str_replace('_', ' ', $k)),
                            'old' => null,
                            'new' => $formatValue($k, $new[$k]),
                        ];
                    }
                }
            } else {
                foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $k) {
                    if (in_array($k, ['updated_at', 'created_at', 'remember_token'], true)) {
                        continue;
                    }
                    $oldV = $old[$k] ?? null;
                    $newV = $new[$k] ?? null;
                    if ($oldV == $newV) {
                        continue;
                    }
                    $changes[] = [
                        'field' => $fieldLabels[$k] ?? ucfirst(str_replace('_', ' ', $k)),
                        'old' => $formatValue($k, $oldV),
                        'new' => $formatValue($k, $newV),
                    ];
                }
            }

            $category = match ($log->event) {
                'stock_deducted', 'stock_restored' => 'stock',
                default => 'status',
            };

            $title = match ($log->event) {
                'created' => $isItemLog ? "Article ajouté : {$itemName}" : 'Commande enregistrée',
                'updated' => $isItemLog ? "Article modifié : {$itemName}" : 'Mise à jour de la commande',
                'stock_deducted' => 'Stock déduit',
                'stock_restored' => 'Stock restauré',
                'deleted' => $isItemLog ? "Article retiré : {$itemName}" : 'Commande supprimée',
                default => ucfirst(str_replace('_', ' ', $log->event)),
            };

            [$badgeClass, $icon] = match ($log->event) {
                'created' => ['bg-success-subtle text-success border-success-subtle', 'fas fa-plus-circle'],
                'stock_deducted' => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'fas fa-box-open'],
                'stock_restored' => ['bg-info-subtle text-info border-info-subtle', 'fas fa-rotate-left'],
                'deleted' => ['bg-danger-subtle text-danger border-danger-subtle', 'fas fa-trash'],
                default => ['bg-primary-subtle text-primary border-primary-subtle', 'fas fa-pen-to-square'],
            };

            $events->push((object) [
                'category' => $category,
                'title' => $title,
                'description' => $log->description,
                'actor' => $log->user?->name ?? 'Système / Client',
                'ip' => $log->ip_address,
                'timestamp' => $log->created_at,
                'badge_class' => $badgeClass,
                'icon' => $icon,
                'changes' => $changes,
                'meta' => [],
            ]);
        }

        // Fallback creation event if no ActivityLog 'created' entry exists
        if (!$hasCreatedLog) {
            $events->push((object) [
                'category' => 'status',
                'title' => 'Commande enregistrée',
                'description' => "Création de la commande {$order->order_number}",
                'actor' => $order->user?->name ?? ($order->customer_name ?: 'Client'),
                'ip' => null,
                'timestamp' => $order->created_at,
                'badge_class' => 'bg-success-subtle text-success border-success-subtle',
                'icon' => 'fas fa-plus-circle',
                'changes' => [
                    ['field' => 'Total', 'old' => null, 'new' => number_format((float) $order->total, 2, ',', ' ') . ' DH'],
                    ['field' => 'Statut commande', 'old' => null, 'new' => $formatValue('status', $order->status)],
                ],
                'meta' => [],
            ]);
        }

        // 2. Inventory Movements linked to this order
        $movements = InventoryMovement::with(['product', 'variant', 'fromStore', 'toStore', 'creator'])
            ->whereIn('reference_type', [Order::class, 'order'])
            ->where('reference_id', $order->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        foreach ($movements as $mov) {
            $storeLabel = $mov->fromStore?->name ?? $mov->toStore?->name ?? 'Stock global';
            $prodName = $mov->product?->name ?? 'Produit';
            if ($mov->variant?->name) {
                $prodName .= ' (' . $mov->variant->name . ')';
            }

            $isOut = $mov->type === 'out' || $mov->type === 'sale' || $mov->quantity < 0;
            $qtyDisplay = ($isOut && $mov->quantity > 0) ? ('-' . $mov->quantity) : (($mov->quantity > 0 ? '+' : '') . $mov->quantity);
            $events->push((object) [
                'category' => 'stock',
                'title' => ($isOut ? 'Sortie de stock' : 'Retour en stock') . " : {$prodName}",
                'description' => $mov->reason ?: 'Mouvement de stock lié à la commande',
                'actor' => $mov->creator?->name ?? 'Système',
                'ip' => null,
                'timestamp' => $mov->created_at,
                'badge_class' => $isOut ? 'bg-warning-subtle text-warning-emphasis border-warning-subtle' : 'bg-info-subtle text-info border-info-subtle',
                'icon' => $isOut ? 'fas fa-arrow-trend-down' : 'fas fa-arrow-trend-up',
                'changes' => [],
                'meta' => array_filter([
                    'Dépôt' => $storeLabel,
                    'Quantité' => $qtyDisplay,
                    'Stock' => $mov->stock_before . ' → ' . $mov->stock_after,
                ]),
            ]);
        }

        // 3. Customer Credit / Payment Transactions linked to this order
        $transactions = CustomerTransaction::with(['createdBy', 'customer'])
            ->where('order_id', $order->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        foreach ($transactions as $tx) {
            $txTypeLabel = match ($tx->type) {
                'payment_received' => 'Encaissement / Règlement client',
                'credit_sale', 'debit' => 'Vente à crédit enregistrée',
                'refund' => 'Remboursement client',
                default => ucfirst(str_replace('_', ' ', $tx->type)),
            };

            $events->push((object) [
                'category' => 'payment',
                'title' => $txTypeLabel . ($tx->transaction_number ? " ({$tx->transaction_number})" : ''),
                'description' => $tx->notes ?: ($tx->customer?->name ? "Client : {$tx->customer->name}" : 'Transaction financière'),
                'actor' => $tx->createdBy?->name ?? 'Système',
                'ip' => null,
                'timestamp' => $tx->payment_date ?? $tx->created_at,
                'badge_class' => $tx->type === 'payment_received' ? 'bg-success-subtle text-success border-success-subtle' : 'bg-danger-subtle text-danger border-danger-subtle',
                'icon' => 'fas fa-wallet',
                'changes' => [],
                'meta' => array_filter([
                    'Montant' => number_format((float) $tx->amount, 2, ',', ' ') . ' DH',
                    'Solde' => number_format((float) $tx->balance_before, 2, ',', ' ') . ' → ' . number_format((float) $tx->balance_after, 2, ',', ' ') . ' DH',
                    'Mode' => $tx->payment_method ? $formatValue('payment_method', $tx->payment_method) : null,
                ]),
            ]);
        }

        return $events->sortByDesc(fn ($e) => $e->timestamp?->timestamp ?? 0)->values();
    }

    /**
     * Show the form for editing the specified order.
     */
    public function edit(Order $order)
    {
        $order->load([
            'items.product.images',
            'items.product.primaryImage',
            'items.product.tags',
            'items.product.variants',
            'items.product.storeStocks.store',
            'items.variant',
            'items.store',
            'editedByUser',
        ]);
        $stores = $this->activeStores();

        return view('orders.edit', compact('order', 'stores'));
    }

    /**
     * Update the specified order (including full item additions, edits, replacements, and deletions).
     */
    public function update(Request $request, Order $order)
    {
        $hasItemsSync = $request->boolean('items_sync') || $request->has('items');

        $validated = $request->validate([
            'status' => ['required', 'in:pending,en_traitement,en_demande,reserved,processing,ready,shipped,delivered,livraison_incomplete,cancelled,retour'],
            'en_traitement_reason' => [
                'required_if:status,en_traitement',
                'nullable',
                'string',
                'max:1000',
            ],
            'cancellation_reason' => [
                'required_if:status,cancelled',
                'nullable',
                'string',
                'max:1000',
            ],
            'retour_reason' => [
                'required_if:status,retour',
                'nullable',
                'string',
                'max:1000',
            ],
            'payment_status' => ['required', 'in:pending,partial,paid,failed,refunded'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_due_date' => ['nullable', 'date'],
            'tax_mode' => ['nullable', 'in:ttc,ht'],
            'invoice_request_type' => ['nullable', 'in:client,wina'],
            'customer_company' => ['nullable', 'string', 'max:255'],
            'ice' => ['nullable', 'string', 'max:50'],
            'invoice_request_status' => ['nullable', 'in:en_attente,created,sent'],
            'delivery_type' => ['nullable', 'in:store,our_team,livreur,ozon,autre'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'items_sync' => ['nullable', 'boolean'],
            'items' => $hasItemsSync ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.product_id' => ['required_with:items', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:9999'],
            'items.*.price' => ['required_with:items', 'numeric', 'min:0'],
            'item_stores' => ['nullable', 'array'],
            'item_stores.*' => ['nullable', 'exists:stores,id'],
        ], [
            'en_traitement_reason.required_if' => "La raison de mise en traitement est obligatoire lorsque le statut est En Traitement.",
            'cancellation_reason.required_if' => "La raison d'annulation est obligatoire lorsque le statut est Annulée.",
            'retour_reason.required_if' => "La raison du retour est obligatoire lorsque le statut est Retour.",
            'items.required' => 'La commande doit contenir au moins un produit.',
            'items.min' => 'La commande doit contenir au moins un produit.',
            'items.*.product_id.required_with' => 'Chaque ligne doit être associée à un produit valide.',
            'items.*.quantity.min' => 'La quantité de chaque produit doit être au moins de 1.',
            'items.*.price.min' => 'Le prix unitaire ne peut pas être négatif.',
        ]);

        $cleanCancelReasonInput = trim((string) ($validated['cancellation_reason'] ?? ''));
        if ($validated['status'] === 'cancelled' && $cleanCancelReasonInput === '') {
            return back()->withErrors([
                'cancellation_reason' => "La raison d'annulation est obligatoire lorsque le statut est Annulée.",
            ])->withInput();
        }

        $cleanEnTraitementReasonInput = trim((string) ($validated['en_traitement_reason'] ?? ''));
        if ($validated['status'] === 'en_traitement' && $cleanEnTraitementReasonInput === '') {
            return back()->withErrors([
                'en_traitement_reason' => "La raison de mise en traitement est obligatoire lorsque le statut est En Traitement.",
            ])->withInput();
        }

        $cleanRetourReasonInput = trim((string) ($validated['retour_reason'] ?? ''));
        if ($validated['status'] === 'retour' && $cleanRetourReasonInput === '') {
            return back()->withErrors([
                'retour_reason' => "La raison du retour est obligatoire lorsque le statut est Retour.",
            ])->withInput();
        }

        try {
            DB::transaction(function () use ($order, $validated, $hasItemsSync) {
                $originalStatus = $order->status;
                $prevShipping = round((float) ($order->shipping_cost ?? 0), 2);
                $prevNotes = trim((string) ($order->notes ?? ''));
                $prevPayMethod = trim((string) ($order->payment_method ?? ''));
                $prevTxId = trim((string) ($order->transaction_id ?? ''));
                $legacyStoreChanged = false;
                $itemsSyncChanged = false;

                // Legacy store-only assignment path when full items array is not submitted
                if (!$hasItemsSync && !empty($validated['item_stores']) && is_array($validated['item_stores'])) {
                    $order->loadMissing('items.product');
                    foreach ($validated['item_stores'] as $itemId => $storeId) {
                        $item = $order->items->firstWhere('id', (int) $itemId);
                        if ($item) {
                            $res = $order->reassignItemStore(
                                $item,
                                !empty($storeId) ? (int) $storeId : null,
                                Auth::id()
                            );
                            if (!empty($res['changed'])) {
                                $legacyStoreChanged = true;
                            }
                        }
                    }
                    $order->refresh();
                }

                $newDeliveryType = array_key_exists('delivery_type', $validated)
                    ? Order::normalizeDeliveryType($validated['delivery_type'])
                    : $order->delivery_type;

                $cleanCancelReason = trim((string) ($validated['cancellation_reason'] ?? ''));
                $cleanEnTraitementReason = trim((string) ($validated['en_traitement_reason'] ?? ''));
                $cleanRetourReason = trim((string) ($validated['retour_reason'] ?? ''));

                $orderUpdateData = [
                    'status' => $validated['status'],
                    'payment_status' => $validated['payment_status'],
                    'tax_mode' => $validated['tax_mode'] ?? $order->normalized_tax_mode,
                    'delivery_type' => $newDeliveryType,
                    'payment_method' => array_key_exists('payment_method', $validated) ? ($validated['payment_method'] ?? null) : $order->payment_method,
                    'transaction_id' => array_key_exists('transaction_id', $validated) ? ($validated['transaction_id'] ?? null) : $order->transaction_id,
                    'notes' => array_key_exists('notes', $validated) ? ($validated['notes'] ?? null) : $order->notes,
                ];

                if ($validated['status'] === 'en_traitement') {
                    $orderUpdateData['en_traitement_reason'] = $cleanEnTraitementReason;
                    $orderUpdateData['en_traitement_at'] = ($originalStatus !== 'en_traitement' || !$order->en_traitement_at)
                        ? now()
                        : $order->en_traitement_at;
                    $orderUpdateData['en_traitement_by'] = ($originalStatus !== 'en_traitement' || !$order->en_traitement_by)
                        ? Auth::id()
                        : $order->en_traitement_by;
                } elseif ($originalStatus === 'en_traitement') {
                    $orderUpdateData['en_traitement_reason'] = null;
                    $orderUpdateData['en_traitement_at'] = null;
                    $orderUpdateData['en_traitement_by'] = null;
                }

                if ($validated['status'] === 'cancelled') {
                    $orderUpdateData['cancellation_reason'] = $cleanCancelReason;
                    $orderUpdateData['cancelled_at'] = ($originalStatus !== 'cancelled' || !$order->cancelled_at)
                        ? now()
                        : $order->cancelled_at;
                    $orderUpdateData['cancelled_by'] = ($originalStatus !== 'cancelled' || !$order->cancelled_by)
                        ? Auth::id()
                        : $order->cancelled_by;
                } elseif ($originalStatus === 'cancelled') {
                    $orderUpdateData['cancellation_reason'] = null;
                    $orderUpdateData['cancelled_at'] = null;
                    $orderUpdateData['cancelled_by'] = null;
                }

                if ($validated['status'] === 'retour') {
                    $orderUpdateData['retour_reason'] = $cleanRetourReason;
                    $orderUpdateData['retour_at'] = ($originalStatus !== 'retour' || !$order->retour_at)
                        ? now()
                        : $order->retour_at;
                    $orderUpdateData['retour_by'] = ($originalStatus !== 'retour' || !$order->retour_by)
                        ? Auth::id()
                        : $order->retour_by;
                } elseif ($originalStatus === 'retour') {
                    $orderUpdateData['retour_reason'] = null;
                    $orderUpdateData['retour_at'] = null;
                    $orderUpdateData['retour_by'] = null;
                }

                // Restore stock BEFORE saving status='cancelled' / 'retour' (or reverting to pending / en_traitement) using original items
                $shouldRestore = $order->isDevisRequest()
                    ? !in_array(strtolower((string) $validated['status']), Order::STOCK_DEDUCTED_STATUSES, true)
                    : !in_array(strtolower((string) $validated['status']), Order::STOCK_DEDUCTED_STATUSES, true);
                if ($shouldRestore && $order->stock_deducted) {
                    $reason = match ($validated['status']) {
                        'cancelled' => "Annulation " . ($order->isDevisRequest() ? 'devis' : 'commande') . " #{$order->order_number}" . ($cleanCancelReason !== '' ? " : {$cleanCancelReason}" : ''),
                        'retour' => "Retour " . ($order->isDevisRequest() ? 'devis' : 'commande') . " #{$order->order_number}" . ($cleanRetourReason !== '' ? " : {$cleanRetourReason}" : ''),
                        default => "Retour statut " . ($order->isDevisRequest() ? 'devis' : 'commande') . " #{$order->order_number}",
                    };
                    $order->restoreStock(Auth::id(), $reason);
                }

                $order->update($orderUpdateData);

                // Synchronize added, edited, replaced, and deleted items when submitted from the edit form
                if ($hasItemsSync && $validated['status'] !== 'cancelled') {
                    $syncRes = $order->syncItemsFromPayload($validated['items'] ?? [], Auth::id());
                    $itemsSyncChanged = !empty($syncRes['items_changed']);
                    $order->refresh();
                }

                if ($newDeliveryType === 'store') {
                    $order->applyShippingCost(0.0);
                } elseif (array_key_exists('shipping_cost', $validated) && $validated['shipping_cost'] !== null) {
                    $order->applyShippingCost((float) $validated['shipping_cost']);
                }

                $hasPaidAmount = array_key_exists('paid_amount', $validated) && $validated['paid_amount'] !== null;
                $hasDueDate = array_key_exists('payment_due_date', $validated);
                $this->applyPaymentStatusToOrder(
                    $order,
                    $validated['payment_status'],
                    $hasPaidAmount ? (float) $validated['paid_amount'] : null,
                    $hasDueDate,
                    $hasDueDate && !empty($validated['payment_due_date']) ? (string) $validated['payment_due_date'] : null
                );

                // Auto-mark as paid only when newly transitioning status to delivered
                if ($validated['status'] === 'delivered' && $originalStatus !== 'delivered') {
                    $this->applyPaymentStatusToOrder($order, 'paid');
                }

                $order->syncStockState(Auth::id());

                // Mark order as edited if non-status details were modified on the edit form
                if (!$itemsSyncChanged) {
                    $detailDiffs = [];
                    if (abs(round((float) ($order->shipping_cost ?? 0), 2) - $prevShipping) >= 0.01) {
                        $detailDiffs[] = 'Frais de livraison modifiés';
                    }
                    if (trim((string) ($order->notes ?? '')) !== $prevNotes) {
                        $detailDiffs[] = 'Notes modifiées';
                    }
                    if (trim((string) ($order->payment_method ?? '')) !== $prevPayMethod || trim((string) ($order->transaction_id ?? '')) !== $prevTxId) {
                        $detailDiffs[] = 'Règlement modifié';
                    }
                    if ($legacyStoreChanged) {
                        $detailDiffs[] = 'Dépôt modifié';
                    }
                    if (!empty($detailDiffs)) {
                        $order->markAsEdited(Auth::id(), implode(' • ', $detailDiffs));
                    }
                }
            });
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()
            ->route($order->isDevisRequest() ? 'devis-requests.show' : 'orders.show', $order)
            ->with('success', $order->isDevisRequest() ? 'Demande de Devis mise à jour avec succès.' : 'Commande mise à jour avec succès.');
    }

    /**
     * Quick update the store / magasin / dépôt for a single order item.
     */
    public function updateItemStore(Request $request, Order $order, OrderItem $item)
    {
        $validated = $request->validate([
            'store_id' => ['nullable', 'exists:stores,id'],
        ]);

        try {
            $newStoreId = !empty($validated['store_id']) ? (int) $validated['store_id'] : null;
            $result = $order->reassignItemStore($item, $newStoreId, Auth::id());
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $storeStock = ($newStoreId && $item->product_id)
            ? ProductStock::where('product_id', $item->product_id)->where('store_id', $newStoreId)->first()
            : null;
        $assignedStore = $newStoreId ? Store::find($newStoreId) : null;

        $storeName = $result['store_name'] ?? 'Non assigné';
        $message = "Dépôt de « {$item->product_name} » mis à jour : {$storeName}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'item' => [
                    'id' => $item->id,
                    'store_id' => $newStoreId,
                    'store_name' => $result['store_name'] ?? null,
                    'store_badge_bg' => $assignedStore?->resolved_badge_bg_color,
                    'store_badge_text' => $assignedStore?->resolved_badge_text_color,
                    'store_badge_border' => $assignedStore?->resolved_border_color,
                    'location_code' => $storeStock?->location_code,
                    'store_quantity' => $storeStock ? (int) $storeStock->quantity : null,
                ],
                'stock_deducted' => $result['stock_deducted'],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Bulk update stores / magasins / dépôts for items on an order.
     */
    public function updateItemStores(Request $request, Order $order)
    {
        $validated = $request->validate([
            'bulk_store_id' => ['nullable', 'exists:stores,id'],
            'apply_all' => ['nullable', 'boolean'],
            'item_stores' => ['nullable', 'array'],
            'item_stores.*' => ['nullable', 'exists:stores,id'],
        ]);

        $order->loadMissing('items.product');

        try {
            DB::transaction(function () use ($request, $order, $validated) {
                if ($request->boolean('apply_all') || $request->has('bulk_store_id')) {
                    $bulkStoreId = !empty($validated['bulk_store_id']) ? (int) $validated['bulk_store_id'] : null;
                    foreach ($order->items as $item) {
                        $order->reassignItemStore($item, $bulkStoreId, Auth::id());
                    }
                } elseif (!empty($validated['item_stores']) && is_array($validated['item_stores'])) {
                    foreach ($validated['item_stores'] as $itemId => $storeId) {
                        $item = $order->items->firstWhere('id', (int) $itemId);
                        if ($item) {
                            $order->reassignItemStore(
                                $item,
                                !empty($storeId) ? (int) $storeId : null,
                                Auth::id()
                            );
                        }
                    }
                }
            });
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $message = "Provenance des articles de la commande #{$order->order_number} mise à jour avec succès.";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * Search active catalog products with variants and per-store stock levels for order item replacement.
     */
    public function searchReplacementProducts(Request $request)
    {
        $query = trim((string) $request->input('q', ''));

        $matchedIds = null;
        if ($query !== '') {
            $matchedIds = \App\Services\ProductSearchService::getSearchProductIds(
                search: $query,
                activeOnly: true
            );
        }

        $productsQuery = Product::where('status', 'active')
            ->when($query !== '', function ($q) use ($matchedIds) {
                if (empty($matchedIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('products.id', $matchedIds);
                }
            })
            ->with(['images', 'primaryImage', 'variants', 'storeStocks.store']);

        if ($query !== '' && !empty($matchedIds)) {
            $idList = implode(',', array_map('intval', $matchedIds));
            $productsQuery->orderByRaw("FIELD(products.id, {$idList})");
        } else {
            $productsQuery->orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END, name ASC');
        }

        $products = $productsQuery->limit(30)->get()->map(function (Product $product) {
            return [
                'id' => (int) $product->id,
                'name' => $product->name,
                'sku' => $product->sku ?: 'N/A',
                'price' => round((float) $product->active_price, 2),
                'cost_price' => $product->cost_price !== null ? round((float) $product->cost_price, 2) : null,
                'regular_price' => round((float) $product->price, 2),
                'sale_price' => $product->sale_price !== null ? round((float) $product->sale_price, 2) : null,
                'stock' => (int) ($product->stock ?? 0),
                'track_inventory' => (bool) ($product->track_inventory ?? true),
                'force_in_stock' => (bool) ($product->force_in_stock ?? true),
                'has_variants' => (bool) $product->has_variants && $product->variants->isNotEmpty(),
                'image' => $product->thumbnail,
                'variants' => $product->variants->map(fn ($v) => [
                    'id' => (int) $v->id,
                    'name' => $v->name,
                    'sku' => $v->sku ?: ($product->sku ?: 'N/A'),
                    'price' => round((float) $v->price, 2),
                    'cost_price' => $v->cost_price !== null ? round((float) $v->cost_price, 2) : ($product->cost_price !== null ? round((float) $product->cost_price, 2) : null),
                    'stock' => (int) ($v->stock ?? 0),
                    'image' => $v->image_url ?: $product->thumbnail,
                ])->values()->all(),
                'store_stocks' => $product->storeStocks
                    ->filter(fn ($ss) => $ss->store && $ss->store->is_active)
                    ->sortBy(fn ($ss) => $ss->store->sort_order ?? 999)
                    ->map(fn ($ss) => [
                        'store_id' => (int) $ss->store_id,
                        'store_name' => $ss->store->name,
                        'store_code' => $ss->store->code,
                        'badge_bg_color' => $ss->store->resolved_badge_bg_color,
                        'badge_text_color' => $ss->store->resolved_badge_text_color,
                        'badge_border_color' => $ss->store->resolved_border_color,
                        'quantity' => (int) $ss->quantity,
                        'location_code' => $ss->location_code,
                    ])->values()->all(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }

    /**
     * Replace an existing order item with another product/variant, store stock, quantity, and price.
     */
    public function replaceItem(Request $request, Order $order, OrderItem $item)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ], [
            'product_id.required' => 'Veuillez sélectionner un produit de remplacement.',
            'product_id.exists' => 'Le produit sélectionné est introuvable.',
            'quantity.min' => 'La quantité doit être d\'au moins 1.',
        ]);

        try {
            $result = $order->replaceItem($item, $validated, Auth::id());
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $updatedOrder = $result['order'];
        $updatedItem = $result['item'];
        $message = "Produit remplacé : {$result['old_label']} → {$result['new_label']}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'order' => [
                    'id' => $updatedOrder->id,
                    'subtotal' => (float) $updatedOrder->subtotal,
                    'tax' => (float) $updatedOrder->tax,
                    'total' => (float) $updatedOrder->total,
                    'formatted_total' => $updatedOrder->formatted_total,
                    'paid_amount' => (float) ($updatedOrder->paid_amount ?? 0),
                    'remaining_amount' => (float) ($updatedOrder->remaining_amount ?? 0),
                ],
                'item' => [
                    'id' => $updatedItem->id,
                    'product_id' => $updatedItem->product_id,
                    'variant_id' => $updatedItem->variant_id,
                    'store_id' => $updatedItem->store_id,
                    'product_name' => $updatedItem->product_name,
                    'variant_name' => $updatedItem->variant_name,
                    'product_sku' => $updatedItem->product_sku,
                    'price' => (float) $updatedItem->price,
                    'quantity' => (int) $updatedItem->quantity,
                    'subtotal' => (float) $updatedItem->subtotal,
                ],
            ]);
        }

        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    /**
     * Add a new product/variant line item to an existing Website or POS order.
     */
    public function addItem(Request $request, Order $order)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ], [
            'product_id.required' => 'Veuillez sélectionner un produit à ajouter.',
            'product_id.exists' => 'Le produit sélectionné est introuvable.',
            'quantity.min' => 'La quantité doit être d\'au moins 1.',
            'price.min' => 'Le prix unitaire ne peut pas être négatif.',
        ]);

        try {
            $result = $order->addItem($validated, Auth::id());
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $updatedOrder = $result['order'];
        $addedItem = $result['item'];
        $message = "Produit ajouté à la commande : {$result['label']}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'order' => [
                    'id' => $updatedOrder->id,
                    'subtotal' => (float) $updatedOrder->subtotal,
                    'tax' => (float) $updatedOrder->tax,
                    'total' => (float) $updatedOrder->total,
                    'formatted_total' => $updatedOrder->formatted_total,
                    'paid_amount' => (float) ($updatedOrder->paid_amount ?? 0),
                    'remaining_amount' => (float) ($updatedOrder->remaining_amount ?? 0),
                ],
                'item' => [
                    'id' => $addedItem->id,
                    'product_id' => $addedItem->product_id,
                    'variant_id' => $addedItem->variant_id,
                    'store_id' => $addedItem->store_id,
                    'product_name' => $addedItem->product_name,
                    'variant_name' => $addedItem->variant_name,
                    'product_sku' => $addedItem->product_sku,
                    'price' => (float) $addedItem->price,
                    'quantity' => (int) $addedItem->quantity,
                    'subtotal' => (float) $addedItem->subtotal,
                ],
            ]);
        }

        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    /**
     * Update an existing order item's price, quantity, variant, store, or product.
     */
    public function updateItem(Request $request, Order $order, OrderItem $item)
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'price' => ['required', 'numeric', 'min:0'],
        ], [
            'quantity.min' => 'La quantité doit être d\'au moins 1.',
            'price.min' => 'Le prix unitaire ne peut pas être négatif.',
        ]);

        if (empty($validated['product_id'])) {
            $validated['product_id'] = $item->product_id;
        }
        if (!$request->has('variant_id')) {
            $validated['variant_id'] = $item->variant_id;
        }
        if (!$request->has('store_id')) {
            $validated['store_id'] = $item->store_id;
        }

        try {
            $result = $order->replaceItem($item, $validated, Auth::id());
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $updatedOrder = $result['order'];
        $updatedItem = $result['item'];
        $message = "Article mis à jour : {$result['new_label']}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'order' => [
                    'id' => $updatedOrder->id,
                    'subtotal' => (float) $updatedOrder->subtotal,
                    'tax' => (float) $updatedOrder->tax,
                    'total' => (float) $updatedOrder->total,
                    'formatted_total' => $updatedOrder->formatted_total,
                    'paid_amount' => (float) ($updatedOrder->paid_amount ?? 0),
                    'remaining_amount' => (float) ($updatedOrder->remaining_amount ?? 0),
                ],
                'item' => [
                    'id' => $updatedItem->id,
                    'product_id' => $updatedItem->product_id,
                    'variant_id' => $updatedItem->variant_id,
                    'store_id' => $updatedItem->store_id,
                    'product_name' => $updatedItem->product_name,
                    'variant_name' => $updatedItem->variant_name,
                    'product_sku' => $updatedItem->product_sku,
                    'price' => (float) $updatedItem->price,
                    'quantity' => (int) $updatedItem->quantity,
                    'subtotal' => (float) $updatedItem->subtotal,
                ],
            ]);
        }

        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    /**
     * Remove an item from an existing Website or POS order.
     */
    public function removeItem(Request $request, Order $order, OrderItem $item)
    {
        try {
            $result = $order->removeItem($item, Auth::id());
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $updatedOrder = $result['order'];
        $message = "Produit retiré de la commande : {$result['label']}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'order' => [
                    'id' => $updatedOrder->id,
                    'subtotal' => (float) $updatedOrder->subtotal,
                    'tax' => (float) $updatedOrder->tax,
                    'total' => (float) $updatedOrder->total,
                    'formatted_total' => $updatedOrder->formatted_total,
                    'paid_amount' => (float) ($updatedOrder->paid_amount ?? 0),
                    'remaining_amount' => (float) ($updatedOrder->remaining_amount ?? 0),
                ],
            ]);
        }

        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    /**
     * Synchronize an order's payment_status, paid/remaining amounts, due date, and linked invoice.
     */
    private function applyPaymentStatusToOrder(
        Order $order,
        string $paymentStatus,
        ?float $paidAmount = null,
        bool $updateDueDate = false,
        ?string $dueDate = null
    ): void {
        $orderTotal = max(0.0, round((float) $order->total, 2));
        $order->payment_status = $paymentStatus;

        if ($paymentStatus === 'paid') {
            $order->paid_amount = $orderTotal;
            $order->remaining_amount = 0;
        } elseif ($paymentStatus === 'partial') {
            $resolvedPaid = $paidAmount !== null
                ? $paidAmount
                : round((float) ($order->paid_amount ?? 0), 2);
            $resolvedPaid = min($orderTotal, max(0.0, round($resolvedPaid, 2)));
            $order->paid_amount = $resolvedPaid;
            $order->remaining_amount = max(0.0, round($orderTotal - $resolvedPaid, 2));
            if ($updateDueDate) {
                $order->payment_due_date = $dueDate ?: null;
            }
        } else {
            $order->paid_amount = 0;
            $order->remaining_amount = 0;
        }

        $order->save();

        if ($order->invoice) {
            if ($paymentStatus === 'paid') {
                $order->invoice->update(['payment_status' => 'paid']);
            } elseif ($paymentStatus === 'partial') {
                $order->invoice->update(['payment_status' => 'partial']);
            } elseif (in_array($paymentStatus, ['pending', 'failed'], true)) {
                $order->invoice->update(['payment_status' => 'unpaid']);
            }
        }
    }

    /**
     * Quick update order delivery, payment status, TTC/HT tax mode, or delivery_type tag via AJAX.
     */
    public function quickUpdateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:pending,en_traitement,en_demande,reserved,processing,ready,shipped,delivered,livraison_incomplete,cancelled,retour'],
            'delivered_quantities' => ['nullable', 'array'],
            'delivered_quantities.*' => ['nullable', 'integer', 'min:0'],
            'en_traitement_reason' => ['nullable', 'string', 'max:1000'],
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
            'retour_reason' => ['nullable', 'string', 'max:1000'],
            'payment_status' => ['nullable', 'in:pending,partial,paid,failed,refunded'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_due_date' => ['nullable', 'date'],
            'tax_mode' => ['nullable', 'in:ttc,ht'],
            'invoice_request_type' => ['nullable', 'in:client,wina'],
            'customer_company' => ['nullable', 'string', 'max:255'],
            'ice' => ['nullable', 'string', 'max:50'],
            'invoice_request_status' => ['nullable', 'in:en_attente,created,sent'],
            'delivery_type' => ['nullable', 'in:store,our_team,livreur,ozon,autre'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $cleanCancelReason = trim((string) ($validated['cancellation_reason'] ?? ''));
        if (($validated['status'] ?? null) === 'cancelled' && $cleanCancelReason === '') {
            return response()->json([
                'success' => false,
                'message' => "Veuillez indiquer la raison d'annulation de la commande.",
                'errors' => [
                    'cancellation_reason' => ["La raison d'annulation est obligatoire."],
                ],
            ], 422);
        }

        $cleanEnTraitementReason = trim((string) ($validated['en_traitement_reason'] ?? ''));
        if (($validated['status'] ?? null) === 'en_traitement' && $cleanEnTraitementReason === '') {
            return response()->json([
                'success' => false,
                'message' => "Veuillez indiquer la raison de mise en traitement de la commande.",
                'errors' => [
                    'en_traitement_reason' => ["La raison de mise en traitement est obligatoire."],
                ],
            ], 422);
        }

        $cleanRetourReason = trim((string) ($validated['retour_reason'] ?? ''));
        if (($validated['status'] ?? null) === 'retour' && $cleanRetourReason === '') {
            return response()->json([
                'success' => false,
                'message' => "Veuillez indiquer la raison du retour de la commande.",
                'errors' => [
                    'retour_reason' => ["La raison du retour est obligatoire."],
                ],
            ], 422);
        }

        if (($validated['status'] ?? null) === 'livraison_incomplete') {
            $delivMap = $validated['delivered_quantities'] ?? [];
            $hasDeliveredItem = is_array($delivMap) && collect($delivMap)->contains(fn($q) => (int) $q > 0);
            if (!$hasDeliveredItem) {
                return response()->json([
                    'success' => false,
                    'message' => "Veuillez sélectionner au moins un produit livré.",
                    'errors' => [
                        'delivered_quantities' => ["Veuillez sélectionner au moins un produit livré."],
                    ],
                ], 422);
            }
        }

        $hasShippingCost = array_key_exists('shipping_cost', $validated) && $validated['shipping_cost'] !== null;

        if (empty($validated['status']) && empty($validated['payment_status']) && empty($validated['tax_mode']) && empty($validated['invoice_request_status']) && empty($validated['delivery_type']) && !$hasShippingCost) {
            return response()->json(['success' => false, 'message' => 'Aucun statut, régime ou type de livraison spécifié.'], 422);
        }

        $order->load('items.product');

        DB::transaction(function () use ($order, $validated, $hasShippingCost, $cleanCancelReason, $cleanEnTraitementReason, $cleanRetourReason) {
            if (isset($validated['status']) && ($validated['status'] !== $order->status || in_array($validated['status'], ['cancelled', 'en_traitement', 'retour', 'livraison_incomplete'], true))) {
                $originalStatus = $order->status;
                $newStatus = $validated['status'];

                // Restore stock BEFORE saving status='cancelled' / 'retour' (or reverting to pending / en_traitement) so InventoryMovement records the full reason & staff user
                $shouldRestore = !in_array(strtolower((string) $newStatus), Order::STOCK_DEDUCTED_STATUSES, true);
                if ($shouldRestore && $order->stock_deducted) {
                    $reason = match ($newStatus) {
                        'cancelled' => "Annulation " . ($order->isDevisRequest() ? 'devis' : 'commande') . " #{$order->order_number} : {$cleanCancelReason}",
                        'retour' => "Retour " . ($order->isDevisRequest() ? 'devis' : 'commande') . " #{$order->order_number} : {$cleanRetourReason}",
                        default => "Retour statut " . ($order->isDevisRequest() ? 'devis' : 'commande') . " #{$order->order_number}",
                    };
                    $order->restoreStock(Auth::id(), $reason);
                }

                $order->status = $newStatus;
                if ($newStatus === 'en_traitement') {
                    $order->en_traitement_reason = $cleanEnTraitementReason;
                    $order->en_traitement_at = ($originalStatus !== 'en_traitement' || !$order->en_traitement_at)
                        ? now()
                        : $order->en_traitement_at;
                    $order->en_traitement_by = ($originalStatus !== 'en_traitement' || !$order->en_traitement_by)
                        ? Auth::id()
                        : $order->en_traitement_by;
                } elseif ($originalStatus === 'en_traitement') {
                    $order->en_traitement_reason = null;
                    $order->en_traitement_at = null;
                    $order->en_traitement_by = null;
                }

                if ($newStatus === 'cancelled') {
                    $order->cancellation_reason = $cleanCancelReason;
                    $order->cancelled_at = ($originalStatus !== 'cancelled' || !$order->cancelled_at)
                        ? now()
                        : $order->cancelled_at;
                    $order->cancelled_by = ($originalStatus !== 'cancelled' || !$order->cancelled_by)
                        ? Auth::id()
                        : $order->cancelled_by;
                } elseif ($originalStatus === 'cancelled') {
                    $order->cancellation_reason = null;
                    $order->cancelled_at = null;
                    $order->cancelled_by = null;
                }

                if ($newStatus === 'retour') {
                    $order->retour_reason = $cleanRetourReason;
                    $order->retour_at = ($originalStatus !== 'retour' || !$order->retour_at)
                        ? now()
                        : $order->retour_at;
                    $order->retour_by = ($originalStatus !== 'retour' || !$order->retour_by)
                        ? Auth::id()
                        : $order->retour_by;
                } elseif ($originalStatus === 'retour') {
                    $order->retour_reason = null;
                    $order->retour_at = null;
                    $order->retour_by = null;
                }
                $order->save();

                if ($newStatus === 'delivered' && $originalStatus !== 'delivered') {
                    $order->payment_status = 'paid';
                    $order->paid_amount = $order->total;
                    $order->remaining_amount = 0;
                    $order->save();
                    if ($order->invoice) {
                        $order->invoice->update(['payment_status' => 'paid']);
                    }
                    foreach ($order->items as $item) {
                        $oldDelivered = (int) ($item->delivered_quantity ?? 0);
                        $targetQty = (int) $item->quantity;
                        if ($oldDelivered !== $targetQty) {
                            $item->delivered_quantity = $targetQty;
                            $item->save();
                            ActivityLog::log(
                                'updated',
                                $item,
                                [
                                    'old' => ['delivered_quantity' => $oldDelivered],
                                    'new' => ['delivered_quantity' => $targetQty],
                                ],
                                "Livraison complète article « {$item->clean_product_name} » (Commande #{$order->order_number}) : {$oldDelivered}/{$targetQty} → {$targetQty}/{$targetQty}"
                            );
                        }
                    }
                } elseif ($newStatus === 'livraison_incomplete' && !empty($validated['delivered_quantities']) && is_array($validated['delivered_quantities'])) {
                    foreach ($order->items as $item) {
                        $reqQty = array_key_exists((string) $item->id, $validated['delivered_quantities'])
                            ? (int) $validated['delivered_quantities'][(string) $item->id]
                            : (array_key_exists($item->id, $validated['delivered_quantities']) ? (int) $validated['delivered_quantities'][$item->id] : 0);
                        $oldDelivered = (int) ($item->delivered_quantity ?? 0);
                        $clamped = max(0, min((int) $item->quantity, $reqQty));
                        if ($oldDelivered !== $clamped) {
                            $item->delivered_quantity = $clamped;
                            $item->save();
                            ActivityLog::log(
                                'updated',
                                $item,
                                [
                                    'old' => ['delivered_quantity' => $oldDelivered],
                                    'new' => ['delivered_quantity' => $clamped],
                                ],
                                "Livraison partielle article « {$item->clean_product_name} » (Commande #{$order->order_number}) : {$oldDelivered}/{$item->quantity} → {$clamped}/{$item->quantity}"
                            );
                        }
                    }
                }

                $order->syncStockState(Auth::id());
            }

            if (isset($validated['payment_status'])) {
                $hasPaidAmount = array_key_exists('paid_amount', $validated) && $validated['paid_amount'] !== null;
                $hasDueDate = array_key_exists('payment_due_date', $validated);
                $this->applyPaymentStatusToOrder(
                    $order,
                    $validated['payment_status'],
                    $hasPaidAmount ? (float) $validated['paid_amount'] : null,
                    $hasDueDate,
                    $hasDueDate && !empty($validated['payment_due_date']) ? (string) $validated['payment_due_date'] : null
                );
            }

            if (isset($validated['tax_mode']) && ($validated['tax_mode'] !== $order->tax_mode || !empty($validated['invoice_request_type']))) {
                $order->tax_mode = $validated['tax_mode'];
                if ($validated['tax_mode'] === 'ttc') {
                    $order->needs_invoice = true;
                    if (!empty($validated['invoice_request_type'])) {
                        $order->invoice_request_type = $validated['invoice_request_type'];
                    }
                    if (!empty($validated['customer_company'])) {
                        $order->customer_company = trim((string) $validated['customer_company']);
                    }
                    if (!empty($validated['ice'])) {
                        $order->ice = trim((string) $validated['ice']);
                    }
                    if (empty($order->invoice_request_status)) {
                        $order->invoice_request_status = 'en_attente';
                    }
                } elseif ($validated['tax_mode'] === 'ht') {
                    $order->needs_invoice = false;
                    $order->invoice_request_type = null;
                    $order->invoice_request_status = null;
                }
                $order->save();
            }

            if (isset($validated['invoice_request_status']) && $validated['invoice_request_status'] !== $order->invoice_request_status) {
                $order->needs_invoice = true;
                $order->invoice_request_status = $validated['invoice_request_status'];
                $order->save();
            }

            $normalizedDeliveryType = !empty($validated['delivery_type'])
                ? Order::normalizeDeliveryType($validated['delivery_type'])
                : null;
            if ($normalizedDeliveryType !== null) {
                if ($normalizedDeliveryType !== $order->delivery_type) {
                    $order->delivery_type = $normalizedDeliveryType;
                    $order->save();
                }

                if ($normalizedDeliveryType === 'store') {
                    $order->applyShippingCost(0.0);
                } elseif ($hasShippingCost) {
                    $order->applyShippingCost((float) $validated['shipping_cost']);
                }
            } elseif ($hasShippingCost) {
                $order->applyShippingCost((float) $validated['shipping_cost']);
            }
        });

        $order->refresh();
        $order->loadMissing(['createdByUser', 'confirmedByUser', 'enTraitementByUser', 'cancelledByUser']);

        $channel = $request->input('channel');
        $statsQuery = $order->isDevisRequest() ? Order::devisRequests() : Order::regularOrders();
        if ($channel === 'pos') {
            $statsQuery->pos();
        } elseif ($channel === 'website') {
            $statsQuery->website();
        }
        if ($request->boolean('filter_edited')) {
            $statsQuery->edited();
        }
        $filterTaxMode = strtolower((string) $request->input('filter_tax_mode', ''));
        if (in_array($filterTaxMode, ['ttc', 'ht'], true)) {
            $statsQuery->where('tax_mode', $filterTaxMode);
        }
        $filterInvReqStatus = strtolower((string) $request->input('filter_invoice_request_status', ''));
        $this->applyInvoiceRequestFilter($statsQuery, $filterInvReqStatus, $request->boolean('filter_needs_invoice'));
        $filterDeliveryType = Order::normalizeDeliveryType($request->input('filter_delivery_type'));
        if ($filterDeliveryType !== null) {
            $statsQuery->where('delivery_type', $filterDeliveryType);
        }
        $filterStaffId = trim((string) $request->input('filter_staff_id', ''));
        if ($filterStaffId === 'unconfirmed' && $channel !== 'pos') {
            if ($channel === 'all') {
                $statsQuery->website()->whereNull('confirmed_by');
            } else {
                $statsQuery->whereNull('confirmed_by');
            }
        } elseif (is_numeric($filterStaffId) && (int) $filterStaffId > 0) {
            $uid = (int) $filterStaffId;
            if ($channel === 'pos') {
                $statsQuery->where('created_by', $uid);
            } elseif ($channel === 'all') {
                $statsQuery->where(function ($sq) use ($uid) {
                    $sq->where('created_by', $uid)
                        ->orWhere('confirmed_by', $uid);
                });
            } else {
                $statsQuery->where('confirmed_by', $uid);
            }
        }
        if ($request->filled('date_from')) {
            $statsQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $statsQuery->whereDate('created_at', '<=', $request->date_to);
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'pending' => (clone $statsQuery)->where('status', 'pending')->count(),
            'en_traitement' => (clone $statsQuery)->where('status', 'en_traitement')->count(),
            'en_demande' => (clone $statsQuery)->where('status', 'en_demande')->count(),
            'reserved' => (clone $statsQuery)->where('status', 'reserved')->count(),
            'processing' => (clone $statsQuery)->where('status', 'processing')->count(),
            'ready' => (clone $statsQuery)->where('status', 'ready')->count(),
            'shipped' => (clone $statsQuery)->where('status', 'shipped')->count(),
            'delivered' => (clone $statsQuery)->where('status', 'delivered')->count(),
            'livraison_incomplete' => (clone $statsQuery)->where('status', 'livraison_incomplete')->count(),
            'cancelled' => (clone $statsQuery)->where('status', 'cancelled')->count(),
            'retour' => (clone $statsQuery)->where('status', 'retour')->count(),
            'revenue' => (float) (clone $statsQuery)->whereNotIn('status', ['cancelled', 'retour'])->sum('total'),
            'total_items' => (int) DB::table('order_items')->whereIn('order_id', (clone $statsQuery)->reorder()->select('orders.id'))->sum('quantity'),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Commande #' . $order->order_number . ' mise à jour avec succès.',
            'order' => [
                'id' => $order->id,
                'status' => $order->status,
                'status_label' => match ($order->status) {
                    'delivered' => 'Livrée',
                    'livraison_incomplete' => 'Livraison incomplète',
                    'shipped' => 'Expédiée',
                    'ready' => 'Prête',
                    'processing' => 'En cours',
                    'en_demande' => 'Sur Commande',
                    'en_traitement' => 'En Traitement',
                    'reserved' => 'Réservé',
                    'pending' => 'En attente',
                    'cancelled' => 'Annulée',
                    'retour' => 'Retour',
                    default => ucfirst($order->status)
                },
                'en_traitement_reason' => $order->en_traitement_reason,
                'en_traitement_at_formatted' => $order->en_traitement_at?->format('d/m/Y à H:i'),
                'en_traitement_by_name' => $order->enTraitementByUser?->name,
                'cancellation_reason' => $order->cancellation_reason,
                'cancelled_at_formatted' => $order->cancelled_at?->format('d/m/Y à H:i'),
                'cancelled_by_name' => $order->cancelledByUser?->name,
                'retour_reason' => $order->retour_reason,
                'retour_at_formatted' => $order->retour_at?->format('d/m/Y à H:i'),
                'retour_by_name' => $order->retourByUser?->name,
                'delivered_qty' => (int) $order->items->sum('delivered_quantity'),
                'total_qty' => (int) $order->items->sum('quantity'),
                'items_delivery' => $order->items->map(fn($it) => [
                    'id' => $it->id,
                    'product_name' => $it->clean_product_name,
                    'variant_name' => $it->variant_name,
                    'image' => $it->product_image,
                    'quantity' => (int) $it->quantity,
                    'delivered_quantity' => (int) ($it->delivered_quantity ?? 0),
                    'remaining_quantity' => max(0, (int) $it->quantity - (int) ($it->delivered_quantity ?? 0)),
                ])->values(),
                'payment_status' => $order->payment_status,
                'payment_status_label' => match ($order->payment_status) {
                    'paid' => 'Payé',
                    'partial' => 'Avance',
                    'failed' => 'Échoué',
                    'refunded' => 'Remboursé',
                    default => 'En attente'
                },
                'tax_mode' => $order->normalized_tax_mode,
                'tax_mode_label' => $order->tax_mode_label,
                'needs_invoice' => (bool) $order->needs_invoice,
                'invoice_request_type' => $order->invoice_request_type,
                'invoice_request_status' => $order->invoice_request_status ?: ($order->needs_invoice ? 'en_attente' : null),
                'highlight_client_invoice' => $order->shouldHighlightClientInvoice(),
                'delivery_type' => $order->effective_delivery_type,
                'delivery_type_label' => $order->effective_delivery_type_label,
                'shipping_cost' => round((float) ($order->shipping_cost ?? 0), 2),
                'shipping_cost_formatted' => (float) ($order->shipping_cost ?? 0) > 0 ? currency($order->shipping_cost) : 'Gratuit',
                'shipping_cost_formatted_fem' => (float) ($order->shipping_cost ?? 0) > 0 ? currency($order->shipping_cost) : 'Gratuite',
                'total' => round((float) $order->total, 2),
                'total_formatted' => $order->formatted_total,
                'paid_amount' => round((float) ($order->paid_amount ?? 0), 2),
                'paid_amount_formatted' => currency($order->paid_amount ?? 0),
                'remaining_amount' => round((float) ($order->remaining_amount ?? 0), 2),
                'remaining_amount_formatted' => currency($order->remaining_amount ?? 0),
                'payment_due_date' => $order->payment_due_date?->format('Y-m-d'),
                'payment_due_date_formatted' => $order->payment_due_date?->format('d/m/Y'),
                'confirmed_by' => $order->confirmed_by,
                'confirmed_by_name' => $order->confirmedByUser?->name,
                'confirmed_at_formatted' => $order->confirmed_at?->format('d/m/Y à H:i'),
                'created_by' => $order->created_by,
                'created_by_name' => $order->createdByUser?->name,
            ],
            'stats' => [
                'total' => $stats['total'],
                'pending' => $stats['pending'],
                'en_traitement' => $stats['en_traitement'],
                'en_demande' => $stats['en_demande'],
                'reserved' => $stats['reserved'],
                'processing' => $stats['processing'],
                'ready' => $stats['ready'],
                'shipped' => $stats['shipped'],
                'delivered' => $stats['delivered'],
                'cancelled' => $stats['cancelled'],
                'revenue_formatted' => currency($stats['revenue']),
            ],
        ]);
    }

    /**
     * Determine whether the given user can view staff statistics across all team members.
     */
    protected function canViewAllStaffStats(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->hasAnyRole(['Admin', 'Super Admin', 'Manager'])) {
            return true;
        }

        $roleNames = $user->roles()
            ->pluck('name')
            ->map(static fn ($name) => strtolower(trim((string) $name)))
            ->all();

        return !empty(array_intersect($roleNames, ['admin', 'super admin', 'super_admin', 'manager']));
    }

    /**
     * Staff attribution statistics: website confirmations (first user moving off pending)
     * and POS orders created per staff member.
     */
    public function staffStats(Request $request)
    {
        $currentUser = Auth::user();
        $canViewAllStaffStats = $this->canViewAllStaffStats($currentUser);

        $datePreset = $request->input('date_preset', 'all');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($datePreset === 'today') {
            $dateFrom = now()->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($datePreset === 'yesterday') {
            $dateFrom = now()->subDay()->toDateString();
            $dateTo = now()->subDay()->toDateString();
        } elseif ($datePreset === 'last_7_days') {
            $dateFrom = now()->subDays(6)->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($datePreset === 'this_month') {
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->endOfMonth()->toDateString();
        } elseif ($datePreset === 'last_month') {
            $dateFrom = now()->subMonth()->startOfMonth()->toDateString();
            $dateTo = now()->subMonth()->endOfMonth()->toDateString();
        } elseif (!empty($dateFrom) || !empty($dateTo)) {
            $datePreset = 'custom';
        } else {
            $datePreset = 'all';
        }

        // Website orders attributed to the FIRST confirming staff member (confirmed_by)
        $webBase = Order::query()->website()->whereNotNull('confirmed_by');
        if (!$canViewAllStaffStats && $currentUser) {
            $webBase->where('confirmed_by', $currentUser->id);
        }
        if (!empty($dateFrom)) {
            $webBase->whereRaw('DATE(COALESCE(confirmed_at, updated_at, created_at)) >= ?', [$dateFrom]);
        }
        if (!empty($dateTo)) {
            $webBase->whereRaw('DATE(COALESCE(confirmed_at, updated_at, created_at)) <= ?', [$dateTo]);
        }

        $webAgg = (clone $webBase)
            ->selectRaw("
                confirmed_by as staff_id,
                SUM(CASE WHEN LOWER(status) NOT IN ('cancelled', 'annulée') THEN 1 ELSE 0 END) as web_confirmed,
                SUM(CASE WHEN LOWER(status) IN ('cancelled', 'annulée') THEN 1 ELSE 0 END) as web_cancelled,
                SUM(CASE WHEN LOWER(status) IN ('delivered', 'livrée') THEN 1 ELSE 0 END) as web_delivered,
                SUM(CASE WHEN LOWER(status) NOT IN ('cancelled', 'annulée') THEN total ELSE 0 END) as web_revenue,
                MAX(COALESCE(confirmed_at, updated_at, created_at)) as last_web_at
            ")
            ->groupBy('confirmed_by')
            ->get()
            ->keyBy('staff_id');

        // POS orders attributed to the staff member who created them (created_by)
        $posBase = Order::query()->pos()->whereNotNull('created_by');
        if (!$canViewAllStaffStats && $currentUser) {
            $posBase->where('created_by', $currentUser->id);
        }
        if (!empty($dateFrom)) {
            $posBase->whereDate('created_at', '>=', $dateFrom);
        }
        if (!empty($dateTo)) {
            $posBase->whereDate('created_at', '<=', $dateTo);
        }

        $posAgg = (clone $posBase)
            ->selectRaw("
                created_by as staff_id,
                SUM(CASE WHEN LOWER(status) NOT IN ('cancelled', 'annulée') THEN 1 ELSE 0 END) as pos_created,
                SUM(CASE WHEN LOWER(status) IN ('cancelled', 'annulée') THEN 1 ELSE 0 END) as pos_cancelled,
                SUM(CASE WHEN LOWER(status) IN ('delivered', 'livrée') THEN 1 ELSE 0 END) as pos_delivered,
                SUM(CASE WHEN LOWER(status) NOT IN ('cancelled', 'annulée') THEN total ELSE 0 END) as pos_revenue,
                MAX(created_at) as last_pos_at
            ")
            ->groupBy('created_by')
            ->get()
            ->keyBy('staff_id');

        if ($canViewAllStaffStats) {
            $activeStaffIds = $webAgg->keys()
                ->merge($posAgg->keys())
                ->unique()
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->values()
                ->all();

            $staffMembers = User::where(function ($q) use ($activeStaffIds) {
                if (!empty($activeStaffIds)) {
                    $q->whereIn('id', $activeStaffIds);
                }
                $q->orWhereHas('roles', function ($rq) {
                    $rq->whereNotIn('name', ['Customer', 'customer']);
                });
            })
                ->with('roles')
                ->orderBy('name')
                ->get();
        } else {
            $staffMembers = $currentUser
                ? User::whereKey($currentUser->id)->with('roles')->get()
                : collect();
        }

        $rows = $staffMembers->map(function ($u) use ($webAgg, $posAgg) {
            $w = $webAgg->get($u->id);
            $p = $posAgg->get($u->id);

            $webConfirmed = (int) ($w->web_confirmed ?? 0);
            $webCancelled = (int) ($w->web_cancelled ?? 0);
            $webDelivered = (int) ($w->web_delivered ?? 0);
            $webRevenue = (float) ($w->web_revenue ?? 0);

            $posCreated = (int) ($p->pos_created ?? 0);
            $posCancelled = (int) ($p->pos_cancelled ?? 0);
            $posDelivered = (int) ($p->pos_delivered ?? 0);
            $posRevenue = (float) ($p->pos_revenue ?? 0);

            $totalHandled = $webConfirmed + $posCreated;
            $totalDelivered = $webDelivered + $posDelivered;
            $totalRevenue = $webRevenue + $posRevenue;

            $lastWeb = !empty($w?->last_web_at) ? Carbon::parse($w->last_web_at) : null;
            $lastPos = !empty($p?->last_pos_at) ? Carbon::parse($p->last_pos_at) : null;
            $lastActivity = $lastWeb && $lastPos
                ? ($lastWeb->gt($lastPos) ? $lastWeb : $lastPos)
                : ($lastWeb ?? $lastPos);

            return (object) [
                'user_id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role_label' => $u->roles->pluck('name')->filter()->first() ?: 'Équipe',
                'web_confirmed' => $webConfirmed,
                'web_cancelled' => $webCancelled,
                'web_delivered' => $webDelivered,
                'web_revenue' => $webRevenue,
                'pos_created' => $posCreated,
                'pos_cancelled' => $posCancelled,
                'pos_delivered' => $posDelivered,
                'pos_revenue' => $posRevenue,
                'total_handled' => $totalHandled,
                'total_delivered' => $totalDelivered,
                'total_revenue' => $totalRevenue,
                'delivery_rate' => $totalHandled > 0 ? round(($totalDelivered / $totalHandled) * 100) : 0,
                'last_activity_at' => $lastActivity,
            ];
        })->sortByDesc(fn ($r) => [$r->total_handled, $r->total_revenue])->values();

        $pendingUnconfirmedQuery = Order::query()->website()->whereNull('confirmed_by')->where('status', 'pending');
        if (!empty($dateFrom)) {
            $pendingUnconfirmedQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if (!empty($dateTo)) {
            $pendingUnconfirmedQuery->whereDate('created_at', '<=', $dateTo);
        }

        $summary = [
            'total_web_confirmed' => $rows->sum('web_confirmed'),
            'total_web_cancelled' => $rows->sum('web_cancelled'),
            'total_pos_created' => $rows->sum('pos_created'),
            'total_handled' => $rows->sum('total_handled'),
            'total_revenue' => $rows->sum('total_revenue'),
            'pending_unconfirmed_count' => $pendingUnconfirmedQuery->count(),
            'active_staff_count' => $rows->where('total_handled', '>', 0)->count(),
        ];

        return view('orders.staff_stats', compact(
            'rows',
            'summary',
            'datePreset',
            'dateFrom',
            'dateTo',
            'canViewAllStaffStats'
        ));
    }

    /**
     * Remove the specified order.
     */
    public function destroy(Order $order)
    {
        if (!in_array($order->status, ['pending', 'cancelled'])) {
            return back()->with('error', 'Only pending or cancelled orders can be deleted.');
        }

        DB::beginTransaction();
        try {
            if ($order->stock_deducted) {
                $order->restoreStock(Auth::id(), "Suppression commande #{$order->order_number}");
            }

            $wasDevis = $order->isDevisRequest();
            $order->deleted_by = Auth::id();
            $order->saveQuietly();
            $order->delete();
            DB::commit();

            return redirect()
                ->route($wasDevis ? 'devis-requests.index' : 'orders.index')
                ->with('success', $wasDevis ? 'Demande de Devis supprimée avec succès.' : 'Order deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete order: ' . $e->getMessage());
        }
    }

    /**
     * Admin-only: Display soft-deleted orders in the trash.
     */
    public function trash(Request $request)
    {
        $query = Order::onlyTrashed()
            ->with(['deletedByUser', 'items.product', 'user']);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('channel') && $request->input('channel') !== 'all') {
            $channel = $request->input('channel');
            if ($channel === 'devis') {
                $query->where('is_devis', true);
            } elseif ($channel === 'pos') {
                $query->where('is_devis', false)->whereNotNull('created_by');
            } elseif ($channel === 'website') {
                $query->where('is_devis', false)->whereNull('created_by');
            }
        }

        $orders = $query->latest('deleted_at')->paginate(20)->withQueryString();
        $trashedCount = Order::onlyTrashed()->count();
        $trashedValue = Order::onlyTrashed()->sum('total');

        return view('orders.trash', compact('orders', 'trashedCount', 'trashedValue'));
    }

    /**
     * Admin-only: Restore a soft-deleted order back to active orders.
     */
    public function restore(int $id)
    {
        $order = Order::onlyTrashed()->findOrFail($id);

        DB::beginTransaction();
        try {
            $order->deleted_by = null;
            $order->restore();
            $order->syncStockState(Auth::id(), "Restauration depuis corbeille #{$order->order_number}");
            DB::commit();

            return redirect()
                ->route('orders.trash')
                ->with('success', "Commande #{$order->order_number} restaurée avec succès.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Échec de la restauration : ' . $e->getMessage());
        }
    }

    /**
     * Admin-only: Permanently delete a soft-deleted order from the database.
     */
    public function forceDelete(int $id)
    {
        $order = Order::onlyTrashed()->findOrFail($id);

        DB::beginTransaction();
        try {
            if ($order->stock_deducted) {
                $order->restoreStock(Auth::id(), "Suppression définitive commande #{$order->order_number}");
            }

            $orderNumber = $order->order_number;
            $order->forceDelete();
            DB::commit();

            return redirect()
                ->route('orders.trash')
                ->with('success', "Commande #{$orderNumber} supprimée définitivement.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Échec de la suppression définitive : ' . $e->getMessage());
        }
    }
}
