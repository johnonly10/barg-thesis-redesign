@php
    $role = Auth::user()->utype;
    $sections = array_filter(config('navigation'), fn($section) => in_array($role, $section['roles']));
    $isActive = fn($item) => isset($item['route']) && request()->routeIs($item['route'], ...$item['active'] ?? []);
@endphp

<aside class="sidebar" id="sidebar" aria-label="Main menu">
    <a class="brand sidebar__brand" href="{{ route('admin.index') }}">
        <img src="{{ asset('images/logo/cvsu-logo.png') }}" alt="" width="38" height="38">
        <img src="{{ asset('images/logo/BaRG-logo.png') }}" alt="" width="38" height="38">
        <span>CvSU BaRG <small>{{ $role === 'DIR' ? 'Director' : 'Administration' }}</small></span>
    </a>

    <nav class="sidebar__nav">
        @foreach ($sections as $section)
            <button type="button" class="sidebar__heading" data-sidebar-section="{{ $section['heading'] }}" aria-expanded="true">
                <span>{{ $section['heading'] }}</span>
                <i class="icon-chevron-down" aria-hidden="true"></i>
            </button>
            <ul>
                @foreach ($section['items'] as $item)
                    @php($open = collect($item['children'] ?? [])->contains($isActive))
                    <li>
                        @isset($item['children'])
                            <button type="button" class="sidebar__link {{ $open ? 'is-active' : '' }}" data-sidebar-group
                                aria-expanded="{{ $open ? 'true' : 'false' }}">
                                <i class="{{ $item['icon'] }}"></i>
                                <span>{{ $item['label'] }}</span>
                                <i class="icon-chevron-down"></i>
                            </button>
                            <ul class="sidebar__children" @if (!$open) hidden @endif>
                                @foreach ($item['children'] as $child)
                                    <li>
                                        <a href="{{ route($child['route']) }}"
                                            class="sidebar__link {{ $isActive($child) ? 'is-active' : '' }}"
                                            @if ($isActive($child)) aria-current="page" @endif>
                                            <span>{{ $child['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <a href="{{ route($item['route']) }}"
                                class="sidebar__link {{ $isActive($item) ? 'is-active' : '' }}"
                                @if ($isActive($item)) aria-current="page" @endif>
                                <i class="{{ $item['icon'] }}"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endisset
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>
</aside>
