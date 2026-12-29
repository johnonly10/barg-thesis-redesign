@extends('layouts.admin')

@section('content')
    <x-admin.page-header title="Report Center" :crumbs="['Report Center' => null]" />

    @foreach ($groups as $group => $reports)
        <section class="report-group">
            <h2>{{ $group }}</h2>
            <ul class="report-list">
                @foreach ($reports as $key => $report)
                    <li>
                        <a href="{{ route('admin.report-center.show', $key) }}">
                            <span class="item-list__icon"><i class="{{ $report['icon'] }}" aria-hidden="true"></i></span>
                            <span><strong>{{ $report['title'] }}</strong><small>{{ $report['text'] }}</small></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <section class="report-group">
        <h2>Users and website</h2>
        <ul class="report-list">
            @foreach ([
                ['User registrations', 'New accounts per month, week and day.', 'icon-users', route('admin.report-user')],
                ['Sales charts', 'Order value of a year, month and week.', 'icon-bar-chart-2', route('admin.reports')],
                ['Sales statements', 'Statements per category with signatures.', 'icon-file-text', route('admin.report-statements')],
                ['Facility statements', 'Statements per facility with signatures.', 'icon-file-text', route('admin.facility-statement')],
                ['Visitor conversion', 'From a visit to an order or reservation.', 'icon-trending-up', route('admin.reports.conversions')],
            ] as [$title, $text, $icon, $url])
                <li>
                    <a href="{{ $url }}">
                        <span class="item-list__icon"><i class="{{ $icon }}" aria-hidden="true"></i></span>
                        <span><strong>{{ $title }}</strong><small>{{ $text }}</small></span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/reports/center.css')
@endpush
