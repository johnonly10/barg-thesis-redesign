{{-- Banner with the page title and breadcrumb at the top of a customer page. --}}
@props(['title', 'breadcrumbs' => [], 'text' => null])

{{-- Also the title of the browser tab. --}}
@section('title', $title)

<header class="page-banner">
    <div class="container">
        <h1>{{ $title }}</h1>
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
