@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Archived Product Attributes" :crumbs="['Product Attributes' => route('admin.product-attributes'), 'Archived Product Attributes' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap">
                    {{-- <div class="wg-filter flex-grow">
                        <form class="form-search">
                            <fieldset class="name">
                                <input type="text" placeholder="Search here..." class="" name="name"
                                    tabindex="2" value="" aria-required="true" required="">
                            </fieldset>
                        </form>
                    </div> --}}
                </div>
                <div class="table-all-user table-responsive">
                    <div class="">
                        <table class="table table-striped table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" style="width: 50%;">Name</th>
                                    <th scope="col" style="width: 40%;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($archivedAttributes as $attribute)
                                    <tr>
                                        <td>
                                            <div class="name">
                                                <strong>{{ $attribute->name }}</strong>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="list-icon-function">
                                                <form
                                                    action="{{ route('admin.product-attribute.restore', ['id' => $attribute->id]) }}"
                                                    method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="btn btn-lg btn-success restore">
                                                        <i class="icon-rotate-ccw"></i> Restore
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4">
                                            <p class="text-muted">No archived product attributes found.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="divider"></div>
                    <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                        {{ $archivedAttributes->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    @vite('resources/js/pages/admin/product-attributes/archive.js')
@endpush
