<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shared\StoreReviewRequest;
use App\Models\Facility;
use App\Models\Product;
use App\Services\Shared\ReviewService;
use Illuminate\Database\Eloquent\Model;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    public function product(StoreReviewRequest $request, Product $product)
    {
        return $this->save($request, $product);
    }

    public function facility(StoreReviewRequest $request, Facility $facility)
    {
        return $this->save($request, $facility);
    }

    private function save(StoreReviewRequest $request, Model $subject)
    {
        abort_unless($this->reviews->canReview($request->user(), $subject), 403, 'You can write a review after your order was picked up or your reservation was completed.');

        $this->reviews->save($request->user(), $subject, $request->validated());

        return back()->withFragment('reviews')->with('success', 'Thank you! Your review was saved.');
    }
}
