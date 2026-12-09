    <x-ui.form-dialog :open="$showForm" close="closeForm" submit-action="save" id="ingredient-dialog" :initial-section="$initialSection ?? 'basic'"
                      :title="$editingId ? 'Editar ingrediente' : 'Agregar ingrediente'" icon="bi-basket"
                      :submit="$editingId ? 'Actualizar' : 'Guardar'"
                      :sections="[
                          'basic' => ['label' => 'Información básica', 'icon' => 'bi-basket', 'error' => $errors->hasAny(['name', 'baseUnit', 'gramsPerPiece', 'photoUrl'])],
                          'inventory' => ['label' => 'Inventario', 'icon' => 'bi-box-seam', 'error' => $errors->hasAny(['stock', 'stockReason', 'inventory', 'minStock', 'toBuy'])],
                          'nutrition' => ['label' => 'Nutrición', 'icon' => 'bi-fire', 'error' => $errors->hasAny(['kcal', 'protein', 'carbs', 'fat'])],
                          'variants' => ['label' => 'Variantes', 'icon' => 'bi-box', 'error' => $errors->has('variants') || $errors->has('variants.*')],
                          'prices' => ['label' => 'Precios por tienda', 'icon' => 'bi-shop', 'error' => $errors->has('prices.*')],
                          'aliases' => ['label' => 'Alias y equivalencias', 'icon' => 'bi-tags', 'error' => $errors->has('aliases') || $errors->has('aliases.*')],
                      ]">
        @php
            $unitShort = ['g' => 'g', 'ml' => 'ml', 'unit' => 'und'][$baseUnit] ?? '';
            $nutritionBasis = ['g' => 'por 100 g', 'ml' => 'por 100 ml', 'unit' => 'por unidad'][$baseUnit] ?? '';
        @endphp
        <x-ui.form-dialog-section name="basic" title="Información básica" description="El nombre es el producto genérico, sin marca ni tamaño: «Aceite vegetal», no «Aceite Imatá 900 ml».">
            <div class="d-flex flex-column gap-3">
                <x-ui.field name="name" label="Nombre" :required="true" wire:model.live.debounce.400ms="name" />
                @if ($nameSuggestions->isNotEmpty())
                    <p class="md-supporting-text ingredient-similar" role="status">
                        <i class="bi bi-info-circle" aria-hidden="true"></i> Ya tienes productos parecidos: {{ $nameSuggestions->implode(', ') }}.
                    </p>
                @endif
                <div class="md-field-pair">
                    <x-ui.combobox name="categoryId" label="Categoría" placeholder="Sin categoría" :options="$this->categoryOptions" wire:model="categoryId" />
                    <x-ui.select name="baseUnit" label="Unidad base" placeholder="Elige g, ml o unidad" :required="true"
                                 :options="\App\Models\ShoppingItem::BASE_UNITS" :selected="$baseUnit" :disabled="$baseUnitLocked"
                                 :help="$baseUnitLocked ? 'La unidad base no cambia una vez definida.' : 'Todo lo de este producto se guarda en esta unidad.'"
                                 wire:model.live="baseUnit" />
                </div>
                <x-ui.category-select name="storageLocationId" label="Ubicación habitual" placeholder="Sin ubicación" icon="bi-geo-alt" :options="$this->storageLocationOptions()" :selected="$storageLocationId" wire:model="storageLocationId" />
                <x-ui.multi-select name="taxIds" label="Impuestos habituales (opcional)" :live="false" allLabel="Sin impuestos"
                                   :options="\App\Services\Meal\ProductTaxes::options($taxIds)" icon="bi-percent" />
                <p class="md-supporting-text">Se precargan en tus facturas; puedes cambiarlos en cada compra.</p>
                <div class="catalog-photo-field">
                    <x-ui.field name="photoUrl" label="Enlace de la foto" help="Pega la URL de una imagen. Si una variante no tiene foto propia, se usa esta." wire:model.live.blur="photoUrl" />
                    @include('livewire.meal.catalog-photo-preview', ['url' => $photoUrl])
                </div>
                @if ($baseUnit === 'g')
                    <x-ui.field name="gramsPerPiece" label="Gramos por pieza (opcional)" type="number" step="0.001" min="0"
                                help="Para productos que se compran por peso pero se cuentan por pieza, como el aguacate." wire:model="gramsPerPiece" />
                @endif
            </div>
        </x-ui.form-dialog-section>

        <x-ui.form-dialog-section name="inventory" title="Inventario" :description="$unitShort ? 'Cantidades en '.$unitShort.'.' : 'Elige primero la unidad base.'">
            <div class="d-flex flex-column gap-3">
                <div class="md-field-pair">
                    <x-ui.field name="stock" label="Existencias contadas" help="Reemplaza el total y registra la diferencia." type="number" step="0.001" min="0" max="999999999.999" :error="$errors->first('inventory') ?: null" wire:model.live.debounce.250ms="stock" />
                    @if ($editingId && $originalStock !== null && (float) $stock !== (float) $originalStock)
                        <x-ui.field name="stockReason" label="Motivo del cambio" help="Si lo dejas vacío, se registra como Conteo físico." maxlength="1000" wire:model="stockReason" />
                    @endif
                    <x-ui.field name="minStock" label="Stock mínimo" type="number" step="0.001" min="0" wire:model="minStock" />
                </div>
                @if ($purchaseHistory)
                    <div class="md-body-medium">
                        @if ($purchaseHistory['last_purchase'])
                            <p>Última compra: {{ \Carbon\Carbon::parse($purchaseHistory['last_purchase']['purchased_at'])->format('d/m/Y H:i') }} · {{ $purchaseHistory['last_purchase']['store'] ?? 'Sin tienda' }} · Precio por paquete: {{ $purchaseHistory['last_purchase']['unit_price'] === null ? 'Sin precio' : '$'.number_format((float) $purchaseHistory['last_purchase']['unit_price'], 2, ',', '.') }}</p>
                        @else
                            <p>Sin compras registradas.</p>
                        @endif
                        <p>Compras en 30 / 60 / 90 días: {{ implode(' / ', $purchaseHistory['counts']) }}</p>
                    </div>
                @endif
                <div class="md-field-pair">
                    <x-ui.field name="toBuy" label="Por comprar (paquetes)" type="number" step="0.001" min="0" wire:model="toBuy" />
                    <x-ui.field name="consumeBy" label="Consumir antes" type="date" wire:model="consumeBy" />
                </div>
                <x-ui.switch name="nextPurchase" label="Incluir en lista de compras" wire:model="nextPurchase" />
            </div>
        </x-ui.form-dialog-section>

        <x-ui.form-dialog-section name="nutrition" title="Nutrición" :description="$nutritionBasis ? 'Valores '.$nutritionBasis.'. Las recetas los usan para calcular sus calorías.' : 'Elige primero la unidad base.'">
            <div class="d-flex flex-column gap-3">
                <div class="md-field-pair">
                    <x-ui.field name="kcal" label="Calorías (kcal)" type="number" step="0.01" min="0" wire:model="kcal" />
                    <x-ui.field name="protein" label="Proteína (g)" type="number" step="0.01" min="0" wire:model="protein" />
                </div>
                <div class="md-field-pair">
                    <x-ui.field name="carbs" label="Carbohidratos (g)" type="number" step="0.01" min="0" wire:model="carbs" />
                    <x-ui.field name="fat" label="Grasa (g)" type="number" step="0.01" min="0" wire:model="fat" />
                </div>
            </div>
        </x-ui.form-dialog-section>

        <x-ui.form-dialog-section name="variants" title="Variantes" description="Cada variante es una marca, empaque y contenido concretos.">
            <datalist id="ingredient-brands-list">
                @foreach ($brands as $brandName)<option value="{{ $brandName }}">@endforeach
            </datalist>
            @error('variants')<p class="md-supporting-text" role="alert">{{ $message }}</p>@enderror
            <div class="ingredient-rows">
                @forelse ($variants as $index => $variant)
                    <article class="ingredient-row" wire:key="variant-{{ $variant['key'] }}">
                        <div class="ingredient-row__fields ingredient-row__fields--variant">
                            <x-ui.field name="variants.{{ $index }}.brand" label="Marca" id="var-brand-{{ $index }}" list="ingredient-brands-list" autocomplete="off" wire:model="variants.{{ $index }}.brand" />
                            <x-ui.field name="variants.{{ $index }}.flavor" label="Sabor" id="var-flavor-{{ $index }}" maxlength="60" wire:model="variants.{{ $index }}.flavor" />
                            <x-ui.select name="variants.{{ $index }}.packaging" label="Empaque" id="var-pack-{{ $index }}" placeholder="Sin definir"
                                         :options="\App\Models\ShoppingItemVariant::PACKAGINGS" :selected="$variant['packaging']" wire:model="variants.{{ $index }}.packaging" />
                            <x-ui.field name="variants.{{ $index }}.content" label="Contenido" type="number" step="0.001" min="0" id="var-content-{{ $index }}" wire:model="variants.{{ $index }}.content" />
                            <x-ui.select name="variants.{{ $index }}.content_unit" label="Unidad" id="var-content-unit-{{ $index }}"
                                         :options="\App\Livewire\Meal\MealIngredients::CONTENT_UNITS[$baseUnit] ?? []" :selected="$variant['content_unit']" :disabled="$baseUnit === ''"
                                         wire:model="variants.{{ $index }}.content_unit" />
                        </div>
                        <button wire:click="removeVariant({{ $index }})" type="button" class="md-btn-icon md-btn-icon--small md-btn-danger ingredient-row__remove" aria-label="Quitar variante {{ $index + 1 }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                        <x-ui.inline-fields class="ingredient-row__meta" :open="$errors->hasAny(['variants.'.$index.'.units_per_pack', 'variants.'.$index.'.barcode', 'variants.'.$index.'.kcal', 'variants.'.$index.'.photo_url'])"
                                            :summary="['Unidades: '.($variant['units_per_pack'] ?: 'Sin definir'), 'Kcal: '.(filled($variant['kcal']) ? $variant['kcal'] : 'Sin definir'), 'Código: '.($variant['barcode'] ?: 'Sin definir'), filled($variant['photo_url'] ?? null) ? 'Foto: con enlace' : 'Agregar foto']">
                            <x-ui.field name="variants.{{ $index }}.units_per_pack" label="Unidades por paquete" type="number" min="1" id="var-units-{{ $index }}" wire:model.blur="variants.{{ $index }}.units_per_pack" />
                            <x-ui.field name="variants.{{ $index }}.kcal" label="Kcal propias ({{ $nutritionBasis ?: 'por unidad base' }})" type="number" step="0.01" min="0" id="var-kcal-{{ $index }}" wire:model.blur="variants.{{ $index }}.kcal" />
                            <x-ui.field name="variants.{{ $index }}.barcode" label="Código de barras" id="var-barcode-{{ $index }}" wire:model.blur="variants.{{ $index }}.barcode" />
                            <div class="catalog-photo-field">
                                <x-ui.field name="variants.{{ $index }}.photo_url" label="Enlace de la foto de esta variante" id="var-photo-{{ $index }}" wire:model.live.blur="variants.{{ $index }}.photo_url" />
                                @include('livewire.meal.catalog-photo-preview', ['url' => $variant['photo_url'] ?? null])
                            </div>
                            <x-slot:aside><label class="ingredient-row__check"><input type="checkbox" class="md-checkbox" wire:model="variants.{{ $index }}.is_preferred"> Preferida</label></x-slot:aside>
                        </x-ui.inline-fields>
                    </article>
                @empty
                    <div class="md-form-empty"><i class="bi bi-box" aria-hidden="true"></i><p>No hay variantes registradas. Agrega una para guardar marca, contenido y precios.</p></div>
                @endforelse
            </div>
            <button wire:click="addVariant" type="button" class="md-btn-tonal mt-3" @disabled($baseUnit === '')><i class="bi bi-plus-lg" aria-hidden="true"></i> Agregar variante</button>
        </x-ui.form-dialog-section>

        @php
            $variantOptions = collect($variants)->mapWithKeys(fn ($variant, $index) => [$variant['key'] => collect([
                $variant['brand'] ?: null,
                $variant['flavor'] ?: null,
                filled($variant['content']) ? $variant['content'].' '.$variant['content_unit'] : null,
                \App\Models\ShoppingItemVariant::PACKAGINGS[$variant['packaging']] ?? null,
            ])->filter()->implode(' · ') ?: 'Variante '.($index + 1)])->all();
        @endphp
        <x-ui.form-dialog-section name="prices" title="Precios por tienda" description="Cada precio lleva su variante, tienda, fecha y fuente.">
            <div class="ingredient-rows">
                @forelse ($prices as $priceIndex => $price)
                    @if (! empty($price['purchase_line_id']))
                        <p class="md-body-small ingredient-ticket-price" wire:key="price-{{ $price['id'] }}"><i class="bi bi-receipt" aria-hidden="true"></i> Ticket: ${{ number_format((float) $price['amount'], 0, ',', '.') }} · {{ $variantOptions[$price['variant_key']] ?? '' }} · {{ $stores[$price['store_id']] ?? 'Sin tienda' }} · {{ \Carbon\Carbon::parse($price['observed_on'])->format('d/m/Y') }}. Se corrige desde el historial de compras.</p>
                        @continue
                    @endif
                    @php($targetPrice = ($priceTarget ?? null) === (string) ($price['id'] ?? 'new-'.$priceIndex))
                    <article @class(['ingredient-row', 'ingredient-row--price-target' => $targetPrice]) wire:key="price-{{ $price['id'] ?? 'new-'.$priceIndex }}">
                        <div class="ingredient-row__fields ingredient-row__fields--price">
                            <x-ui.select name="prices.{{ $priceIndex }}.variant_key" label="Variante" id="price-variant-{{ $priceIndex }}" placeholder="Elige la variante"
                                         :options="$variantOptions" :selected="$price['variant_key']" wire:model="prices.{{ $priceIndex }}.variant_key" />
                            <x-ui.select name="prices.{{ $priceIndex }}.store_id" label="Tienda" id="price-store-{{ $priceIndex }}" placeholder="Elige la tienda"
                                         :options="$stores->all()" :selected="$price['store_id']" wire:model="prices.{{ $priceIndex }}.store_id" />
                            {{-- Muestra el precio con separador de miles mientras se escribe; el componente quita los puntos al guardar. --}}
                            <x-ui.field name="prices.{{ $priceIndex }}.amount" label="Precio" inputmode="numeric" autocomplete="off" :autofocus="$targetPrice ?: null" data-miso-dirty-format="digits" id="price-amount-{{ $priceIndex }}"
                                        x-data="{
                                            format(input) {
                                                const after = input.value.slice(input.selectionStart).replace(/\D/g, '').length;
                                                const digits = input.value.replace(/\D/g, '');
                                                input.value = digits ? Number(digits).toLocaleString('es-CO') : '';
                                                let caret = input.value.length;
                                                for (let seen = 0; caret > 0 && seen < after; caret--) if (/\d/.test(input.value[caret - 1])) seen++;
                                                input.setSelectionRange(caret, caret);
                                            },
                                        }"
                                        x-init="$nextTick(() => format($el))" x-on:input="format($el)"
                                        wire:model="prices.{{ $priceIndex }}.amount" />
                        </div>
                        <button wire:click="removePrice({{ $priceIndex }})" type="button" class="md-btn-icon md-btn-icon--small md-btn-danger ingredient-row__remove" aria-label="Quitar precio {{ $priceIndex + 1 }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                        <x-ui.inline-fields class="ingredient-row__meta" :open="$errors->hasAny(['prices.'.$priceIndex.'.observed_on', 'prices.'.$priceIndex.'.source'])"
                                            :summary="['Fuente: '.(\App\Models\ShoppingItemPrice::SOURCES[$price['source']] ?? 'Sin definir'), 'Fecha: '.(filled($price['observed_on']) ? \Carbon\Carbon::parse($price['observed_on'])->format('d/m/Y') : 'Sin definir')]">
                            <x-ui.select name="prices.{{ $priceIndex }}.source" label="Fuente" id="price-source-{{ $priceIndex }}"
                                         :options="\App\Models\ShoppingItemPrice::SOURCES" :selected="$price['source']" wire:model.live="prices.{{ $priceIndex }}.source" />
                            <x-ui.field name="prices.{{ $priceIndex }}.observed_on" label="Fecha" type="date" id="price-date-{{ $priceIndex }}" wire:model.blur="prices.{{ $priceIndex }}.observed_on" />
                            <x-slot:aside><label class="ingredient-row__check"><input type="checkbox" class="md-checkbox" wire:model="prices.{{ $priceIndex }}.verified"> Verificado</label></x-slot:aside>
                        </x-ui.inline-fields>
                    </article>
                @empty
                    <div class="md-form-empty"><i class="bi bi-shop-window" aria-hidden="true"></i><p>Sin precios registrados.</p></div>
                @endforelse
            </div>
            @if ($variants === [])
                <p class="md-supporting-text mt-3">Agrega una variante antes de registrar precios.</p>
            @endif
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button wire:click="addPrice" type="button" class="md-btn-tonal" @disabled($variants === [] || $stores->isEmpty())><i class="bi bi-plus-lg" aria-hidden="true"></i> Agregar precio</button>
                <button type="button" class="md-btn-text" x-on:click="$dispatch('open-store-catalog')"><i class="bi bi-shop" aria-hidden="true"></i> {{ $stores->isEmpty() ? 'Crea primero una tienda' : 'Gestionar tiendas' }}</button>
            </div>
        </x-ui.form-dialog-section>

        <x-ui.form-dialog-section name="aliases" title="Alias y equivalencias" description="Nombres alternativos que reconocerá el asistente, por ejemplo «arroz» para «Arroz blanco».">
            <div class="ingredient-rows">
                @forelse ($aliases as $index => $alias)
                    <div class="ingredient-row" wire:key="alias-{{ $alias['id'] ?? 'new-'.$index }}">
                        <div class="ingredient-row__fields">
                            <x-ui.field name="aliases.{{ $index }}.alias" label="Alias {{ $index + 1 }}" id="ingredient-alias-{{ $index }}" wire:model="aliases.{{ $index }}.alias" />
                        </div>
                        <button wire:click="removeAlias({{ $index }})" type="button" class="md-btn-icon md-btn-icon--small md-btn-danger ingredient-row__remove" aria-label="Quitar alias {{ $index + 1 }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </div>
                @empty
                    <div class="md-form-empty"><i class="bi bi-tags" aria-hidden="true"></i><p>Este ingrediente aún no tiene nombres alternativos.</p></div>
                @endforelse
            </div>
            @error('aliases')<p class="md-supporting-text" role="alert">{{ $message }}</p>@enderror
            <button wire:click="addAlias" type="button" class="md-btn-tonal mt-3"><i class="bi bi-plus-lg" aria-hidden="true"></i> Agregar alias</button>

            @if ($editingId && ! ($embedded ?? false))
                <div class="mt-4">
                    <x-ui.destructive-action label="Eliminar ingrediente" action="delete('{{ $editingId }}')"
                                             title="Eliminar ingrediente" message="El ingrediente y sus variantes se eliminan de forma permanente." />
                </div>
            @endif
        </x-ui.form-dialog-section>
    </x-ui.form-dialog>
