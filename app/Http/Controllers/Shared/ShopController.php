<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Shared\CatalogService;
use App\Services\Shared\EventRecorder;
use App\Services\Shared\PromotionService;
use App\Services\Shared\ReviewService;
use App\Services\Shared\ShopService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShopController extends Controller
{
    /** Cheapest first: the default order once a price range is selected. */
    private const ORDER_PRICE_ASC = 3;

    public function __construct(private EventRecorder $events) {}

    public function index(Request $request, ShopService $shop, PromotionService $promotions, CatalogService $catalog)
    {
        // A list in the address, such as search[]=, counts as nothing.
        $text = fn (string $key) => is_string($value = $request->query($key)) ? trim($value) : '';
        $order = $text('order') ?: -1;
        $f_categories = $text('categories');
        $sex = $text('sex');
        $priceRange = $text('priceRange');
        $search = $text('search');

        if ($priceRange !== '' && $order == -1) {
            $order = self::ORDER_PRICE_ASC;
        }

        $only = array_values(array_intersect(['stock', 'sale'], array_filter((array) $request->query('only', []), 'is_string')));
        $products = $shop->paginateProducts($order, $f_categories, $sex, $priceRange, $search, $only);
        $this->recordChoices($request, $search, $products->total());

        if ($request->ajax()) {
            return response()->json([
                'products' => view('shared.shop.partials.product-list', compact('products'))->render(),
                'pagination' => view('admin.products.partials.pagination', compact('products'))->render(),
            ]);
        }

        return view('shared.shop.index', compact('products', 'order', 'f_categories', 'sex', 'priceRange', 'search', 'only') + [
            'categories' => $shop->categories(),
            'hasSale' => $promotions->running('sale')->isNotEmpty(),
            'recent' => $catalog->recentlyViewed(),
        ]);
    }

    /** Product in a dialog, opened from a list. */
    public function quickView($product_slug)
    {
        $product = $this->product($product_slug);
        $this->events->record('product_view', $product, ['view' => 'quick']);

        return view('shared.shop.partials.quick-view', compact('product'));
    }

    public function show($product_slug, CatalogService $catalog, ReviewService $reviews)
    {
        $product = $this->product($product_slug);
        $this->events->record('product_view', $product);
        $catalog->rememberViewed($product);

        return view('shared.shop.show', [
            'product' => $product,
            'reviews' => $reviews->forPage($product, Auth::user()),
            'together' => $catalog->boughtTogether($product),
            'rproducts' => $catalog->related($product),
            'recent' => $catalog->recentlyViewed($product),
        ]);
    }

    private function product(string $slug): Product
    {
        return Product::forCards()->with('attributeValues.productAttribute')->where('slug', $slug)->firstOrFail();
    }

    /** Pages of the same result are not counted again. */
    private function recordChoices(Request $request, string $search, int $results): void
    {
        if ($request->integer('page', 1) > 1) {
            return;
        }

        if ($search !== '') {
            $this->events->record('search', details: ['search_term' => mb_substr($search, 0, 80), 'results' => $results]);
        }

        $filters = array_filter($request->only(['categories', 'priceRange', 'only']));

        if ($filters) {
            $this->events->record('filter', details: $filters);
        }
    }
}
