<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Promotion;
use App\Models\Slide;
use App\Services\Shared\CatalogService;
use App\Services\Shared\EventRecorder;
use App\Services\Shared\FacilityCatalogService;
use App\Services\Shared\ReviewService;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index(CatalogService $catalog, FacilityCatalogService $facilities, ReviewService $reviews, EventRecorder $events)
    {
        $events->record('home_view');
        $places = $facilities->find(['sort' => 'popular']);

        return view('shared.home', [
            'slides' => Slide::where('status', 1)->take(3)->get(),
            'categories' => Category::with('products')->whereNotNull('parent_id')->take(3)->get(),
            'departments' => Category::with('children:id,parent_id')->whereNull('parent_id')->orderBy('name')->get(),
            'promotions' => Promotion::running()->where('is_featured', true)->with('products')
                ->orderByRaw('ends_at IS NULL')->orderBy('ends_at')->take(2)->get(),
            'fproducts' => $catalog->featured(),
            'bestSellers' => $catalog->bestSellers(),
            'newest' => $catalog->newest(4),
            'suggestions' => $catalog->suggestions(Auth::user(), 8),
            'places' => $places,
            'facilities' => $places->take(6),
            'testimonials' => $reviews->testimonials(),
        ]);
    }
}
