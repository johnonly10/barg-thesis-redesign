{{-- Panel with one chart. The data comes from page.charts[name], see js/modules/charts.js. --}}
@props(['title', 'name', 'hint' => null, 'report' => null, 'empty' => 'There is no data for this period.'])

<section {{ $attributes->class('wg-box') }}>
    <div class="panel-heading">
        <div>
            <h2>{{ $title }}</h2>
            @if ($hint)
                <p class="panel-heading__hint">{{ $hint }}</p>
            @endif
        </div>
        @if ($report)
            <a class="btn btn-sm btn-outline-secondary" href="{{ $report }}" aria-label="{{ $title }}: open the report">Report</a>
        @endif
    </div>
    <div class="chart" data-chart="{{ $name }}" data-empty="{{ $empty }}"></div>
    {{ $slot }}
</section>
