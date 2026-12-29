    {{-- category-add.blade.php --}}
    @extends('layouts.admin')
    @section('content')
        <div class="main-content-inner">
            <!-- main-content-wrap -->
            <div class="main-content-wrap">
                <x-admin.page-header title="Add Category" :crumbs="['Categories' => route('admin.categories'), 'New Category' => null]" />
                <x-admin.category-form :action="route('admin.category.store')" method="POST" :parentCategories="$parentCategories" buttonText="Create Category" />
            </div>
        </div>
    @endsection
