@if(!$isStorefront || $colors->isNotEmpty() || $sizes->isNotEmpty())
    <div class="option-grid">
        @foreach(['Color' => $colors, 'Size' => $sizes] as $label => $options)
            @if($options->isNotEmpty())
                <div class="field">
                    <label for="hero{{ $label }}">{{ $label }} *</label>
                    <select id="hero{{ $label }}">
                        <option value="">Select {{ $label }}</option>
                        @foreach($options as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        @endforeach
    </div>
@endif

<div class="field">
    <label for="heroQty">Quantity</label>
    <div class="qty-box">
        <button type="button" id="qtyMinus" aria-label="Decrease quantity">−</button>
        <input type="number" id="heroQty" value="1" min="1" max="100">
        <button type="button" id="qtyPlus" aria-label="Increase quantity">+</button>
    </div>
</div>
