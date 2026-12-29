@props([
    'title',
    // [label => url]; the last one is the current page and has no url
    'crumbs' => [],
])

@section('title', $title)

<div {{ $attributes->class('page-header') }}>
    <div>
        <h1 class="page-header__title">{{ $title }}</h1>
        <nav aria-label="Breadcrumb">
            <ol class="page-header__crumbs">
                <li><a href="{{ route('admin.index') }}">Dashboard</a></li>
                @foreach ($crumbs as $label => $url)
                    <li @if (!$url) aria-current="page" @endif>
                        @if ($url)
                            <a href="{{ $url }}">{{ $label }}</a>
                        @else
                            {{ $label }}
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    </div>

    @if ($slot->isNotEmpty())
        <div class="page-header__actions">{{ $slot }}</div>
    @endif
</div>
