@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Edit Discount" :crumbs="['Discounts' => route('discounts.index'), 'Add New Discount' => null]" />

            <x-admin.discount-form :discount="$discount" :action="route('discounts.update', $discount)" />
        </div>
    </div>
@endsection
