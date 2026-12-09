<span class="purchase-product-thumbnail-row">
    @if ($variant->photo_path || $variant->photo_url)
        @include('livewire.meal.purchase-thumbnail', ['photo' => \App\Services\Meal\PurchaseThumbnail::url($product, $variant)])
    @endif
    <span>{{ $variant->label($product->base_unit) }}
        @if ($variant->is_preferred)<span class="md-table__meta">Preferida</span>@endif
    </span>
</span>
