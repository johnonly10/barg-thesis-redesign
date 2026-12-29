@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Colleges" :crumbs="['Colleges' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap mb-3">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" method="GET" action="{{ route('admin.colleges.index') }}">
                            <fieldset class="name">
                                <input type="text" placeholder="Search by name or code..." class="search-input"
                                    name="search" tabindex="2" value="{{ request('search') }}" aria-required="true"
                                    title="Search by college name or college code">
                            </fieldset>
                            <button type="submit" style="display: none"></button>
                        </form>
                    </div>

                    <div class="action-buttons">
                        <a class="tf-button w-auto" href="{{ route('admin.colleges.create') }}"><i class="icon-plus"></i>Add
                            New College</a>
                        <a class="tf-button style-2" href="{{ route('admin.colleges.archive') }}">
                            <i class="icon-archive"></i> Archived Colleges
                        </a>
                    </div>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <!-- Mobile Card View -->
                        <div class="mobile-cards d-block d-md-none">
                            @forelse ($colleges as $college)
                                <div class="mobile-card">
                                    <div class="mobile-card-header">
                                        <h5 class="mobile-card-title">{{ $college->name }}</h5>
                                        <span class="badge badge-secondary">{{ $college->code }}</span>
                                    </div>
                                    <div class="mobile-card-body">
                                        <div class="mobile-card-actions">
                                            <a href="{{ route('admin.colleges.edit', $college->id) }}"
                                                class="btn btn-sm btn-primary mobile-btn">
                                                <i class="icon-edit-3"></i> Edit
                                            </a>
                                            <form action="{{ route('admin.colleges.destroy', $college->id) }}"
                                                method="POST" class="d-inline archive-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-warning archive mobile-btn">
                                                    <i class="icon-archive"></i> Archive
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
                                    <h4>No Colleges Found</h4>
                                    <p>Start by creating your first college.</p>
                                    <a href="{{ route('admin.colleges.create') }}" class="btn btn-primary">
                                        <i class="icon-plus"></i> Add New College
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
                                @forelse ($colleges as $college)
                                    <tr>
                                        <td class="name-cell">
                                            <div class="name text-truncate" title="{{ $college->name }}">
                                                <strong>{{ $college->name }}</strong>
                                            </div>
                                        </td>
                                        <td class="code-cell">
                                            <span class="badge badge-secondary">{{ $college->code }}</span>
                                        </td>
                                        <td class="action-cell">
                                            <div class="list-icon-function">
                                                <a href="{{ route('admin.colleges.edit', $college->id) }}"
                                                    title="Edit College">
                                                    <div class="item edit">
                                                        <i class="icon-edit-3"></i>
                                                    </div>
                                                </a>
                                                <form action="{{ route('admin.colleges.destroy', $college->id) }}"
                                                    method="POST" class="d-inline archive-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="item text-warning archive"
                                                        title="Archive College">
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
                                            <h5>No Colleges Found</h5>
                                            <p>Start by creating your first college.</p>
                                            <a href="{{ route('admin.colleges.create') }}" class="btn btn-primary">
                                                <i class="icon-plus"></i> Add New College
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="pagination-container">
                        {{ $colleges->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    @pageData([
        'adminCollegesCreateUrl' => route('admin.colleges.create'),
    ])
    @vite('resources/js/pages/admin/colleges/index.js')
@endpush
