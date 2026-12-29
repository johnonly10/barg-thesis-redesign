@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/facilities/archive.css')

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Facility" :crumbs="['All Archived Facilities' => null]" />

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <div class="bulk-actions">
                        <button class="btn btn-success" id="restore-btn" disabled>
                            <i class="icon-rotate-ccw"></i>
                            <span>Restore</span>
                        </button>
                    </div>

                    <thead>
                        <tr>
                            <th></th> <!-- Select All -->
                            <th>#</th>
                            <th>Facility</th>
                            <th>Archived On</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($archivedFacilities as $facility)
                            <tr>
                                <td><input type="checkbox" class="select-item" data-id="{{ $facility->id }}"></td>
                                <td>{{ $facility->id }}</td>
                                <td>{{ $facility->name }}</td>
                                <td>{{ $facility->archived_at }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">No archived facilities available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @pageData([
        'csrfToken' => csrf_token(),
    ])
    @vite('resources/js/pages/admin/facilities/archive.js')
@endpush
