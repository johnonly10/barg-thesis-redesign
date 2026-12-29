@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Slider" :crumbs="['Slider' => null]" />

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap mb-3">
                    <div class="flex-grow"></div>

                    <div class="action-buttons">
                        <a class="tf-button w-auto" href="{{ route('admin.slide.add') }}">
                            <i class="icon-plus"></i>Add new
                        </a>
                    </div>
                </div>

                <div class="table-all-user g-table">
                    <div class="table-responsive">
                        <!-- Mobile Card View -->
                        <div class="mobile-cards d-block d-md-none">
                            @forelse ($slides as $slide)
                                <div class="mobile-card">
                                    <div class="mobile-card-header">
                                        <div class="mobile-card-image">
                                            <img src="{{ asset('uploads/slides') }}/{{ $slide->image }}"
                                                alt="{{ $slide->title }}">
                                        </div>
                                        <div class="mobile-card-header-text">
                                            <h5 class="mobile-card-title" title="{{ $slide->title }}">
                                                {{ $slide->title }}
                                            </h5>
                                            @if ($slide->tagline)
                                                <p class="mobile-card-tagline text-truncate" title="{{ $slide->tagline }}">
                                                    {{ $slide->tagline }}
                                                </p>
                                            @endif
                                            <div class="mobile-card-status">
                                                @if ($slide->status)
                                                    <span class="status-badge status-active">Active</span>
                                                @else
                                                    <span class="status-badge status-inactive">Inactive</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mobile-card-body">
                                        @if ($slide->subtitle)
                                            <div class="mobile-card-row">
                                                <span class="mobile-card-label">Subtitle:</span>
                                                <span class="mobile-card-value" title="{{ $slide->subtitle }}">
                                                    {{ $slide->subtitle }}
                                                </span>
                                            </div>
                                        @endif

                                        @if ($slide->link)
                                            <div class="mobile-card-row">
                                                <span class="mobile-card-label">Link:</span>
                                                <a href="{{ $slide->link }}" class="mobile-card-link" target="_blank"
                                                    rel="noopener">
                                                    {{ $slide->link }}
                                                </a>
                                            </div>
                                        @endif

                                        <div class="mobile-card-actions">
                                            <a href="{{ route('admin.slide.edit', ['id' => $slide->id]) }}"
                                                class="btn btn-sm btn-primary mobile-btn">
                                                <i class="icon-edit-3"></i> Edit
                                            </a>
                                            <form action="{{ route('admin.slide.delete', ['id' => $slide->id]) }}"
                                                method="POST" class="d-inline delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger mobile-btn delete">
                                                    <i class="icon-trash-2"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="empty-state">
                                    <div class="empty-icon">
                                        <i class="icon-image"></i>
                                    </div>
                                    <h4>No Slides Found</h4>
                                    <p>Start by creating your first slider banner.</p>
                                    <a href="{{ route('admin.slide.add') }}" class="btn btn-primary">
                                        <i class="icon-plus"></i> Add New Slide
                                    </a>
                                </div>
                            @endforelse
                        </div>

                        <!-- Desktop Table View -->
                        <table class="table table-striped table-bordered d-none d-md-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="col-image">Image</th>
                                    <th scope="col" class="col-text">Tagline</th>
                                    <th scope="col" class="col-text">Title</th>
                                    <th scope="col" class="col-text">Subtitle</th>
                                    <th scope="col" class="col-link">Link</th>
                                    <th scope="col" class="col-status">Status</th>
                                    <th scope="col" class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($slides as $slide)
                                    <tr>
                                        <td class="image-cell">
                                            <div class="slider-image">
                                                <img src="{{ asset('uploads/slides') }}/{{ $slide->image }}"
                                                    alt="{{ $slide->title }}">
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-truncate" title="{{ $slide->tagline }}">
                                                {{ $slide->tagline }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-truncate" title="{{ $slide->title }}">
                                                <strong>{{ $slide->title }}</strong>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-truncate" title="{{ $slide->subtitle }}">
                                                {{ $slide->subtitle }}
                                            </div>
                                        </td>
                                        <td>
                                            @if ($slide->link)
                                                <a href="{{ $slide->link }}" target="_blank" rel="noopener"
                                                    class="table-link text-truncate d-inline-block"
                                                    title="{{ $slide->link }}">
                                                    {{ $slide->link }}
                                                </a>
                                            @endif
                                        </td>
                                        <td class="status-cell">
                                            @if ($slide->status)
                                                <span class="status-badge status-active">Active</span>
                                            @else
                                                <span class="status-badge status-inactive">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="action-cell">
                                            <div class="list-icon-function">
                                                <a href="{{ route('admin.slide.edit', ['id' => $slide->id]) }}"
                                                    title="Edit Slide">
                                                    <div class="item edit">
                                                        <i class="icon-edit-3"></i>
                                                    </div>
                                                </a>
                                                <form action="{{ route('admin.slide.delete', ['id' => $slide->id]) }}"
                                                    method="POST" class="d-inline delete-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="item text-danger delete"
                                                        title="Delete Slide">
                                                        <i class="icon-trash-2"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center empty-state-table">
                                            <div class="empty-icon">
                                                <i class="icon-image"></i>
                                            </div>
                                            <h5>No Slides Found</h5>
                                            <p>Start by creating your first slider banner.</p>
                                            <a href="{{ route('admin.slide.add') }}" class="btn btn-primary">
                                                <i class="icon-plus"></i> Add New Slide
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="divider"></div>

                    <div class="pagination-container">
                        {{ $slides->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/slides/index.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/admin/slides/index.js')
@endpush
