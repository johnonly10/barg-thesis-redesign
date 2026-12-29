{{-- Cart panel and quick view, filled on demand. --}}
<div class="offcanvas offcanvas-end drawer" tabindex="-1" id="cartDrawer" aria-labelledby="cartDrawerTitle" data-url="{{ route('cart.drawer') }}">
    <div class="offcanvas-header">
        <h2 id="cartDrawerTitle">Your Cart</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body" aria-live="polite"></div>
</div>

<div class="modal fade" id="quickView" tabindex="-1" aria-labelledby="quickViewTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <button type="button" class="btn-close quick-view__close" data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="modal-body"></div>
        </div>
    </div>
</div>
