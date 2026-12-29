{{-- Capacity of a facility or room. The booking scripts read .capacity-card and .capacity-value. --}}
@props(['value', 'icon' => 'fa-users', 'label' => 'Capacity:', 'sex' => null])

<div class="capacity-card">
    <i class="fa {{ $icon }}" aria-hidden="true"></i>
    <span>{{ $label }}</span>
    @if ($sex)
        <span class="badge bg-info">{{ $sex === 'all' ? 'All Sex' : ucfirst($sex) . ' Only' }}</span>
    @endif
    <strong class="capacity-value">{{ $value }}</strong>
</div>
