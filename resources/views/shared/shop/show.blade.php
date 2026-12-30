@extends('layouts.guest')

@section('title', $product->name)
@section('description', $product->short_description ?: "$product->name from the BaRG Unit")

@section('content')
    @php
        $photos = collect([$product->image, ...explode(',', $product->images ?? '')])
            ->map(fn ($image) => trim($image))->filter();
        $options = $product->attributeValues->filter->productAttribute->groupBy('product_attribute_id');
        $share = urlencode(request()->url());
        $shareText = urlencode('Check out this product: ' . $product->name);
        $sold = (int) $product->sold_count;
    @endphp

    <x-header :title="last($breadcrumbs)['label']" :breadcrumbs="$breadcrumbs" compact />

    <main class="container page-section">
        <x-flash />

        <div class="product">
            <div class="product__main">
                <x-gallery :images="$photos->map(fn ($photo) => App\Services\Shared\PhotoCopyService::url('uploads/products', $photo))" :originals="$photos->map(fn ($photo) => asset('uploads/products/' . $photo))" :name="$product->name" />

                <section class="wg-box product__description">
                    <h2>Product Description</h2>
                    <div>@include('shared.shop.partials.description', ['description' => $product->description])</div>
                </section>

                <section class="wg-box product__specs">
                    <h2>Specifications</h2>
                    <dl class="detail-list">
                        <div><dt>Category</dt><dd>{{ $product->category->name }}</dd></div>
                        @foreach ($options as $values)
                            <div><dt>{{ $values->first()->productAttribute->name }}</dt><dd>{{ $values->pluck('value')->join(', ') }}</dd></div>
                        @endforeach
                        <div><dt>Stock</dt><dd>{{ $product->availableStock() }} available</dd></div>
                        <div><dt>Product No.</dt><dd>{{ $product->id }}</dd></div>
                    </dl>
                </section>

                <x-reviews :reviews="$reviews" :action="route('reviews.product', $product)" verified="Verified buyer" />
            </div>

            <div class="wg-box action-panel product__buy">
                <div>
                    <div class="product__top">
                        <a href="{{ route('shop.index', ['categories' => $product->category->id]) }}">{{ $product->category->name }}</a>
                        <x-wishlist-button :product="$product" />
                    </div>
                    <h2 class="product__name">{{ $product->name }}</h2>
                    <p class="item-card__proof">
                        @if ($reviews['total'])
                            <a href="#reviews"><x-rating :value="$reviews['average']" :count="$reviews['total']" /></a>
                        @endif
                        @if ($sold > 0)
                            <span>{{ number_format($sold) }} sold</span>
                        @endif
                    </p>
                </div>

                @include('shared.shop.partials.buy-box')

                <div class="product__share">
                    <span>Share this product:</span>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $share }}&quote={{ $shareText }}" class="icon-button"
                        target="_blank" rel="noopener" aria-label="Share on Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://www.instagram.com/?url={{ $share }}" class="icon-button" target="_blank" rel="noopener"
                        aria-label="Share on Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="https://twitter.com/intent/tweet?url={{ $share }}&text={{ $shareText }}&hashtags=Shop" class="icon-button"
                        target="_blank" rel="noopener" aria-label="Share on X"><i class="fab fa-twitter"></i></a>
                    <button type="button" class="icon-button" data-copy="{{ request()->url() }}" aria-label="Copy link"><i class="fas fa-link"></i></button>
                </div>
            </div>
        </div>

        @foreach (['Often Ordered Together' => $together, 'You May Also Like' => $rproducts, 'Recently Viewed' => $recent] as $title => $products)
            @if ($products->isNotEmpty())
                <section class="product__related">
                    <h2 class="section-title">{{ $title }}</h2>
                    <div class="item-row" tabindex="0" role="group" aria-label="{{ $title }}">
                        @foreach ($products as $other)
                            <x-product-card :product="$other" />
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    {{-- Order button of small screens while the real one is out of view. --}}
    <div class="sticky-action" data-sticky-action=".buy-box__actions" hidden>
        <x-price :product="$product" />
        <button type="button" class="btn btn-primary">Add to Cart</button>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/shared/shop/show.css')
@endpush

@push('scripts')
    @pageData([
        'incompleteProfile' => session('incomplete_profile') ? (string) session('message') : null,
        'profileUrl' => route('user.profile'),
    ])
    @vite('resources/js/pages/shared/shop/show.js')
@endpush
