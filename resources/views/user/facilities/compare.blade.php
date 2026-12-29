@extends('layouts.guest')
@inject('catalog', 'App\Services\Shared\FacilityCatalogService')

@php
    $peso = fn ($amount) => '₱' . number_format($amount, 2);
    $rows = [
        'Rating' => fn ($facility) => $facility->rating ? number_format($facility->rating, 1) . " ({$facility->reviews_count})" : 'No reviews yet',
        'Booking' => fn ($facility) => ['whole_place' => 'Whole place', 'individual' => 'Per person', 'both' => 'Per person or whole place'][$facility->facility_type],
        'Capacity' => fn ($facility) => $catalog->capacity($facility) ? number_format($catalog->capacity($facility)) . ' persons' : 'Ask BaRG',
        'Rates' => fn ($facility) => $facility->prices->map(fn ($price) => "{$price->name}: {$peso($price->value)}")->all() ?: 'Ask BaRG',
        'Add-on services' => fn ($facility) => $catalog->services($facility)->map(fn ($addon) => "{$addon->name}: {$peso($addon->base_price)}")->all() ?: 'None',
        'Refundable fees' => fn ($facility) => $catalog->deposits($facility)->map(fn ($addon) => "{$addon->name}: {$peso($addon->base_price)}")->all() ?: 'None',
    ];
@endphp

@section('content')
    <x-header title="Compare Facilities" :breadcrumbs="$breadcrumbs" />

    <main class="container page-section">
        @if ($facilities->count() < 2)
            <x-empty-state class="wg-box" icon="fa-regular fa-scale-balanced" title="Choose at least two facilities"
                text="Tick “Compare” on the facilities you like.">
                <a href="{{ route('user.facilities.index') }}" class="btn btn-primary">View Facilities</a>
            </x-empty-state>
        @else
            <div class="wg-box compare" tabindex="0" role="group" aria-label="Comparison">
                <table>
                    <thead>
                        <tr>
                            <td></td>
                            @foreach ($facilities as $facility)
                                <th scope="col">
                                    <img src="{{ asset('storage/' . $facility->image) }}" alt="" width="320" height="240" loading="lazy">
                                    {{ $facility->name }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $label => $value)
                            <tr>
                                <th scope="row">{{ $label }}</th>
                                @foreach ($facilities as $facility)
                                    <td>
                                        @if (is_array($content = $value($facility)))
                                            <ul>@foreach ($content as $line)<li>{{ $line }}</li>@endforeach</ul>
                                        @else
                                            {{ $content }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr>
                            <td></td>
                            @foreach ($facilities as $facility)
                                <td><a href="{{ route('user.facilities.details', $facility->slug) }}" class="btn btn-primary">Check Dates</a></td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
            <a href="{{ route('user.facilities.index') }}" class="btn btn-secondary mt-3">Back to Facilities</a>
        @endif
    </main>
@endsection

@push('styles')
    @vite('resources/css/pages/user/facilities/index.css')
@endpush
