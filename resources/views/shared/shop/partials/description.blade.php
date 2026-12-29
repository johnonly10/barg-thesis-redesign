{{-- Plain text of a product: a line with a colon is a heading with a list, any other line a paragraph. --}}
@php($lines = collect(explode("\n", $description ?? ''))->map(fn ($line) => trim($line))->filter())

@forelse ($lines as $line)
    @if (str_contains($line, ':') && !(str_ends_with($line, '.') && strlen($line) > 1))
        @php([$title, $specs] = array_map('trim', explode(':', $line, 2)))
        <h3>{{ $title }}:</h3>
        <ul>
            @foreach (array_filter(array_map('trim', explode(',', $specs))) as $spec)
                <li>{{ preg_replace('/^[a-zA-Z]\.\s*/', '', $spec) }}</li>
            @endforeach
        </ul>
    @else
        <p>{{ $line }}</p>
    @endif
@empty
    <p>No description available.</p>
@endforelse
