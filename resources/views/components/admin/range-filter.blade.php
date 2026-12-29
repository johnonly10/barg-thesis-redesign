{{-- Period of a dashboard or report: a fixed period, or own dates. See js/modules/range-filter.js. --}}
@props(['range'])

<div {{ $attributes->class('range-filter') }} data-range-filter>
    <div class="field-group">
        <label class="form-label" for="range">Period</label>
        <select id="range" name="range" class="form-select">
            @foreach (App\Support\Reports\DateRange::PRESETS as $value => $label)
                <option value="{{ $value }}" @selected($range->preset === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field-group">
        <label class="form-label" for="from">From</label>
        <input type="date" id="from" name="from" class="form-control" value="{{ $range->dates()[0] }}">
    </div>
    <div class="field-group">
        <label class="form-label" for="to">To</label>
        <input type="date" id="to" name="to" class="form-control" value="{{ $range->dates()[1] }}">
    </div>
</div>
