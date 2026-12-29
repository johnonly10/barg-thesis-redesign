<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Shared\CatalogService;
use App\Services\Shared\EventRecorder;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request, CatalogService $catalog)
    {
        return view('user.wishlist', [
            'products' => $request->user()->wishlist()->forCards()->notArchived()->paginate(12),
            'suggestions' => $catalog->suggestions($request->user(), 4),
        ]);
    }

    public function toggle(Request $request, Product $product, EventRecorder $events)
    {
        $saved = $request->user()->wishlist()->toggle($product->id)['attached'] !== [];

        if ($saved) {
            $events->record('wishlist_add', $product);
        }

        return response()->json(['saved' => $saved, 'count' => $request->user()->wishlist()->count()]);
    }
}
