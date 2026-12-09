    <x-ui.form-dialog :open="$showForm" close="closeForm" submit-action="savePrice" id="compare-price-dialog"
                      title="Registrar precio" icon="bi-receipt">
        <div class="d-flex flex-column gap-3">
            <x-ui.select name="priceVariantId" label="Variante" :required="true" :options="$variantOptions->all()" :selected="$priceVariantId" wire:model="priceVariantId" />
            <x-ui.select name="priceStoreId" label="Tienda" :required="true" placeholder="Elige la tienda" :options="$storeOptions->all()" :selected="$priceStoreId"
                         help="¿No está? Agrégala desde el menú ⋮ › Tiendas." wire:model="priceStoreId" />
            <div class="md-field-pair">
                <x-ui.field name="priceAmount" label="Precio" type="number" step="0.01" min="0" :required="true" wire:model="priceAmount" />
                <x-ui.field name="priceDate" label="Fecha" type="date" :required="true" wire:model="priceDate" />
            </div>
            <x-ui.select name="priceSource" label="Fuente" :options="\App\Models\ShoppingItemPrice::SOURCES" :selected="$priceSource" wire:model="priceSource"
                         help="Un precio de ticket queda verificado." />
            <label class="md-checkbox"><input type="checkbox" wire:model="pricePaid"> Es el precio que pagué en una compra</label>
        </div>
    </x-ui.form-dialog>
