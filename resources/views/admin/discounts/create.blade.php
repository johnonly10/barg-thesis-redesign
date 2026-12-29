@extends('layouts.admin')
@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Add New Discount" :crumbs="['Discounts' => route('discounts.index'), 'Add New Discount' => null]" />

            <x-admin.discount-form :action="route('discounts.store')" />
        </div>
    </div>
@endsection
