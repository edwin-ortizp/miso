@if ($photo)
    <img src="{{ $photo }}" alt="" width="24" height="24" loading="lazy" decoding="async" referrerpolicy="no-referrer"
         class="purchase-product-thumbnail" x-data="{}" x-on:error="$el.hidden = true">
@endif
