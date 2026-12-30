{{-- Page title and breadcrumb of a customer page; `compact` when the page shows its name further down. --}}
@props(['title', 'breadcrumbs' => [], 'text' => null, 'compact' => false])

{{-- Also the title of the browser tab. --}}
@section('title', $title)

<header @class(['page-banner', 'page-banner--compact' => $compact])>
    <div class="container">
        <h1 @class(['visually-hidden' => $compact])>{{ $title }}</h1>
        @if ($text)
            <p class="page-banner__text">{{ $text }}</p>
        @endif
        @if (count($breadcrumbs))
            <nav aria-label="Breadcrumb">
                <ol>
                    @foreach ($breadcrumbs as $breadcrumb)
                        @if (is_array($breadcrumb) && isset($breadcrumb['url']))
                            <li><a href="{{ $breadcrumb['url'] }}">{{ $breadcrumb['label'] }}</a></li>
                        @else
                            <li aria-current="page">{{ is_array($breadcrumb) ? $breadcrumb['label'] : $breadcrumb }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>
</header>
