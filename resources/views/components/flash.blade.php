{{-- Message that a controller sent with a redirect. --}}
@foreach (['success' => 'success', 'status' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
    @if (is_string(session($key)))
        <div class="alert alert-{{ $type }} alert-dismissible fade show" role="{{ $type === 'danger' ? 'alert' : 'status' }}">
            <i class="fas {{ $type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' }} mt-1" aria-hidden="true"></i>
            <div>{{ session($key) }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
