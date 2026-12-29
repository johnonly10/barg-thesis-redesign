{{-- The page links bring their own "Showing …" text, but only when there is more than one page. --}}
@if ($products->total() && !$products->hasPages())
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <p class="mb-2">
            Showing {{ $products->firstItem() }} to {{ $products->lastItem() }} of {{ $products->total() }} results
        </p>
    </div>
@endif

{{ $products->withQueryString()->links('pagination::bootstrap-5') }}
