<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Product;
use App\Services\Shared\PromotionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SearchController extends Controller
{
    /**
     * Suggestions for the search box of the storefront.
     */
    public function __invoke(Request $request, PromotionService $promotions)
    {
        $term = $request->input('query');

        if (empty($term)) {
            return response()->json(['products' => [], 'facilities' => []]);
        }

        return response()->json([
            'products' => $this->matching(Product::with('attributeValues'), ['name', 'short_description'], $term)
                ->map(fn (Product $product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'image' => $product->image,
                    'short_description' => $product->short_description,
                    'price' => $promotions->salePrice($product, (float) ($product->attributeValues->first()->price ?? $product->price)),
                ]),
            'facilities' => $this->matching(Facility::query(), ['name', 'description'], $term)
                ->map->only(['id', 'name', 'slug', 'image', 'description']),
        ]);
    }

    private function matching(Builder $query, array $columns, string $term): Collection
    {
        return $query->whereAny($columns, 'LIKE', "%{$term}%")
            ->where('archived', false)
            ->take(5)
            ->get();
    }
}
