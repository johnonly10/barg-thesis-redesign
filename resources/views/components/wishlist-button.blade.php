{{-- Heart that saves a product. Visitors are sent to the sign-in page; administrators have no wishlist. --}}
@props(['product'])
@inject('catalog', 'App\Services\Shared\CatalogService')

@if (!Auth::check() || Auth::user()->utype === 'USR')
    @php($saved = $catalog->isSaved($product))
    <button type="button" {{ $attributes->class('wishlist-button') }} data-wishlist="{{ route('user.wishlist.toggle', $product) }}"
        data-login-url="{{ route('login') }}" data-name="{{ $product->name }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"
        aria-label="Save {{ $product->name }} to your wishlist">
        <i class="{{ $saved ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
    </button>
@endif
