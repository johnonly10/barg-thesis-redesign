@extends('layouts.admin')

@section('content')
    @vite('resources/css/pages/admin/facilities/index.css')

    <x-loading-overlay />

    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Facilities" :crumbs="['Facilities' => null]" />

            <div class="wg-box">
                <div class="flex items-center gap10 flex-wrap">
                    <div class="wg-filter flex-grow">
                        <form class="form-search" onsubmit="return false;">
                            <fieldset class="name">
                                <input type="text" id="facility-search" placeholder="Search Facilities..." name="search"
                                    aria-required="true" value="{{ request('search') }}">
                            </fieldset>
                            <div class="button-submit">
                                <button type="button" style="display:none;"> <i class="icon-search"></i></button>
                            </div>
                        </form>
                    </div>
                    <a class="tf-button w-auto" href="{{ route('admin.facility.create') }}"><i class="icon-plus"></i>Create
                        Facility</a>
                    <a class="tf-button style-2" href="{{ route('admin.facilities.archive.index') }}"><i
                            class="icon-archive"></i> Archived Facilities </a>
                </div>
                <div class="d-flex justify-content-end">
                    <div class="legend d-flex align-items-center gap-3 small text-body-secondary" aria-label="Legend">
                        <span class="d-inline-flex align-items-center gap-3">
                            <div title="Gray - Other Price | Other Rooms" class="d-flex items-center gap-2 cursor-pointer">
                                <div class="box bg-secondary"></div>
                                <p> Other Prices | Other Rooms</p>
                            </div>
                        </span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th scope="col">Type</th>
                                <th scope="col">Prices</th>
                                <th scope="col">Rooms</th>
                                <th scope="col">Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="js-facilities-partial-target">
                            @include('admin.facilities.partials.table', ['facilities' => $facilities])
                        </tbody>
                    </table>
                </div>

                <div class="divider"></div>
                <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination"
                    id="js-facilities-partial-target-pagination">
                    {{ $facilities->appends(['search' => request('search')])->links('pagination::bootstrap-5') }}
                </div>
            </div>

        </div>
    </div>
@endsection

@push('scripts')
    @pageData([
        'adminFacilitiesIndexUrl' => route('admin.facilities.index'),
    ])
    @vite('resources/js/pages/admin/facilities/index.js')
@endpush
