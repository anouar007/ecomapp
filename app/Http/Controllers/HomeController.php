<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /**
     * Categories shown as tabs in the "new arrivals" block, in display order.
     */
    private const ARRIVAL_TABS = ['camera', 'objectifs', 'son', 'stabilisateurs'];

    /**
     * Categories shown as tiles on the home page, in display order.
     */
    private const HOME_CATEGORIES = ['camera', 'objectifs', 'lumieres-materiel-de-studio', 'son', 'stabilisateurs', 'trepieds'];

    /**
     * Categories presented with a panel and their highest-priced products.
     * Texts are translation keys.
     */
    private const FEATURES = [
        'podcast' => [
            'slug'  => 'materiel-de-podcast',
            'title' => 'Set up your podcast studio',
            'text'  => 'Microphones, mixers and video switchers to record and stream.',
            'image' => null,
        ],
        'lighting' => [
            'slug'  => 'lumieres-materiel-de-studio',
            'title' => 'Light your set',
            'text'  => 'Flashes, LED lights and softboxes, for the studio and on location.',
            'image' => 'images/slides/studio-crew.jpg',
        ],
    ];

    /**
     * Categories of the "complete your kit" block, with their Font Awesome icon.
     */
    private const KIT_CATEGORIES = [
        'batterie-chargeur'       => 'fa-battery-full',
        'carte-memoire-lecteur'   => 'fa-sd-card',
        'filtres-nd-cpl-polarise' => 'fa-circle-half-stroke',
        'sacs-de-camera'          => 'fa-briefcase',
        'accessoires-insta360'    => 'fa-video',
        'accessoires'             => 'fa-screwdriver-wrench',
    ];

    /**
     * Products to put in the hero slider, by order of preference.
     *
     * The first three that are active and in stock are shown. Texts are translation
     * keys: they are translated in the view, because this data is cached for all locales.
     */
    private const HERO_PRODUCTS = [
        [
            'match'  => 'FX3A',
            'name'   => 'Sony FX3A',
            'tag'    => 'New in stock',
            'title'  => 'Sony FX3A, full-frame cinema camera',
            'points' => ['Compact body, ready for a cage or gimbal', 'Invoice and 2-year manufacturer warranty', 'Try it at the Casablanca showroom'],
            'image'  => 'images/slides/sony-fx3.jpg',
        ],
        [
            'match'  => 'Canon EOS R3',
            'name'   => 'Canon EOS R3',
            'tag'    => 'Full-frame hybrid',
            'title'  => 'Canon EOS R3, fast in the field',
            'points' => ['24 MP stacked sensor', 'Bursts up to 30 frames per second', 'Invoice and 2-year manufacturer warranty'],
            'image'  => 'images/slides/canon-eos.jpg',
        ],
        [
            'match'  => 'Nikon ZR',
            'name'   => 'Nikon ZR',
            'tag'    => 'Cinema camera',
            'title'  => 'Nikon ZR, a compact cinema camera',
            'points' => ['Full-frame sensor, Nikon Z mount', 'Invoice and 2-year manufacturer warranty', 'Try it at the Casablanca showroom'],
            'image'  => 'images/slides/nikon-zr.jpg',
        ],
    ];

    /**
     * Show the application home page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $data = Cache::remember('frontend_home_data', 1800, fn () => $this->homeData());

        // A cache entry written by the previous home page has a different shape.
        if (!isset($data['heroSlides'], $data['homeCategories'], $data['newArrivals'], $data['features'], $data['kitCategories']) || !is_array($data['heroSlides'])) {
            $data = $this->homeData();
            Cache::put('frontend_home_data', $data, 1800);
        }

        return view('frontend.home', $data);
    }

    /**
     * Build the cacheable data of the home page.
     */
    private function homeData(): array
    {
        $categories = Category::where('status', 'active')
            ->where('slug', '!=', 'general')
            ->withCount(['products' => fn ($q) => $q->where('status', 'active')])
            ->withMin(['products as lowest_price' => fn ($q) => $q->where('status', 'active')->where('stock', '>', 0)->where('price', '>', 0)], 'price')
            ->orderBy('sort_order')
            ->get()
            ->keyBy('slug');

        $homeCategories = collect(self::HOME_CATEGORIES)
            ->map(fn ($slug) => $categories->get($slug))
            ->filter()
            ->merge($categories->except(self::HOME_CATEGORIES)->values())
            ->take(6)
            ->values();

        $newArrivals = collect(self::ARRIVAL_TABS)
            ->map(fn ($slug) => $categories->get($slug))
            ->filter()
            ->map(fn ($category) => [
                'category' => $category,
                'products' => $this->sellableProducts()
                    ->where('category_id', $category->id)
                    ->latest()
                    ->orderByDesc('price')
                    ->take(5)
                    ->get(),
            ])
            ->filter(fn ($tab) => $tab['products']->isNotEmpty())
            ->values()
            ->all();

        $features = collect(self::FEATURES)
            ->filter(fn ($feature) => $categories->has($feature['slug']))
            ->map(fn ($feature) => $feature + [
                'category' => $categories->get($feature['slug']),
                'products' => $this->sellableProducts()
                    ->where('category_id', $categories->get($feature['slug'])->id)
                    ->orderByDesc('price')
                    ->take(3)
                    ->get(),
            ])
            ->filter(fn ($feature) => $feature['products']->count() >= 3)
            ->all();

        $kitCategories = collect(self::KIT_CATEGORIES)
            ->map(fn ($icon, $slug) => ['icon' => $icon, 'category' => $categories->get($slug)])
            ->filter(fn ($item) => $item['category']?->lowest_price > 0)
            ->values()
            ->all();

        return [
            'features' => $features,
            'kitCategories' => $kitCategories,
            'heroSlides' => $this->heroSlides(),
            'homeCategories' => $homeCategories,
            'newArrivals' => $newArrivals,
        ];
    }

    /**
     * Three products for the hero slider: the curated ones that can be bought
     * now, completed with the highest-priced products in stock.
     */
    private function heroSlides(): array
    {
        $slides = [];

        foreach (self::HERO_PRODUCTS as $slide) {
            $product = $this->sellableProducts()
                ->where('name', 'like', '%' . $slide['match'] . '%')
                ->orderByDesc('price')
                ->first();

            if ($product) {
                $slides[] = $slide + ['product' => $product];
            }
        }

        if (count($slides) < 3) {
            $extra = $this->sellableProducts()
                ->whereNotIn('id', array_map(fn ($slide) => $slide['product']->id, $slides))
                ->orderByDesc('price')
                ->where('name', 'not like', '%Sony FX6%')
                ->take(3 - count($slides))
                ->get();

            foreach ($extra as $product) {
                $slides[] = [
                    'name'    => $product->name,
                    'tag'     => $product->productCategory?->short_name,
                    'title'   => $product->name,
                    'points'  => ['Invoice and 2-year manufacturer warranty', 'Delivery in 24 to 48 h across Morocco', 'Try it at the Casablanca showroom'],
                    'image'   => null,
                    'product' => $product,
                ];
            }
        }

        return $slides;
    }

    /**
     * Active products that are in stock and have a price.
     */
    private function sellableProducts()
    {
        return Product::where('status', 'active')
            ->where('stock', '>', 0)
            ->where('price', '>', 0)
            ->with(['productCategory', 'primaryImage', 'images']);
    }

    /**
     * Display the About page.
     */
    public function about()
    {
        return view('frontend.about');
    }

    /**
     * Display the Contact page.
     */
    public function contact()
    {
        return view('frontend.contact');
    }

    /**
     * Process contact form submission.
     */
    public function sendContact(Request $request)
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:120',
            'email'   => 'required|email|max:150',
            'phone'   => 'nullable|string|max:30',
            'subject' => 'nullable|string|max:150',
            'message' => 'required|string|max:2500',
        ]);

        \App\Models\ContactMessage::create($validated);

        return redirect()->route('contact')->with('success', __('Thank you! Your message has been sent to our team. We will reply as soon as possible.'));
    }
}
