@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Discounts" :crumbs="['Discounts' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap">
                    <div class="wg-filter flex-grow">
                        <form method="GET" action="{{ route('discounts.index') }}" class="form-search">
                            <fieldset class="name">
                                <input type="text" placeholder="Search here..." name="name"
                                    value="{{ request('name') }}">
                            </fieldset>
                        </form>
                    </div>

                    <a class="tf-button w-auto" href="{{ route('discounts.create') }}">
                        <i class="icon-plus"></i> Add new
                    </a>
                    <a class="tf-button style-2" href="{{ route('discounts.archived') }}">
                        <i class="icon-archive"></i> Archived Discounts
                    </a>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 5%;">#</th>
                                    <th style="width: 20%;">Name</th>
                                    <th style="width: 10%;">Percent</th>
                                    {{-- <th style="width: 15%;">Applies To</th> --}}
                                    <th style="width: 12%;">Requires Proof</th>
                                    <th style="width: 10%;">Status</th>
                                    <th style="width: 10%;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($discounts as $discount)
                                    <tr>
                                        <td>{{ $discount->id }}</td>
                                        <td><strong>{{ $discount->name }}</strong></td>
                                        <td>{{ rtrim(rtrim(number_format($discount->percent, 2, '.', ''), '0'), '.') }}%
                                        </td>
                                        {{-- <td>
                                            @if ($discount->applies_to === 'venue_only')
                                                <span class="badge badge-primary">Venue Only</span>
                                            @else
                                                <span class="badge badge-info">All Charges</span>
                                            @endif
                                        </td> --}}
                                        <td>
                                            @if ($discount->requires_proof)
                                                <span class="badge badge-warning">Yes</span>
                                            @else
                                                <span class="badge badge-secondary">No</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($discount->active)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-danger">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="list-icon-function">
                                                <a href="{{ route('discounts.edit', $discount->id) }}">
                                                    <div class="item edit"><i class="icon-edit-3"></i></div>
                                                </a>
                                                @if ($discount->active)
                                                    <form action="{{ route('discounts.archive', $discount->id) }}"
                                                        method="POST" style="display: inline;">
                                                        @csrf
                                                        @method('PUT')
                                                        <button type="submit" class="item text-danger delete"
                                                            style="background: none; border: none; padding: 0; cursor: pointer;">
                                                            <i class="icon-archive"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">No discounts found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                        {{ $discounts->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    @vite('resources/js/pages/admin/discounts/index.js')
@endpush
