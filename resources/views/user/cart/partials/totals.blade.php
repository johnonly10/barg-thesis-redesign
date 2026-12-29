{{-- What the customer pays, on the cart page, in the cart panel and at checkout. Data: CartService::summary(). --}}
@php($peso = fn ($amount) => '₱' . number_format($amount, 2))

<dl class="price-list">
    @if ($summary['savings'] > 0)
        <div><dt>Regular price</dt><dd>{{ $peso($summary['regular']) }}</dd></div>
    @endif
    @if ($summary['saleSavings'] > 0)
        <div class="price-list__saving"><dt>Sale</dt><dd>-{{ $peso($summary['saleSavings']) }}</dd></div>
    @endif
    @foreach ($summary['discounts'] as $discount)
        <div class="price-list__saving"><dt>{{ $discount['label'] }}</dt><dd>-{{ $peso($discount['amount']) }}</dd></div>
    @endforeach
    <div class="price-list__total"><dt>Total</dt><dd id="total">{{ $peso($summary['total']) }}</dd></div>
</dl>
@if ($summary['savings'] > 0)
    <p class="you-save">You save {{ $peso($summary['savings']) }}</p>
@endif
@if ($summary['coupon'] && $summary['couponError'])
    <p class="error-message" role="alert">Code {{ $summary['coupon'] }} is not used: {{ $summary['couponError'] }}</p>
@endif
