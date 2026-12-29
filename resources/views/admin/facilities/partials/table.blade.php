@forelse ($facilities as $facility)
    <tr class="facility-row" data-href="{{ route('admin.facilities.show', $facility->id) }}"
        style="cursor: pointer;">
        <td class="facility-cell">
            @if ($facility->image)
                <img src="{{ asset('storage/' . $facility->image) }}" alt="{{ $facility->name }}" class="facility-img">
            @else
                <img src="{{ asset('images/upload/upload-1.png') }}" alt="No Image" class="facility-img">
            @endif
            <div class="facility-info position-relative">
                <a href="{{ route('admin.facilities.show', $facility->id) }}" class="body-title-2 facility-name"
                    data-id="{{ $facility->id }}">{{ $facility->name }}</a>
                <div class="facility-tooltip tooltip" id="facility-tooltip-{{ $facility->id }}">
                    <strong>Rules:</strong>
                    <span class="badge {{ $facility->rules_and_regulations ? 'badge-success' : 'badge-danger' }}">
                        {{ $facility->rules_and_regulations ? 'Available' : 'N/A' }}
                    </span>
                    <br>
                    <strong>Requirements:</strong>
                    <span class="badge {{ $facility->requirements ? 'badge-success' : 'badge-danger' }}">
                        {{ $facility->requirements ? 'Available' : 'N/A' }}
                    </span>
                </div>
            </div>
        </td>
        <td>{{ $facility->facility_type ? $facility->facility_type : 'N/A' }}</td>
        <td>
            @php $prices = $facility->prices ?? collect(); @endphp
            @if ($prices->count())
                <span class="">
                    {{ $prices[0]->price_type === 'individual' ? 'Individual' : 'Whole' }}:
                    ₱{{ number_format($prices[0]->value, 2) }}
                </span>
                @if ($prices->count() > 1)
                    <span class="badge badge-secondary price-tooltip-trigger" data-id="{{ $facility->id }}">
                        +{{ $prices->count() - 1 }} more
                        <span class="price-tooltip tooltip">
                            @foreach ($prices->slice(1) as $price)
                                <div>{{ $price->price_type === 'individual' ? 'Individual' : 'Whole' }}:
                                    ₱{{ number_format($price->value, 2) }}</div>
                            @endforeach
                        </span>
                    </span>
                @endif
            @else
                <span class="text-muted">N/A</span>
            @endif
        </td>
        <td>
            @php $attrs = $facility->facilityAttributes ?? collect(); @endphp
            @if ($attrs->count())
                <span class="">
                    {{ $attrs[0]->room_name }}@if ($attrs[0]->capacity)
                        <small>(Cap: {{ $attrs[0]->capacity }})</small>
                    @endif
                </span>
                @if ($attrs->count() > 1)
                    <span class="badge badge-secondary room-tooltip-trigger" data-id="{{ $facility->id }}">
                        +{{ $attrs->count() - 1 }} more
                        <span class="room-tooltip tooltip">
                            @foreach ($attrs->slice(1) as $attr)
                                <div>{{ $attr->room_name }}@if ($attr->capacity)
                                        <small>(Cap: {{ $attr->capacity }})</small>
                                    @endif
                                </div>
                            @endforeach
                        </span>
                    </span>
                @endif
            @endif
        </td>
        <td><x-status-badge :status="$facility->status" /></td>
        <td>
            <div class="list-icon-function">
                <a class="item" href="{{ route('admin.facilities.show', $facility->id) }}" title="Details" aria-label="Details of {{ $facility->name }}"><i class="icon-eye"></i></a>
                <a href="{{ route('admin.facilities.edit', ['id' => $facility->id]) }}">
                    <div class="item edit">
                        <i class="icon-edit-3"></i>
                    </div>
                </a>
                <form action="{{ route('admin.facilities.archive', ['id' => $facility->id]) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <div class="item text-warning archive">
                        <i class="icon-archive"></i>
                    </div>
                </form>
            </div>
        </td>
    </tr>
    @empty
        <tr>
            <td colspan="6" class="text-center">No facilities found.</td>
        </tr>
    @endforelse

    @vite('resources/css/pages/admin/facilities/partials/table.css')
