{{-- resources/views/admin/discounts/archived.blade.php --}}
@extends('layouts.admin')

@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Discounts" :crumbs="['Discounts' => route('discounts.index'), 'Archived' => null]" />

            <div class="wg-box">
                <div class="bulk-actions mb-3">
                    <label class="select-all-label">
                        <input type="checkbox" id="select-all" class="select-all-checkbox">
                        <span id="selected-count">0 selected</span>
                    </label>
                    <button class="btn btn-success" id="restore-btn" disabled>
                        <i class="icon-refresh-cw"></i>
                        <span>Restore</span>
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 5%;"></th>
                                <th style="width: 5%;">#</th>
                                <th style="width: 20%;">Name</th>
                                <th style="width: 10%;">Percent</th>
                                <th style="width: 15%;">Applies To</th>
                                <th style="width: 12%;">Requires Proof</th>
                                <th style="width: 15%;">Archived On</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($discounts as $discount)
                                <tr>
                                    <td>
                                        <input type="checkbox" class="select-item" data-id="{{ $discount->id }}">
                                    </td>
                                    <td>{{ $discount->id }}</td>
                                    <td><strong>{{ $discount->name }}</strong></td>
                                    <td>{{ rtrim(rtrim(number_format($discount->percent, 2, '.', ''), '0'), '.') }}%</td>
                                    <td>
                                        @if ($discount->applies_to === 'venue_only')
                                            <span class="badge badge-primary">Venue Only</span>
                                        @else
                                            <span class="badge badge-info">All Charges</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($discount->requires_proof)
                                            <span class="badge badge-warning">Yes</span>
                                        @else
                                            <span class="badge badge-secondary">No</span>
                                        @endif
                                    </td>
                                    <td>{{ $discount->updated_at->format('M d, Y h:i A') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">No archived discounts available.</td>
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
@endsection

@push('styles')
    @vite('resources/css/pages/admin/discounts/archive.css')
@endpush

@push('scripts')
    @pageData([
        'discountsRestoreBulkUrl' => route('discounts.restore.bulk'),
        'csrfToken' => csrf_token(),
    ])
    @vite('resources/js/pages/admin/discounts/archive.js')
@endpush
