@extends('layouts.admin')

@php
    use App\Support\Reports\ReportFormat;

    $usesDates = in_array('dates', $definition['filters']);
    $address = request()->except(array_merge(['report'], array_filter(array_keys(request()->query()), fn ($name) => str_starts_with($name, 'page'))));
@endphp

@section('content')
    <x-admin.page-header :title="$document->title" :crumbs="['Report Center' => route('admin.report-center.index'), $definition['title'] => null]">
        <a class="btn btn-outline-secondary" href="{{ route('admin.report-center.csv', ['report' => $key] + $address) }}"><i class="icon-download"></i> CSV</a>
        <a class="btn btn-primary" href="{{ route('admin.report-center.pdf', ['report' => $key] + $address) }}" target="_blank" rel="noopener"><i class="icon-printer"></i> PDF</a>
    </x-admin.page-header>

    @if ($definition['filters'])
        <form class="filter-bar" method="GET" action="{{ route('admin.report-center.show', $key) }}">
            @if ($usesDates)
                <x-admin.range-filter :range="$filters->range" />
            @endif
            @foreach ($options as $name => $option)
                <div class="field-group">
                    <label class="form-label" for="{{ $name }}">{{ $option['label'] }}</label>
                    <select id="{{ $name }}" name="{{ $name }}" class="form-select">
                        <option value="">All</option>
                        @foreach ($option['values'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div class="filter-bar__buttons">
                <button class="btn btn-primary" type="submit">Apply</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.report-center.show', $key) }}">Reset</a>
            </div>
        </form>
    @endif

    <p class="report-period">{{ $document->period }}@foreach ($document->filters as $label => $value) · {{ $label }}: {{ $value }}@endforeach</p>

    <dl class="report-stats">
        @foreach ($document->summary as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>

    @if ($document->findings)
        <section class="wg-box mb-4">
            <div class="panel-heading"><h2>Key findings</h2></div>
            <ul class="report-findings">
                @foreach ($document->findings as $finding)
                    <li>{{ $finding }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($document->chart)
        <section class="wg-box mb-4">
            <div class="chart" data-chart="report" data-empty="There is nothing to show in a chart for this period."></div>
        </section>
    @endif

    @foreach ($document->sections as $index => $section)
        <section class="wg-box mb-4" id="table-{{ $index }}">
            <div class="panel-heading">
                <h2>{{ $section['title'] }}</h2>
                <span class="note-text">{{ ReportFormat::count($section['rows']->count(), 'row') }}</span>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            @foreach ($section['columns'] as $column)
                                <th @class(['num' => ReportFormat::isNumeric($column['type'])])>{{ $column['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pages[$index] as $row)
                            <tr>
                                @foreach ($section['columns'] as $name => $column)
                                    <td @class(['num' => ReportFormat::isNumeric($column['type']), 'nowrap' => str_starts_with($column['type'], 'date')])>
                                        @if ($column['type'] === 'status' && filled($row[$name] ?? null))
                                            <x-report-status :status="$row[$name]" />
                                        @else
                                            {{ ReportFormat::value($row[$name] ?? null, $column['type']) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($section['columns']) }}"><x-empty-state title="No records" icon="icon-file-text" :text="$section['empty']" /></td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($section['totals'] && $section['rows']->isNotEmpty())
                        <tfoot>
                            <tr>
                                @foreach ($section['columns'] as $name => $column)
                                    <td @class(['num' => ReportFormat::isNumeric($column['type'])]) @if (!$loop->first && !isset($section['totals'][$name])) data-empty @else data-label="{{ $column['label'] }}" @endif>
                                        {{ $loop->first ? 'Total' : (isset($section['totals'][$name]) ? ReportFormat::value($section['totals'][$name], $column['type']) : '') }}
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            {{ $pages[$index]->withQueryString()->fragment("table-$index")->links('pagination::bootstrap-5') }}
        </section>
    @endforeach

    @foreach ($document->notes as $note)
        <p class="note-text">{{ $note }}</p>
    @endforeach
@endsection

@push('styles')
    @vite('resources/css/pages/admin/reports/center.css')
@endpush

@push('scripts')
    @pageData(['charts' => $document->chart ? ['report' => $document->chart] : null])
    @vite('resources/js/pages/admin/reports/center.js')
@endpush
