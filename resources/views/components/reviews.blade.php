{{-- Reviews of a product or facility, with the form for customers who bought or used it. Data: ReviewService::forPage(). --}}
@props(['reviews', 'action', 'verified'])

<section class="wg-box reviews" id="reviews">
    <h2>Customer Reviews</h2>

    @if ($reviews['total'])
        <div class="reviews__summary">
            <div class="reviews__average">
                <strong>{{ number_format($reviews['average'], 1) }}</strong>
                <x-rating :value="$reviews['average']" />
                <span>{{ $reviews['total'] }} {{ Str::plural('review', $reviews['total']) }}</span>
            </div>
            <dl class="reviews__bars">
                @foreach ($reviews['counts'] as $stars => $count)
                    <div>
                        <dt>{{ $stars }} {{ Str::plural('star', $stars) }}</dt>
                        <dd><meter min="0" max="{{ $reviews['total'] }}" value="{{ $count }}">{{ $count }}</meter> {{ $count }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <ul class="reviews__list">
            @foreach ($reviews['latest'] as $review)
                <li>
                    <p class="reviews__author">
                        <strong>{{ $review->authorName() }}</strong>
                        <span class="badge bg-success"><i class="fa-solid fa-check" aria-hidden="true"></i> {{ $verified }}</span>
                        <time datetime="{{ $review->updated_at->toDateString() }}">{{ $review->updated_at->format('M j, Y') }}</time>
                    </p>
                    <x-rating :value="$review->rating" />
                    @if ($review->comment)
                        <p>{{ $review->comment }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <p>There are no reviews yet.</p>
    @endif

    @if ($reviews['canReview'])
        <form action="{{ $action }}" method="POST" class="reviews__form">
            @csrf
            <h3>{{ $reviews['own'] ? 'Change Your Review' : 'Write a Review' }}</h3>
            <fieldset class="star-input">
                <legend>Your rating</legend>
                @foreach ([5, 4, 3, 2, 1] as $stars)
                    <input type="radio" name="rating" value="{{ $stars }}" id="rating{{ $stars }}" required
                        @checked((int) old('rating', $reviews['own']?->rating) === $stars)>
                    <label for="rating{{ $stars }}"><span class="visually-hidden">{{ $stars }} {{ Str::plural('star', $stars) }}</span></label>
                @endforeach
            </fieldset>
            @error('rating')<p class="error-message" role="alert">{{ $message }}</p>@enderror
            <div class="field-group">
                <label class="form-label" for="reviewComment">Your experience (optional)</label>
                <textarea class="form-control" id="reviewComment" name="comment" rows="3" maxlength="1000">{{ old('comment', $reviews['own']?->comment) }}</textarea>
                @error('comment')<p class="error-message" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn btn-primary">{{ $reviews['own'] ? 'Update Review' : 'Send Review' }}</button>
        </form>
    @endif
</section>
