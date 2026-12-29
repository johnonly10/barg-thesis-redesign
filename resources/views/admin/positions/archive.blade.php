@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Positions" :crumbs="['Positions' => route('positions.index'), 'Archived Positions' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap mb-3">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" method="GET" action="{{ route('positions.archive') }}">
                            <fieldset class="name">
                                <input type="text" placeholder="Search archived positions..." class="search-input"
                                    name="search" tabindex="2" value="{{ request('search') }}" aria-required="true">
                            </fieldset>
                            <button type="submit" style="display: none"></button>
                        </form>
                    </div>

                    <a class="tf-button w-auto back-button" href="{{ route('positions.index') }}">
                        <i class="icon-arrow-left"></i>
                        <span class="button-text">Back to Positions</span>
                    </a>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <div class="mobile-cards d-block d-md-none">
                            @forelse ($positions as $position)
                                <div class="mobile-card">
                                    <div class="mobile-card-header">
                                        <h5 class="mobile-card-title">{{ $position->name }}</h5>
                                        <span class="badge badge-secondary">{{ $position->code }}</span>
                                    </div>
                                    <div class="mobile-card-body">
                                        <p class="mobile-card-date">
                                            <strong>Deleted:</strong> {{ $position->deleted_at->format('M d, Y') }}
                                        </p>
                                        <div class="mobile-card-actions">
                                            <form action="{{ route('positions.restore', $position->id) }}" method="POST"
                                                class="d-inline">
                                                @csrf
                                                @method('POST')
                                                <button type="submit" class="btn btn-sm btn-success restore mobile-btn"
                                                    title="Restore">
                                                    <i class="icon-refresh-ccw"></i> Restore
                                                </button>
                                            </form>
                                            <form action="{{ route('positions.forceDelete', $position->id) }}"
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
                                    <p>No archived positions found.</p>
                                </div>
                            @endforelse
                        </div>

                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="col-name">Name</th>
                                    <th scope="col" class="col-code">Code</th>
                                    <th scope="col" class="col-date">Deleted At</th>
                                    <th scope="col" class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($positions as $position)
                                    <tr>
                                        <td class="name-cell">
                                            <div class="name text-truncate" title="{{ $position->name }}">
                                                <strong>{{ $position->name }}</strong>
                                            </div>
                                        </td>
                                        <td class="code-cell">
                                            <span class="badge badge-secondary">{{ $position->code }}</span>
                                        </td>
                                        <td class="date-cell">{{ $position->deleted_at->format('M d, Y') }}</td>
                                        <td class="action-cell">
                                            <div class="list-icon-function">
                                                <form action="{{ route('positions.restore', $position->id) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    @method('POST')
                                                    <button type="submit" class="item restore"
                                                        title="Restore">
                                                        <i class="icon-refresh-ccw"></i>
                                                    </button>
                                                </form>
                                                <form action="{{ route('positions.forceDelete', $position->id) }}"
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
                                        <td colspan="4" class="text-center empty-state">No archived positions found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                        {{ $positions->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/partials/archive.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/admin/positions/archive.js')
@endpush
