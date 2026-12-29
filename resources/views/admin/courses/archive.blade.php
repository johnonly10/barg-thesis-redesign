@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Courses" :crumbs="['Courses' => route('admin.courses.index'), 'Archived Courses' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap mb-3">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" method="GET" action="{{ route('admin.courses.archive') }}">
                            <fieldset class="name">
                                <input type="text" placeholder="Search archived courses..." class="search-input"
                                    name="search" tabindex="2" value="{{ request('search') }}" aria-required="true">
                            </fieldset>
                            <button type="submit" style="display: none"></button>
                        </form>
                    </div>

                    <a class="tf-button w-auto back-button" href="{{ route('admin.courses.index') }}">
                        <i class="icon-arrow-left"></i>
                        <span class="button-text">Back to Courses</span>
                    </a>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <div class="mobile-cards d-block d-md-none">
                            @forelse ($courses as $course)
                                <div class="mobile-card">
                                    <div class="mobile-card-header">
                                        <h5 class="mobile-card-title">{{ $course->name }}</h5>
                                        <span class="badge badge-secondary">{{ $course->code }}</span>
                                    </div>
                                    <div class="mobile-card-body">
                                        <p class="mobile-card-date">
                                            <strong>College:</strong> {{ $course->college->name ?? 'N/A' }}
                                        </p>
                                        <p class="mobile-card-date">
                                            <strong>Deleted:</strong> {{ $course->deleted_at->format('M d, Y') }}
                                        </p>
                                        <div class="mobile-card-actions">
                                            <form action="{{ route('admin.courses.restore', $course->id) }}" method="POST"
                                                class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success restore mobile-btn"
                                                    title="Restore">
                                                    <i class="icon-refresh-ccw"></i> Restore
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.courses.force-delete', $course->id) }}"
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
                                    <p>No archived courses found.</p>
                                </div>
                            @endforelse
                        </div>

                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="col-name">Name</th>
                                    <th scope="col" class="col-code">Code</th>
                                    <th scope="col" class="col-college">College</th>
                                    <th scope="col" class="col-date">Deleted At</th>
                                    <th scope="col" class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($courses as $course)
                                    <tr>
                                        <td class="name-cell">
                                            <div class="name text-truncate" title="{{ $course->name }}">
                                                <strong>{{ $course->name }}</strong>
                                            </div>
                                        </td>
                                        <td class="code-cell">
                                            <span class="">{{ $course->code }}</span>
                                        </td>
                                        <td class="college-cell">
                                            {{ $course->college->name ?? 'N/A' }}
                                        </td>
                                        <td class="date-cell">{{ $course->deleted_at->format('M d, Y') }}</td>
                                        <td class="action-cell">
                                            <div class="list-icon-function">
                                                <form action="{{ route('admin.courses.restore', $course->id) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="item restore"
                                                        title="Restore">
                                                        <i class="icon-refresh-ccw"></i>
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.courses.force-delete', $course->id) }}"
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
                                        <td colspan="5" class="text-center empty-state">No archived courses found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                        {{ $courses->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    @vite('resources/js/pages/admin/courses/archive.js')
@endpush
