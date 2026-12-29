@extends('layouts.admin')

@section('content')
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <x-admin.page-header title="Visitor Conversion" :crumbs="['Visitor Conversion' => null]">
                <form action="{{ route('admin.reports.conversions') }}" method="GET">
                    <select name="days" class="form-select" aria-label="Period" onchange="this.form.submit()">
                        @foreach ($periods as $value => $label)
                            <option value="{{ $value }}" @selected($value === $days)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </x-admin.page-header>

            <div class="stat-grid">
                <x-stat-card label="Visits" :value="number_format($visits)" icon="icon-users" />
                @foreach ($others as $label => $total)
                    <x-stat-card :label="$label" :value="number_format($total)" icon="icon-activity" tone="info" />
                @endforeach
            </div>

            @foreach ($funnels as $title => $steps)
                <div class="wg-box">
                    <h2>{{ $title }}</h2>
                    <div class="table-responsive">
                        <table class="table funnel">
                            <thead><tr><th>Step</th><th>Visits</th><th>Share of the first step</th><th>Left before this step</th></tr></thead>
                            <tbody>
                                @foreach ($steps as $step)
                                    <tr>
                                        <td>{{ $step['label'] }}</td>
                                        <td><strong>{{ number_format($step['visits']) }}</strong></td>
                                        <td><span class="funnel__bar" style="--share: {{ $step['share'] }}%"></span> {{ $step['share'] }}%</td>
                                        <td>{{ $step['left'] === null ? '—' : $step['left'] . '%' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="funnel-lists">
                <div class="wg-box">
                    <h2>Top Searches</h2>
                    <ul>
                        @forelse ($searches as $search)
                            <li><span>{{ $search['term'] }} @if (!$search['found'])<span class="badge bg-warning">Nothing found</span>@endif</span><strong>{{ $search['total'] }}</strong></li>
                        @empty
                            <li>No searches in this period.</li>
                        @endforelse
                    </ul>
                </div>
                @foreach (['Most Viewed Products' => $products, 'Most Viewed Facilities' => $facilities] as $title => $list)
                    <div class="wg-box">
                        <h2>{{ $title }}</h2>
                        <ul>
                            @forelse ($list as $name => $total)
                                <li><span>{{ $name }}</span><strong>{{ $total }}</strong></li>
                            @empty
                                <li>No visits in this period.</li>
                            @endforelse
                        </ul>
                    </div>
                @endforeach
            </div>

            <p class="mt-3">Visits are counted without names, and administrators and search engines are left out. A visit ends when the visitor signs out or the session expires.</p>
        </div>
    </div>
@endsection

@push('styles')
    @vite('resources/css/pages/admin/reports/conversions.css')
@endpush
