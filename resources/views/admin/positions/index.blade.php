@extends('layouts.admin')

@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Positions" :crumbs="['Positions' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap mb-3">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" method="GET" action="{{ route('positions.index') }}">
                            <fieldset class="name">
                                <input type="text" placeholder="Search by name or code..." class="search-input"
                                    name="search" tabindex="2" value="{{ request('search') }}" aria-required="true"
                                    title="Search by position name or position code">
                            </fieldset>
                            <button type="submit" style="display: none"></button>
                        </form>
                    </div>

                    <div class="action-buttons">
                        <a class="tf-button w-auto" href="{{ route('positions.create') }}">
                            <i class="icon-plus"></i>
                            Add New Position
                        </a>
                        <a class="tf-button style-2" href="{{ route('positions.archive') }}">
                            <i class="icon-archive"></i>
                            Archived Positions
                        </a>
                    </div>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <!-- Mobile Card View -->
                        <div class="mobile-cards d-block d-md-none">
                            @forelse ($positions as $position)
                                <div class="mobile-card">
                                    <div class="mobile-card-header">
                                        <h5 class="mobile-card-title">{{ $position->name }}</h5>
                                        <span class="badge badge-secondary">{{ $position->code }}</span>
                                    </div>
                                    <div class="mobile-card-body">
                                        <div class="mobile-card-actions">
                                            <a href="{{ route('positions.edit', $position->id) }}"
                                                class="btn btn-sm btn-primary mobile-btn">
                                                <i class="icon-edit-3"></i>
                                                Edit
                                            </a>
                                            <form action="{{ route('positions.destroy', $position->id) }}" method="POST"
                                                class="d-inline archive-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-warning archive mobile-btn">
                                                    <i class="icon-archive"></i>
                                                    Archive
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="empty-state">
                                    <div class="empty-icon">
                                        <i class="icon-folder"></i>
                                    </div>
                                    <h4>No Positions Found</h4>
                                    <p>Start by creating your first position.</p>
                                    <a href="{{ route('positions.create') }}" class="btn btn-primary">
                                        <i class="icon-plus"></i>
                                        Add New Position
                                    </a>
                                </div>
                            @endforelse
                        </div>

                        <!-- Desktop Table View -->
                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="col-name">Name</th>
                                    <th scope="col" class="col-code">Code</th>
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
                                        <td class="action-cell">
                                            <div class="list-icon-function">
                                                <a href="{{ route('positions.edit', $position->id) }}"
                                                    title="Edit Position">
                                                    <div class="item edit">
                                                        <i class="icon-edit-3"></i>
                                                    </div>
                                                </a>
                                                <form action="{{ route('positions.destroy', $position->id) }}"
                                                    method="POST" class="d-inline archive-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="item text-warning archive"
                                                        title="Archive Position">
                                                        <i class="icon-archive"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center empty-state-table">
                                            <div class="empty-icon">
                                                <i class="icon-folder"></i>
                                            </div>
                                            <h5>No Positions Found</h5>
                                            <p>Start by creating your first position.</p>
                                            <a href="{{ route('positions.create') }}" class="btn btn-primary">
                                                <i class="icon-plus"></i>
                                                Add New Position
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="divider"></div>

                    <div class="pagination-container">
                        {{ $positions->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    @pageData([
        'positionsCreateUrl' => route('positions.create'),
    ])
    @vite('resources/js/pages/admin/positions/index.js')
@endpush
