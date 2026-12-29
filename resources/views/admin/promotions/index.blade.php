@extends('layouts.admin')

@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Promotions" :crumbs="['Promotions' => null]">
                <a class="btn btn-primary" href="{{ route('admin.promotions.create') }}"><i class="icon-plus"></i> Add Promotion</a>
            </x-admin.page-header>
            <x-flash />

            <div class="wg-box">
                @if ($promotions->isEmpty())
                    <x-empty-state icon="icon-tag" title="No promotions yet" text="Sales, bundles and coupon codes that you add are used in the shop right away." />
                @else
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr><th>Name</th><th>Kind</th><th>Discount</th><th>Period</th><th>Used</th><th>Status</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($promotions as $promotion)
                                    @php($period = collect([$promotion->starts_at, $promotion->ends_at])->map(fn ($date) => $date?->timezone('Asia/Manila')->format('M j, Y g:i A')))
                                    <tr>
                                        <td><strong>{{ $promotion->name }}</strong>
                                            @if ($promotion->code)<br><code>{{ $promotion->code }}</code>@endif</td>
                                        <td>{{ ucfirst($promotion->kind) }}
                                            @if ($promotion->kind !== 'coupon')<br><small>{{ $promotion->products_count ? $promotion->products_count . ' products' : 'All products' }}</small>@endif</td>
                                        <td>{{ $promotion->valueLabel() }}</td>
                                        <td>{{ $period[0] ?? 'Now' }} – {{ $period[1] ?? 'no end' }}</td>
                                        <td>@if ($promotion->kind === 'sale') In item prices @else {{ $promotion->uses }} (₱{{ number_format($promotion->given ?? 0, 2) }}) @endif</td>
                                        <td><span class="badge bg-{{ ['Running' => 'success', 'Scheduled' => 'primary'][$promotion->status()] ?? 'secondary' }}">{{ $promotion->status() }}</span></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('admin.promotions.edit', $promotion) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                                                <form action="{{ route('admin.promotions.toggle', $promotion) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="btn btn-secondary btn-sm">{{ $promotion->is_active ? 'Switch Off' : 'Switch On' }}</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $promotions->links('pagination::bootstrap-5') }}
                @endif
            </div>
        </div>
    </div>
@endsection
