@props(['discount' => null, 'action', 'method' => 'POST'])

    @vite('resources/css/pages/components/admin/discount-form.css')

<div class="discount-form-container">
    <form id="discountForm" action="{{ $action }}" method="POST">
        @csrf
        @if ($discount)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div class="field-group">
                <label class="field-label">
                    Discount Name
                    <span class="required-asterisk">*</span>
                </label>
                <input class="field-input" type="text" placeholder="Enter discount name" name="name" id="name"
                    value="{{ old('name', $discount->name ?? '') }}" required>
                @error('name')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>
            <div class="field-group">
                <label class="field-label">
                    Discount Percent
                    <span class="required-asterisk">*</span>
                </label>
                <input class="field-input" type="number" step="0.01" min="0" max="100"
                    placeholder="0.00" name="percent" id="percent"
                    value="{{ old('percent', $discount->percent ?? '') }}" required>
                @error('percent')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="checkbox-group">
            <input class="checkbox-input" type="checkbox" id="requires_proof" name="requires_proof" value="1"
                {{ old('requires_proof', $discount->requires_proof ?? false) ? 'checked' : '' }}>
            <label class="checkbox-label" for="requires_proof">
                Requires ID/Proof upload
            </label>
        </div>

        <div class="checkbox-group">
            <input class="checkbox-input" type="checkbox" id="active" name="active" value="1"
                {{ old('active', $discount->active ?? true) ? 'checked' : '' }}>
            <label class="checkbox-label" for="active">
                Active
            </label>
        </div>

        <div class="form-actions">
            <a href="{{ route('discounts.index') }}" class="tf-button style-2">
                Cancel
            </a>
            <button type="submit" class="tf-button" id="submitDiscountBtn" {{ $discount ? '' : 'disabled' }}>
                {{ $discount ? 'Update Discount' : 'Create Discount' }}
            </button>
        </div>
    </form>
</div>

@push('scripts')
    @vite('resources/js/pages/components/admin/discount-form.js')
@endpush
