@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Courses" :crumbs="['Courses' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap mb-3">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" method="GET" action="{{ route('admin.courses.index') }}">
                            <fieldset class="name">
                                <input type="text" placeholder="Search by course name, code, or college..."
                                    class="search-input" name="search" tabindex="2" value="{{ request('search') }}"
                                    aria-required="true">
                            </fieldset>
                            <button type="submit" style="display: none"></button>
                        </form>
                    </div>

                    <div class="action-buttons">
                        <a class="tf-button w-auto" href="{{ route('admin.courses.create') }}">
                            <i class="icon-plus"></i>Add New Course
                        </a>
                        <a href="{{ route('admin.courses.archive') }}" class="tf-button w-auto">
                            <i class="icon-archive"></i>
                            <span class="button-text">View Archive</span>
                        </a>
                    </div>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <!-- Mobile Card View -->
                        <div class="mobile-cards d-block d-md-none">
                            @forelse ($courses as $course)
                                <div class="mobile-card">
                                    <div class="mobile-card-header">
                                        <h5 class="mobile-card-title" title="{{ $course->name }}">
                                            {{ $course->name }}
                                        </h5>
                                        <span class="badge badge-secondary">{{ $course->code }}</span>
                                    </div>
                                    <div class="mobile-card-body">
                                        <div class="mobile-card-row">
                                            <span class="mobile-card-label">College:</span>
                                            <span class="mobile-card-value">
                                                {{ $course->college->name }}
                                            </span>
                                        </div>

                                        <div class="mobile-card-actions">
                                            <a href="{{ route('admin.courses.edit', $course->id) }}"
                                                class="btn btn-sm btn-primary mobile-btn">
                                                <i class="icon-edit-3"></i> Edit
                                            </a>
                                            <form id="archive-form-mobile-{{ $course->id }}"
                                                action="{{ route('admin.courses.destroy', $course->id) }}" method="POST"
                                                class="d-inline archive-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-sm btn-warning mobile-btn archive-btn"
                                                    data-id="{{ $course->id }}">
                                                    <i class="icon-archive"></i> Archive
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="empty-state">
                                    <div class="empty-icon">
                                        <i class="icon-book-open"></i>
                                    </div>
                                    <h4>No Courses Found</h4>
                                    <p>Start by creating your first course.</p>
                                    <a href="{{ route('admin.courses.create') }}" class="btn btn-primary">
                                        <i class="icon-plus"></i> Add New Course
                                    </a>
                                </div>
                            @endforelse
                        </div>

                        <!-- Desktop Table View -->
                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-ligth thead-light">
                                <tr>
                                    <th scope="col" class="col-name">Name</th>
                                    <th scope="col" class="col-code">Code</th>
                                    <th scope="col" class="col-college">College</th>
                                    <th scope="col" class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($courses as $course)
                                    <tr>
                                        <td>
                                            <div class="name text-truncate" title="{{ $course->name }}">
                                                <strong>{{ $course->name }}</strong>
                                            </div>
                                        </td>

                                        <td>
                                            <span class="badge badge-secondary">{{ $course->code }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary">{{ $course->college->name }}</span>
                                        </td>
                                        <td>
                                            <div class="list-icon-function">
                                                <a href="{{ route('admin.courses.edit', $course->id) }}"
                                                    title="Edit Course">
                                                    <div class="item edit">
                                                        <i class="icon-edit-3"></i>
                                                    </div>
                                                </a>
                                                <form id="archive-form-{{ $course->id }}"
                                                    action="{{ route('admin.courses.destroy', $course->id) }}"
                                                    method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="item text-warning archive-btn"
                                                        data-id="{{ $course->id }}"
                                                        title="Archive Course">
                                                        <i class="icon-archive"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center empty-state-table">
                                            <div class="empty-icon">
                                                <i class="icon-book-open"></i>
                                            </div>
                                            <h5>No Courses Found</h5>
                                            <p>Start by creating your first course.</p>
                                            <a href="{{ route('admin.courses.create') }}" class="btn btn-primary">
                                                <i class="icon-plus"></i> Add New Course
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="divider"></div>
                    <div class="pagination-container">
                        {{ $courses->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/courses/index.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/admin/courses/index.js')
@endpush
