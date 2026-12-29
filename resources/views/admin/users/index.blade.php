@extends('layouts.admin')

@section('content')
    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Users" :crumbs="['Users' => null]" />

            <div class="wg-box">
                    <x-admin.list-filters search-id="user-search" placeholder="Search users by name or email...">
                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Year Level</label>
                            <select name="year_level" id="year_level" class="filter-select form-select">
                                <option value="">All Year Levels</option>
                                <option value="1st Year"
                                    {{ request('year_level') == '1st Year' ? 'selected' : '' }}>1st Year
                                </option>
                                <option value="2nd Year"
                                    {{ request('year_level') == '2nd Year' ? 'selected' : '' }}>2nd Year
                                </option>
                                <option value="3rd Year"
                                    {{ request('year_level') == '3rd Year' ? 'selected' : '' }}>3rd Year
                                </option>
                                <option value="4th Year"
                                    {{ request('year_level') == '4th Year' ? 'selected' : '' }}>4th Year
                                </option>
                                <option value="5th Year"
                                    {{ request('year_level') == '5th Year' ? 'selected' : '' }}>5th Year
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">College</label>
                            <select name="college_id" id="college_id" class="filter-select form-select">
                                <option value="">All Colleges</option>
                                @if (isset($colleges))
                                    @foreach ($colleges as $college)
                                        <option value="{{ $college->id }}"
                                            {{ request('college_id') == $college->id ? 'selected' : '' }}>
                                            {{ $college->code }} - {{ $college->name }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Course</label>
                            <select name="course_id" id="course_id" class="filter-select form-select">
                                <option value="">All Courses</option>
                                @if (isset($courses))
                                    @foreach ($courses as $course)
                                        <option value="{{ $course->id }}"
                                            {{ request('course_id') == $course->id ? 'selected' : '' }}>
                                            {{ $course->code }} - {{ $course->name }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Email Filter</label>
                            <select name="email_filter" id="email_filter" class="filter-select form-select">
                                <option value="">All Emails</option>
                                <option value="gmail.com"
                                    {{ request('email_filter') == 'gmail.com' ? 'selected' : '' }}>
                                    Gmail (@gmail.com)
                                </option>
                                <option value="cvsu.edu.ph"
                                    {{ request('email_filter') == 'cvsu.edu.ph' ? 'selected' : '' }}>
                                    CVSU (@cvsu.edu.ph)
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-3 mb-5">
                        <div class="filter-group">
                            <label class="text-muted small mb-2 d-block">Sort By</label>
                            <select name="sort_by" id="sort_by" class="filter-select form-select">
                                <option value="newest"
                                    {{ request('sort_by', 'newest') == 'newest' ? 'selected' : '' }}>
                                    Newest First
                                </option>
                                <option value="oldest" {{ request('sort_by') == 'oldest' ? 'selected' : '' }}>
                                    Oldest First
                                </option>
                                <option value="name_asc"
                                    {{ request('sort_by') == 'name_asc' ? 'selected' : '' }}>
                                    Name: A to Z
                                </option>
                                <option value="name_desc"
                                    {{ request('sort_by') == 'name_desc' ? 'selected' : '' }}>
                                    Name: Z to A
                                </option>
                            </select>
                        </div>
                    </div>
                        <x-slot:actions>
                            <a class="btn btn-primary" href="{{ route('admin.users.add') }}">
                                <i class="icon-plus"></i> Add User
                            </a>
                        </x-slot:actions>
                    </x-admin.list-filters>

                <div class="wg-table table-all-user g-table">
                    <div class="table-responsive">
                        
                        <table class="table table-striped table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center align-middle" scope="col" style="width: 20%">Name</th>
                                    <th class="text-center align-middle" scope="col" style="width: 25%">Email</th>
                                    <th class="text-center align-middle" scope="col" style="width: 15%">Phone</th>
                                    <th class="text-center align-middle" scope="col" style="width: 10%">Year Level
                                    </th>
                                    <th class="text-center align-middle" scope="col" style="width: 10%">College Code
                                    </th>
                                    <th class="text-center align-middle" scope="col" style="width: 10%">Course Code
                                    </th>
                                    {{-- <th class="text-center align-middle" scope="col" style="width: 10%">Actions</th> --}}
                                </tr>
                            </thead>

                            <tbody id="js-users-partial-target">
                                @include('admin.users.partials.table', ['users' => $users])
                            </tbody>
                        </table>
                    </div>

                    <div class="divider"></div>

                    <div class="pagination-container flex items-center justify-between flex-wrap gap10 wgp-pagination"
                        id="js-users-partial-target-pagination">
                        @include('admin.users.partials.pagination', ['users' => $users])
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.colleges.partials.form-fields')
    @include('admin.courses.partials.form-fields')

@endsection

@push('styles')
    @vite('resources/css/pages/admin/users/index.css')
@endpush

@push('scripts')
    @pageData([
        'adminUsersUrl' => route('admin.users'),
    ])
    @vite('resources/js/pages/admin/users/index.js')
@endpush
