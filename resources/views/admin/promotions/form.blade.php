@extends('layouts.admin')

@php
    $title = $promotion->exists ? 'Edit Promotion' : 'Add Promotion';
    $time = fn ($date) => $date?->timezone('Asia/Manila')->format('Y-m-d\TH:i');
    $chosen = array_map('intval', old('products', $promotion->exists ? $promotion->products()->pluck('products.id')->all() : []));
@endphp

@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header :title="$title" :crumbs="['Promotions' => route('admin.promotions.index'), $title => null]" />

            <form action="{{ $promotion->exists ? route('admin.promotions.update', $promotion) : route('admin.promotions.store') }}" method="POST"
                class="wg-box promotion-form" id="promotionForm" data-kind="{{ old('kind', $promotion->kind) }}">
                @csrf
                @if ($promotion->exists) @method('PUT') @endif

                <div class="promotion-form__grid">
                    <x-form.input name="name" label="Name shown to customers" :value="$promotion->name" maxlength="255" required />
                    <x-form.input name="description" label="Short text (optional)" :value="$promotion->description" maxlength="255" />
                    <div class="field-group">
                        <label class="form-label" for="kind">Kind</label>
                        <select class="form-select" name="kind" id="kind">
                            @foreach (\App\Models\Promotion::KINDS as $value => $label)
                                <option value="{{ $value }}" @selected(old('kind', $promotion->kind) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field-group">
                        <label class="form-label" for="discount_type">Discount</label>
                        <select class="form-select" name="discount_type" id="discount_type">
                            <option value="percent" @selected(old('discount_type', $promotion->discount_type) === 'percent')>Percentage (%)</option>
                            <option value="fixed" @selected(old('discount_type', $promotion->discount_type) === 'fixed')>Fixed amount (₱)</option>
                        </select>
                    </div>
                    <x-form.input name="value" label="Amount" type="number" step="0.01" min="0.01" :value="$promotion->value" required />
                    <x-form.input name="starts_at" label="Starts (empty: now)" type="datetime-local" :value="$time($promotion->starts_at)" />
                    <x-form.input name="ends_at" label="Ends (empty: no end)" type="datetime-local" :value="$time($promotion->ends_at)" />
                </div>

                <fieldset class="promotion-form__grid" data-for="coupon">
                    <legend>Rules of the code</legend>
                    <x-form.input name="code" label="Code" :value="$promotion->code" maxlength="40" />
                    <x-form.input name="min_spend" label="Minimum order (₱)" type="number" step="0.01" min="0" :value="$promotion->min_spend" />
                    <x-form.input name="min_orders" label="Picked-up orders needed (loyalty reward)" type="number" min="1" :value="$promotion->min_orders" />
                    <x-form.input name="usage_limit" label="Total uses" type="number" min="1" :value="$promotion->usage_limit" />
                    <x-form.input name="per_user_limit" label="Uses per customer" type="number" min="1" :value="$promotion->per_user_limit" />
                    <label class="promotion-form__check">
                        <input type="checkbox" name="first_order_only" value="1" @checked(old('first_order_only', $promotion->first_order_only))>
                        Only for a first order (welcome promotion)
                    </label>
                </fieldset>

                <fieldset data-for="sale bundle">
                    <legend>Products</legend>
                    <p data-for="sale">Without a product, the sale counts for the whole shop. A fixed amount is taken off every piece.</p>
                    <p data-for="bundle">The discount is given for every complete set in the cart.</p>
                    <input type="search" class="form-control mb-2" id="productSearch" placeholder="Find a product" aria-label="Find a product">
                    <div class="promotion-form__products">
                        @foreach ($products as $product)
                            <label class="promotion-form__check">
                                <input type="checkbox" name="products[]" value="{{ $product->id }}" @checked(in_array($product->id, $chosen))>
                                <span>{{ $product->name }} <small>{{ $product->category?->name }}</small></span>
                            </label>
                        @endforeach
                    </div>
                    @error('products')<p class="error-message" role="alert">{{ $message }}</p>@enderror
                </fieldset>

                <label class="promotion-form__check">
                    <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $promotion->is_active)> Active
                </label>
                <label class="promotion-form__check">
                    <input type="checkbox" name="is_featured" value="1" @checked($errors->any() ? old('is_featured') : $promotion->is_featured)>
                    Advertise it on the homepage, and a code also in the cart and account
                </label>

                <div class="form-actions">
                    <a href="{{ route('admin.promotions.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Promotion</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/promotions/form.css')
@endpush

@push('scripts')
    @vite('resources/js/pages/admin/promotions/form.js')
@endpush
