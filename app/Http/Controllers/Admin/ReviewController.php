<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;

class ReviewController extends Controller
{
    public function index()
    {
        return view('admin.reviews.index', [
            'reviews' => Review::with('user', 'reviewable')->latest('updated_at')->paginate(20),
        ]);
    }

    /** Hide an improper review from the site, or show it again. */
    public function toggle(Review $review)
    {
        $review->update(['is_visible' => ! $review->is_visible]);

        return back()->with('status', $review->is_visible ? 'Review is shown on the site' : 'Review is hidden from the site');
    }
}
