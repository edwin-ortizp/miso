@if ($preview = \App\Services\Meal\CatalogPhotoUrl::display(is_string($url) ? trim($url) : null))
    <div wire:key="photo-preview-{{ sha1($preview) }}" x-data="{ failed: false }" aria-live="polite">
        <img src="{{ $preview }}" width="72" height="72" alt="Vista previa de la foto" referrerpolicy="no-referrer"
             class="purchase-product-thumbnail catalog-photo-preview" x-show="!failed" x-on:error="failed = true">
        <p class="md-supporting-text" x-cloak x-show="failed">No se pudo mostrar la foto. Revisa el enlace.</p>
    </div>
@endif
