@extends('layouts.guest')

@section('description', 'Dormitories, halls, a pool and other campus facilities of Cavite State University for rent.')

@section('content')
    <x-header :title="last($breadcrumbs)['label']" :breadcrumbs="$breadcrumbs"
        text="Find a place by size and date, compare the rates, and reserve online." />

    <main class="container page-section">
        <x-flash />
        @if ($notice = session('message') ?? session('profile_completed'))
            <div class="alert alert-info">{{ $notice }}</div>
        @endif

        <form action="{{ route('user.facilities.index') }}" method="GET" class="wg-box facility-search" role="search">
            <div>
                <label class="form-label" for="facilitySearch">Name</label>
                <input type="search" class="form-control" id="facilitySearch" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Hall, dormitory…">
            </div>
            <div>
                <label class="form-label" for="facilityType">Booking</label>
                <select class="form-select" id="facilityType" name="type">
                    <option value="">Any</option>
                    <option value="individual" @selected(($filters['type'] ?? '') === 'individual')>Per person or room</option>
                    <option value="whole_place" @selected(($filters['type'] ?? '') === 'whole_place')>Whole place</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="facilityGuests">Persons</label>
                <input type="number" class="form-control" id="facilityGuests" name="guests" min="1" inputmode="numeric" value="{{ $filters['guests'] ?? '' }}" placeholder="Any">
            </div>
            <div>
                <label class="form-label" for="facilityDate">Free on</label>
                <input type="date" class="form-control" id="facilityDate" name="date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ $filters['date'] ?? '' }}">
            </div>
            <div>
                <label class="form-label" for="facilitySort">Sort by</label>
                <select class="form-select" id="facilitySort" name="sort">
                    @foreach (\App\Services\Shared\FacilityCatalogService::SORTS as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="facility-search__actions">
                <button type="submit" class="btn btn-primary">Search</button>
                @if ($filters)
                    <a href="{{ route('user.facilities.index') }}" class="btn btn-secondary">Clear</a>
                @endif
            </div>
        </form>

        <p class="shop__count" role="status">{{ $facilities->count() }} {{ Str::plural('facility', $facilities->count()) }}
            @isset($filters['date']) with space on {{ \Carbon\Carbon::parse($filters['date'])->format('F j, Y') }} @endisset</p>

        @if ($facilities->isEmpty())
            @if ($filters)
                <x-empty-state class="wg-box" icon="fas fa-building" title="No facility matches"
                    text="Try another date or a smaller number of persons.">
                    <a href="{{ route('user.facilities.index') }}" class="btn btn-primary">Show All Facilities</a>
                </x-empty-state>
            @else
                <x-empty-state class="wg-box" icon="fas fa-building" title="No Facilities Available"
                    text="We're currently updating our facility listings. Please check back soon!" />
            @endif
        @else
            <div class="item-grid facility-grid">
                @foreach ($facilities as $facility)
                    <x-facility-card :facility="$facility" :compare="$facilities->count() > 1" />
                @endforeach
            </div>
        @endif

        <section class="product__related">
            <h2 class="section-title">Before You Reserve</h2>
            @include('shared.partials.faq', ['topic' => 'facility'])
        </section>
    </main>

    <div class="compare-bar" id="compareBar" data-url="{{ route('facilities.compare') }}" data-limit="{{ $compareLimit }}" aria-live="polite" hidden>
        <span></span>
        <div>
            <button type="button" class="btn btn-secondary" data-compare-clear>Clear</button>
            <a href="{{ route('facilities.compare') }}" class="btn btn-accent">Compare</a>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/user/facilities/index.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/user/facilities/index.js')
@endpush
