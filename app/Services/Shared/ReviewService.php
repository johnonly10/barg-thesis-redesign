<?php

namespace App\Services\Shared;

use App\Models\Facility;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Reviews are only accepted from customers who picked up the product or finished a stay at the facility.
 */
class ReviewService
{
    public function canReview(?User $user, Model $subject): bool
    {
        return match (true) {
            ! $user => false,
            $subject instanceof Product => $user->orders()->where('status', 'pickedup')
                ->whereRelation('orderItems', 'product_id', $subject->id)->exists(),
            $subject instanceof Facility => $user->payments()->where('status', 'completed')
                ->whereRelation('availability', 'facility_id', $subject->id)->exists(),
            default => false,
        };
    }

    /** A customer has one review per product or facility; sending it again changes it. */
    public function save(User $user, Model $subject, array $data): Review
    {
        $review = Review::firstOrNew([
            'user_id' => $user->id,
            'reviewable_type' => $subject->getMorphClass(),
            'reviewable_id' => $subject->getKey(),
        ]);

        $review->reviewable()->associate($subject);
        $review->fill(['user_id' => $user->id, 'rating' => $data['rating'], 'comment' => $data['comment'] ?? null])->save();

        return $review;
    }

    /** Data of the review section of a page. */
    public function forPage(Model $subject, ?User $user): array
    {
        $counts = $subject->reviews()->groupBy('rating')->selectRaw('rating, COUNT(*) as total')->pluck('total', 'rating');
        $total = $counts->sum();

        return [
            'total' => $total,
            'average' => $total ? round($counts->map(fn ($count, $rating) => $count * $rating)->sum() / $total, 1) : null,
            'counts' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($rating) => [$rating => (int) ($counts[$rating] ?? 0)]),
            'latest' => $subject->reviews()->with('user:id,name')->latest('updated_at')->take(10)->get(),
            'canReview' => $this->canReview($user, $subject),
            'own' => $user ? Review::where('user_id', $user->id)->whereMorphedTo('reviewable', $subject)->first() : null,
        ];
    }

    /** Good reviews with a text, for the homepage. */
    public function testimonials(int $limit = 6): Collection
    {
        return Review::visible()->with('user:id,name', 'reviewable')->where('rating', '>=', 4)
            ->whereNotNull('comment')->latest('updated_at')->take($limit)->get()
            ->filter(fn (Review $review) => $review->reviewable && ! $review->reviewable->archived)->values();
    }
}
