{{-- Month, week and year filter shown above the charts of the sales and user reports. --}}
@props(['action', 'months', 'weeks', 'years', 'month', 'week', 'year'])

<form action="{{ $action }}" method="GET" id="filter-form" class="period-filter">
    @csrf
    <select name="month" class="form-select" aria-label="Month">
        @foreach ($months as $option)
            <option value="{{ $option->id }}" @selected($option->id == data_get($month, 'id', $month))>{{ $option->name }}</option>
        @endforeach
    </select>
    <select name="week" class="form-select" aria-label="Week">
        @foreach ($weeks as $option)
            <option value="{{ $option->week_number }}" @selected($option->week_number == $week)>Week {{ $option->week_number }}</option>
        @endforeach
    </select>
    <select name="year" class="form-select" aria-label="Year">
        @foreach ($years as $option)
            <option value="{{ $option }}" @selected($option == $year)>{{ $option }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-primary"><i class="fas fa-filter" aria-hidden="true"></i>Filter</button>
</form>
