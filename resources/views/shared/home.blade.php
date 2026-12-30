@extends('layouts.guest')

@section('title', 'Home')
@section('description', 'Shop CvSU uniforms, souvenirs and campus supplies, and reserve campus facilities with the Business and Resource Generation Unit of Cavite State University.')

@php
    // One section with tabs, so that visitors choose from one list instead of three.
    $lists = array_filter([
        'Best Sellers' => $bestSellers,
        'Featured' => $fproducts,
        'New Arrivals' => $newest,
    ], fn ($products) => $products->isNotEmpty());
    $reasons = [
        'Official CvSU goods' => 'Sold by the BaRG Unit itself.',
        'Pay when you pick up' => 'No online payment is needed.',
        'Pick up on campus' => 'Monday to Thursday, Indang.',
        'Reserve a place online' => 'Follow every step in your account.',
    ];
@endphp

@section('content')
    @include('shared.home.hero')

    <main>
        <dl class="container reasons" aria-label="Why shop with BaRG">
            @foreach ($reasons as $title => $text)
                <div><dt>{{ $title }}</dt><dd>{{ $text }}</dd></div>
            @endforeach
        </dl>

        @if (session()->hasAny(['success', 'error', 'warning', 'info', 'status']))
            <div class="container pt-4"><x-flash /></div>
        @endif

        @if ($promotions->isNotEmpty())
            <section class="container home-section" aria-label="Promotions">
                <div class="promo-list">
                    @foreach ($promotions as $promotion)
                        <x-promo-banner :promotion="$promotion" />
                    @endforeach
                </div>
            </section>
        @endif

        <section class="container home-section">
            <x-section-heading title="Shop by Category" :link="route('shop.index')" link-text="Browse the Shop" />
            <div class="category-grid">
                @foreach ($categories as $category)
                    @php($image = $category->image ? $category->imageUrl() : ($category->products->first()?->image ? $category->products->first()->photoUrl() : null))
                    <a href="{{ route('shop.index', ['categories' => $category->id]) }}" class="category-card">
                        @if ($image)
                            <img src="{{ $image }}" alt="" width="640" height="480" loading="lazy" decoding="async">
                        @endif
                        <strong>{{ $category->name }}</strong>
                    </a>
                @endforeach
            </div>
        </section>

        @if ($lists)
            <section class="container home-section">
                <x-section-heading title="Popular on Campus" text="Uniforms, souvenirs and supplies from the BaRG Unit." :link="route('shop.index')" link-text="View All Products" />
                <ul class="nav pill-tabs" role="tablist">
                    @foreach (array_keys($lists) as $title)
                        <li role="presentation">
                            <button type="button" @class(['chip', 'active' => $loop->first]) id="tab{{ $loop->index }}" data-bs-toggle="pill"
                                data-bs-target="#list{{ $loop->index }}" role="tab" aria-controls="list{{ $loop->index }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $title }}</button>
                        </li>
                    @endforeach
                </ul>
                <div class="tab-content">
                    @foreach ($lists as $products)
                        <div @class(['tab-pane fade', 'show active' => $loop->first]) id="list{{ $loop->index }}" role="tabpanel"
                            aria-labelledby="tab{{ $loop->index }}">
                            <div class="item-grid">
                                @foreach ($products as $product)
                                    <x-product-card :product="$product" />
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($facilities->isNotEmpty())
            <section class="container home-section" id="facilities">
                <x-section-heading title="Campus Facilities" text="Places to stay, meet and celebrate on campus." :link="route('user.facilities.index')" link-text="View All Facilities" />
                <div class="item-grid item-grid--slider facility-grid">
                    @foreach ($facilities as $facility)
                        <x-facility-card :facility="$facility" compact />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($suggestions->isNotEmpty())
            <section class="container home-section">
                <x-section-heading title="Picked for You" text="Based on what you viewed, saved or bought." />
                <div class="item-row" tabindex="0" role="group" aria-label="Picked for you">
                    @foreach ($suggestions as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($testimonials->isNotEmpty())
            <section class="container home-section">
                <x-section-heading title="What Customers Say" text="Reviews from customers who bought the product or used the facility." />
                <div class="testimonials">
                    @foreach ($testimonials as $review)
                        <figure class="testimonial">
                            <x-rating :value="$review->rating" />
                            <blockquote>{{ Str::limit($review->comment, 220) }}</blockquote>
                            <figcaption><strong>{{ $review->authorName() }}</strong> about {{ $review->reviewable->name }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($slides->isNotEmpty())
            <section class="container home-section">
                <x-section-heading title="More from the BaRG Unit" />
                <div class="notices">
                    @foreach ($slides as $slide)
                        <article class="notice">
                            <img src="{{ asset('uploads/slides/' . $slide->image) }}" alt="" width="640" height="400" loading="lazy" decoding="async">
                            <h3><a href="{{ $slide->link }}">{{ $slide->title }}</a></h3>
                            <p>{{ $slide->subtitle }}</p>
                            <span class="notice__link" aria-hidden="true">{{ $slide->tagline }}</span>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="container home-section home-about">
            <div class="home-about__images">
                <img src="{{ asset('images/OVPEBA.jpg') }}" alt="" width="1428" height="818" loading="lazy" decoding="async">
                <img src="{{ asset('images/ovp.jpg') }}" alt="" width="2048" height="1210" loading="lazy" decoding="async">
            </div>
            <div>
                <h2>The unit behind the counter</h2>
                <p>The Business and Resource Generation (BaRG) Unit has been a cornerstone of our campus community for years,
                    offering a wide range of resources, items, and rentals. From uniforms and books to souvenirs and essential
                    supplies, BaRG Unit is your go-to marketplace for all campus needs.</p>
                <a href="{{ route('about.index') }}" class="btn btn-primary btn-lg">About BaRG</a>
            </div>
        </section>

        <section class="container home-section" id="faq">
            <x-section-heading title="Frequently Asked Questions" />
            @include('shared.partials.faq')
        </section>
    </main>
@endsection

@push('styles')
    @vite('resources/css/pages/shared/home.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/shared/home.js')
@endpush
