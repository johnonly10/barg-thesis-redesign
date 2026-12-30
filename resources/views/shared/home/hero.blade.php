{{-- Campus photo with the two things people come for: reserving a facility and buying goods. --}}
@php
    $goods = $fproducts->concat($bestSellers)->concat($newest)->unique('id')
        ->sortBy(fn ($product) => $product->cutoutUrl() === null)->take(4);
    $prices = ['' => 'Any price', '0-50' => '₱0 to ₱50', '50-100' => '₱50 to ₱100', '100-200' => '₱100 to ₱200',
        '200-500' => '₱200 to ₱500', '500+' => '₱500 and up'];
@endphp

<section class="container welcome" aria-labelledby="welcomeTitle">
    <div class="welcome__photo" id="welcomePhoto">
        <img src="{{ Vite::asset('resources/images/hall.webp') }}" alt="International Convention Center on the CvSU campus" width="1162" height="776"
            srcset="{{ Vite::asset('resources/images/hall-small.webp') }} 900w, {{ Vite::asset('resources/images/hall.webp') }} 1162w"
            sizes="(max-width: 600px) 600px, 100vw" fetchpriority="high">
    </div>

    <div class="welcome__intro">
        <h1 id="welcomeTitle">Everything CvSU, from one campus office</h1>
        <p>Order goods online, then pick up and pay on campus. Or reserve a hall, a room or the pool.</p>
    </div>

    <div class="action-panel welcome__panel">
        <ul class="nav pill-tabs" role="tablist">
            <li role="presentation">
                <button type="button" class="chip active" id="reserveTab" data-bs-toggle="pill" data-bs-target="#reservePanel" role="tab"
                    aria-controls="reservePanel" aria-selected="true">Reserve a facility</button>
            </li>
            <li role="presentation">
                <button type="button" class="chip" id="buyTab" data-bs-toggle="pill" data-bs-target="#buyPanel" role="tab"
                    aria-controls="buyPanel" aria-selected="false">Buy CvSU goods</button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="reservePanel" role="tabpanel" aria-labelledby="reserveTab">
                <form action="{{ route('user.facilities.index') }}" method="GET" class="welcome__form" id="reserveForm">
                    <div>
                        <label class="form-label" for="reservePlace">Facility</label>
                        <select class="form-select" id="reservePlace" name="search">
                            <option value="">All facilities</option>
                            @foreach ($places as $place)
                                <option value="{{ $place->name }}" data-photo="{{ asset('storage/' . $place->image) }}"
                                    data-url="{{ route('user.facilities.details', $place->slug) }}">{{ $place->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="reserveType">Booking</label>
                        <select class="form-select" id="reserveType" name="type">
                            <option value="">Any</option>
                            <option value="individual">Per person or room</option>
                            <option value="whole_place">Whole place</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="reserveGuests">Persons</label>
                        <input type="number" class="form-control" id="reserveGuests" name="guests" min="1" max="100000" inputmode="numeric" placeholder="Any">
                    </div>
                    <div>
                        <label class="form-label" for="reserveDate">Free on</label>
                        <input type="date" class="form-control" id="reserveDate" name="date" min="{{ now('Asia/Manila')->toDateString() }}">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">See dates and prices</button>
                </form>
            </div>

            <div class="tab-pane fade" id="buyPanel" role="tabpanel" aria-labelledby="buyTab">
                <form action="{{ route('shop.index') }}" method="GET" class="welcome__form welcome__form--buy">
                    <div>
                        <label class="form-label" for="buySearch">Product</label>
                        <input type="search" class="form-control" id="buySearch" name="search" autocomplete="off" placeholder="Shirt, mug, lace…">
                    </div>
                    <div>
                        <label class="form-label" for="buyCategory">Category</label>
                        <select class="form-select" id="buyCategory" name="categories">
                            <option value="">All categories</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->children->pluck('id')->prepend($department->id)->join(',') }}">{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="buyPrice">Price</label>
                        <select class="form-select" id="buyPrice" name="priceRange">
                            @foreach ($prices as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">Show products</button>
                </form>
            </div>
        </div>
    </div>

    <ul class="welcome__goods" aria-label="Goods from the shop">
        @foreach ($goods as $product)
            @php($cutout = $product->cutoutUrl())
            <li>
                <a href="{{ route('shop.product.details', ['product_slug' => $product->slug]) }}">
                    <img src="{{ $cutout ?? $product->photoUrl() }}" alt="" width="300" height="300" @class(['is-cutout' => $cutout]) decoding="async">
                    <strong>{{ $product->name }}</strong>
                </a>
            </li>
        @endforeach
    </ul>
</section>
