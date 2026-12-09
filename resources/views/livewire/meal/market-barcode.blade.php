@php
    $scannerContext ??= 'shopping';
    $chooseAction = ['shopping' => 'addMarketBarcodeProduct', 'count' => 'addCountBarcodeProduct', 'purchase' => 'addPurchaseBarcodeProduct'][$scannerContext];
    $rowPrefix = ['count' => 'count-line-', 'purchase' => 'invoice-line-'][$scannerContext] ?? '';
@endphp
<section x-show="open" x-cloak aria-label="Buscar por código" class="market-stack">
    <div x-show.important="camera !== 'idle'" x-cloak class="d-flex flex-column gap-2">
        <span role="status" x-text="camera === 'loading' ? 'Abriendo cámara…' : 'Apunta al código de barras.'"></span>
        <div wire:ignore>
            <video x-ref="video" muted playsinline aria-hidden="true" class="d-block w-100 rounded meal-barcode-video"></video>
        </div>
        <x-ui.action variant="text" @click="useKeyboard">Escribir código</x-ui.action>
    </div>
    <p role="status" class="m-0" x-show="cameraMessage" x-text="cameraMessage"></p>
    <div class="d-flex flex-wrap align-items-end gap-2">
        <div class="flex-grow-1">
            <x-ui.field :name="$scannerContext.'-barcode'" label="Código de barras" x-ref="code" inputmode="numeric"
                maxlength="30" autocomplete="off" x-model="code" @keydown.enter.stop.prevent="lookup" />
        </div>
        <x-ui.action variant="outlined" @click="lookup" :disabled="false" x-bind:disabled="!code.trim()"
            wire:loading.attr="disabled" wire:target="findMarketBarcode">Buscar código</x-ui.action>
    </div>

    @if ($marketBarcode !== null)
        <div class="market-stack" wire:key="market-barcode-result">
            @if (\App\Services\Meal\CatalogBarcode::equivalents($marketBarcode) === [])
                <p role="status" class="m-0">Revisa el código e inténtalo de nuevo.</p>
            @elseif ($marketBarcodeMatches->isEmpty())
                <p role="status" class="m-0">Ese código aún no está en tu catálogo.</p>
                @if ($scannerContext === 'purchase')
                    <x-ui.action variant="outlined" @click="prepareProduct" wire:loading.attr="disabled" wire:target="prepareBarcodeProduct">Registrar presentación</x-ui.action>
                @endif
            @elseif ($marketBarcodeMatches->count() > 25)
                <p role="status" class="m-0">Ese código coincide con demasiadas presentaciones. Busca el producto por nombre.</p>
            @else
                <p role="status" class="m-0">{{ $marketBarcodeMatches->count() > 1 ? 'Ese código coincide con varias presentaciones. Elige la presentación.' : 'Presentación encontrada' }}</p>
                <ul class="list-unstyled market-stack m-0" aria-label="Coincidencias del código">
                    @foreach ($marketBarcodeMatches as $match)
                        <li class="d-flex align-items-center justify-content-between gap-2" wire:key="market-barcode-{{ $match->id }}">
                            <div>
                                <strong class="d-block">{{ $match->shoppingItem->name }}</strong>
                                <span class="md-body-small">{{ $match->label($match->shoppingItem->base_unit) }}</span>
                            </div>
                            @if ($scannerContext !== 'shopping' && ! $match->shoppingItem->base_unit)
                                <x-ui.badge tone="neutral">Sin unidad base</x-ui.badge>
                            @elseif ($scannerContext === 'shopping' && $match->shoppingItem->next_purchase)
                                <x-ui.badge tone="neutral">En la lista</x-ui.badge>
                            @else
                                <x-ui.action variant="outlined" aria-label="{{ ($scannerContext === 'shopping' ? 'Agregar ' : 'Usar ').$match->shoppingItem->name.' · '.$match->label($match->shoppingItem->base_unit) }}"
                                    data-action="{{ $chooseAction }}" data-variant="{{ $match->id }}" data-row-prefix="{{ $rowPrefix }}"
                                    @click="choose($el.dataset.action, $el.dataset.variant, $el.dataset.rowPrefix)"
                                    wire:loading.attr="disabled" wire:target="{{ $chooseAction }}">{{ $scannerContext === 'shopping' ? 'Agregar' : 'Usar' }}</x-ui.action>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
    <div class="d-flex flex-wrap gap-2">
        @if ($scannerContext === 'shopping')
            <x-ui.action variant="text" icon="bi-search" @click="backToCatalog(true)">Buscar por nombre</x-ui.action>
        @else
            <x-ui.action variant="text" @click="backToCatalog()">Cerrar lector</x-ui.action>
        @endif
        <x-ui.action variant="text" icon="bi-upc-scan" @click="start" x-show="camera === 'idle'">Usar cámara</x-ui.action>
    </div>
</section>
