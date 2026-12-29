{{-- Pictures with thumbnails and a full-screen view; behaviour in resources/js/components/gallery.js.
     originals: larger files of the same pictures, only loaded for the full-screen view. --}}
@props(['images', 'name', 'originals' => null])

@php
    $images = collect($images)->values();
    $originals = collect($originals ?? $images)->values();
@endphp

<div class="gallery" data-gallery>
    <div class="gallery__main">
        <button type="button" class="gallery__open" data-bs-toggle="modal" data-bs-target="#imageModal"
            aria-label="View picture in full size">
            <img src="{{ $images->first() }}" alt="{{ $name }}" data-gallery-image>
        </button>
        @if ($images->count() > 1)
            <button type="button" class="gallery__arrow" data-step="-1" aria-label="Previous picture">
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>
            <button type="button" class="gallery__arrow" data-step="1" aria-label="Next picture">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    @if ($images->count() > 1)
        <div class="gallery__thumbs">
            @foreach ($images as $index => $image)
                <button type="button" data-index="{{ $index }}" data-original="{{ $originals[$index] }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"
                    aria-label="Picture {{ $loop->iteration }}">
                    <img src="{{ $image }}" alt="" loading="lazy">
                </button>
            @endforeach
        </div>
    @endif

    <div class="modal fade gallery-modal" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="imageModalLabel">{{ $name }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img src="{{ $originals->first() }}" alt="{{ $name }}" loading="lazy" data-gallery-original>
                    @if ($images->count() > 1)
                        <button type="button" class="gallery__arrow" data-step="-1" aria-label="Previous picture">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="gallery__arrow" data-step="1" aria-label="Next picture">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
                <div class="modal-footer"><span data-gallery-counter>1 of {{ $images->count() }}</span></div>
            </div>
        </div>
    </div>
</div>
