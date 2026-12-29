@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Add-ons" :crumbs="['Add-ons' => route('admin.addons'), 'Archived Add-ons' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap mb-3">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" method="GET" action="{{ route('admin.addons.archive') }}">
                            <fieldset class="name">
                                <input type="text" placeholder="Search archived addons by name or description..."
                                    class="search-input" name="search" value="{{ request('search') }}"
                                    aria-required="true">
                            </fieldset>
                            <button type="submit" class="search-submit" style="display: none">
                                <i class="icon-search"></i>
                            </button>
                        </form>
                    </div>

                    <a class="tf-button w-auto back-button" href="{{ route('admin.addons') }}">
                        <i class="icon-arrow-left"></i>
                        <span class="button-text">Back to Add-ons</span>
                    </a>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <!-- Mobile Card View -->
                        <div class="mobile-cards d-block d-md-none">
                            @forelse ($addons as $addon)
                                <div class="mobile-card">
                                    <div class="mobile-card-header">
                                        <h5 class="mobile-card-title">{{ $addon->name }}</h5>
                                        <span class="badge badge-secondary">{{ $addon->price_type }}</span>
                                    </div>
                                    <div class="mobile-card-body">
                                        <p class="mobile-card-date">
                                            <strong>Price:</strong> ${{ number_format($addon->base_price, 2) }}
                                        </p>
                                        <p class="mobile-card-date">
                                            <strong>Role:</strong> {{ ucfirst($addon->show) }}
                                        </p>
                                        <p class="mobile-card-date">
                                            <strong>Deleted:</strong> {{ $addon->deleted_at->format('M d, Y') }}
                                        </p>
                                        <div class="mobile-card-actions">
                                            <form action="{{ route('admin.addons.restore', $addon->id) }}" method="POST"
                                                class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success restore mobile-btn"
                                                    title="Restore">
                                                    <i class="icon-refresh-ccw"></i> Restore
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.addons.force-delete', $addon->id) }}"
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
                                    <p>No archived add-ons found.</p>
                                </div>
                            @endforelse
                        </div>

                        <!-- Desktop Table View -->
                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="col-name">Name</th>
                                    <th scope="col" class="col-type">Price Type</th>
                                    <th scope="col" class="col-price">Price</th>
                                    <th scope="col" class="col-show">Role</th>
                                    <th scope="col" class="col-date">Deleted At</th>
                                    <th scope="col" class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($addons as $addon)
                                    <tr>
                                        <td class="name-cell">
                                            <div class="name text-truncate" title="{{ $addon->name }}">
                                                <strong>{{ $addon->name }}</strong>
                                            </div>
                                        </td>
                                        <td class="type-cell">
                                            <span
                                                class="badge badge-secondary">{{ str_replace('_', ' ', $addon->price_type) }}</span>
                                        </td>
                                        <td class="price-cell">${{ number_format($addon->base_price, 2) }}</td>
                                        <td class="show-cell">{{ ucfirst($addon->show) }}</td>
                                        <td class="date-cell">{{ $addon->deleted_at->format('M d, Y') }}</td>
                                        <td class="action-cell">
                                            <div class="list-icon-function">
                                                <form action="{{ route('admin.addons.restore', $addon->id) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="item restore"
                                                        title="Restore">
                                                        <i class="icon-refresh-ccw"></i>
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.addons.force-delete', $addon->id) }}"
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
                                        <td colspan="6" class="text-center empty-state">No archived add-ons found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                        {{ $addons->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/addons/archive.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/admin/addons/archive.js')
@endpush
