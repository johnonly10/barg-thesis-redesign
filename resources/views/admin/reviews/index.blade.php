@extends('layouts.admin')

@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Reviews" :crumbs="['Reviews' => null]" />
            <x-flash />

            <div class="wg-box">
                @if ($reviews->isEmpty())
                    <x-empty-state icon="icon-star" title="No reviews yet" text="Customers can review products they picked up and facilities they used." />
                @else
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr><th>About</th><th>Customer</th><th>Rating</th><th>Comment</th><th>Date</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($reviews as $review)
                                    <tr>
                                        <td><strong>{{ $review->reviewable?->name ?? 'Deleted' }}</strong></td>
                                        <td>{{ $review->user?->name }}</td>
                                        <td>{{ $review->rating }} / 5</td>
                                        <td style="white-space: normal">{{ $review->comment ?? '—' }}</td>
                                        <td>{{ $review->updated_at->format('M j, Y') }}</td>
                                        <td>
                                            <form action="{{ route('admin.reviews.toggle', $review) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" class="btn btn-sm {{ $review->is_visible ? 'btn-secondary' : 'btn-primary' }}">{{ $review->is_visible ? 'Hide' : 'Show' }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $reviews->links('pagination::bootstrap-5') }}
                @endif
            </div>
        </div>
    </div>
@endsection
