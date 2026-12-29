@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Signatures" :crumbs="['Signatures' => route('admin.signatures.index'), 'Archived Signatures' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap mb-3">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" method="GET" action="{{ route('admin.signatures.archive') }}">
                            <fieldset class="name">
                                <input type="text" placeholder="Search archived signatures by name, position or label..."
                                    class="search-input" name="search" value="{{ request('search') }}"
                                    aria-required="true">
                            </fieldset>
                            <button type="submit" class="search-submit" style="display: none">
                                <i class="icon-search"></i>
                            </button>
                        </form>
                    </div>

                    <a class="tf-button w-auto back-button" href="{{ route('admin.signatures.index') }}">
                        <i class="icon-arrow-left"></i>
                        <span class="button-text">Back to Signatures</span>
                    </a>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <!-- Mobile Card View -->
                        <div class="mobile-cards d-block d-md-none">
                            @forelse ($signatures as $signature)
                                <div class="mobile-card">
                                    <div class="mobile-card-header">
                                        <h5 class="mobile-card-title">{{ $signature->name }}</h5>
                                        <span class="badge badge-secondary">{{ $signature->category }}</span>
                                    </div>
                                    <div class="mobile-card-body">
                                        <p class="mobile-card-date">
                                            <strong>Position:</strong> {{ $signature->position }}
                                        </p>
                                        <p class="mobile-card-date">
                                            <strong>Category:</strong> {{ ucfirst($signature->category) }}
                                        </p>
                                        <p class="mobile-card-date">
                                            <strong>Report Type:</strong> {{ ucfirst($signature->report_type) }}
                                        </p>
                                        <p class="mobile-card-date">
                                            <strong>Label:</strong> {{ $signature->label }}
                                        </p>
                                        <p class="mobile-card-date">
                                            <strong>Order:</strong> {{ $signature->order_by }}
                                        </p>
                                        <p class="mobile-card-date">
                                            <strong>Deleted:</strong> {{ $signature->deleted_at->format('M d, Y') }}
                                        </p>
                                        <div class="mobile-card-actions">
                                            <form action="{{ route('admin.signatures.restore', $signature->id) }}"
                                                method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success restore mobile-btn"
                                                    title="Restore">
                                                    <i class="icon-refresh-ccw"></i> Restore
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.signatures.force-delete', $signature->id) }}"
                                                method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger force-delete mobile-btn"
                                                    title="Permanently Delete">
                                                    <i class="icon-trash-2"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="empty-state">
                                    <p>No archived signatures found.</p>
                                </div>
                            @endforelse
                        </div>

                        <!-- Desktop Table View -->
                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="col-name">Name</th>
                                    <th scope="col" class="col-position">Position</th>
                                    <th scope="col" class="col-category">Category</th>
                                    <th scope="col" class="col-report-type">Report Type</th>
                                    <th scope="col" class="col-label">Label</th>
                                    <th scope="col" class="col-order">Order</th>
                                    <th scope="col" class="col-date">Deleted At</th>
                                    <th scope="col" class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($signatures as $signature)
                                    <tr>
                                        <td class="name-cell">
                                            <div class="name text-truncate" title="{{ $signature->name }}">
                                                <strong>{{ $signature->name }}</strong>
                                            </div>
                                        </td>
                                        <td class="position-cell">{{ $signature->position }}</td>
                                        <td class="category-cell">
                                            <span class="badge badge-secondary">{{ ucfirst($signature->category) }}</span>
                                        </td>
                                        <td class="report-type-cell">{{ ucfirst($signature->report_type) }}</td>
                                        <td class="label-cell">{{ $signature->label }}</td>
                                        <td class="order-cell">{{ $signature->order_by }}</td>
                                        <td class="date-cell">{{ $signature->deleted_at->format('M d, Y') }}</td>
                                        <td class="action-cell">
                                            <div class="list-icon-function">
                                                <form action="{{ route('admin.signatures.restore', $signature->id) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="item restore"
                                                        title="Restore">
                                                        <i class="icon-refresh-ccw"></i>
                                                    </button>
                                                </form>
                                                <form
                                                    action="{{ route('admin.signatures.force-delete', $signature->id) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="item text-danger force-delete"
                                                       
                                                        title="Permanently Delete">
                                                        <i class="icon-trash-2"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center empty-state">No archived signatures found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                        {{ $signatures->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/signatures/archive.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/admin/signatures/archive.js')
@endpush
