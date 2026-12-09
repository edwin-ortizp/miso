<x-module-shell module="meals" active-route="meals.inventory">
    @php
        $countUrl = route('meals.inventory.create', ['mode' => 'count', ...$this->state()]);
        $adjustmentUrl = route('meals.inventory.create', ['mode' => 'adjustment', ...$this->state()]);
        $purchaseUrl = route('meals.purchases.create');
        $purchaseEnabled = app(\App\Services\Experience\PersonalExperience::class)->featureVisible('meals', 'purchases');
    @endphp
    <x-ui.management-card id="inventory-documents" title="Movimientos de inventario" icon="bi-journal-text" search="search" search-placeholder="Buscar referencia o ingrediente" :paginator="$documents" :count="'('.$documents->total().' / '.$totalDocuments.')'" noun="documentos" :active-filters="count($this->activeFilters())" alpine="copyMessage: '', copyFeedback: false">
        <x-slot:menu>
            @if ($purchaseEnabled)
                <x-ui.menu-item icon="bi-receipt" :href="$purchaseUrl" wire:navigate.hover>Nueva compra</x-ui.menu-item>
            @endif
            <x-ui.menu-item icon="bi-clipboard-check" :href="$countUrl" wire:navigate.hover>Conteo físico</x-ui.menu-item>
            <x-ui.menu-item icon="bi-arrow-down-up" :href="$adjustmentUrl" wire:navigate.hover>Ajuste de inventario</x-ui.menu-item>
        </x-slot:menu>
        <x-slot:filters>
            <div class="d-flex flex-column gap-3">
                <p class="md-body-small">Las fechas filtran la fecha efectiva; si no se conoce, se usa la de registro.</p>
                <x-ui.field name="from" label="Desde" type="date" wire:model.live="from" />
                <x-ui.field name="to" label="Hasta" type="date" wire:model.live="to" />
                <x-ui.select name="type" label="Tipo de movimiento" :options="\App\Services\Meal\InventoryHistory::TYPES" :selected="$type" placeholder="Todos" wire:model.live="type" />
                <x-ui.select name="channel" label="Canal" :options="\App\Services\Meal\InventoryHistory::CHANNELS" :selected="$channel" placeholder="Todos" wire:model.live="channel" />
                <x-ui.select name="itemId" label="Ingrediente" :options="$products" :selected="$itemId" placeholder="Todos" wire:model.live="itemId" />
            </div>
        </x-slot:filters>
        @if ($this->activeFilters())
            <x-slot:strip><x-ui.applied-filters :filters="$this->activeFilters()" /></x-slot:strip>
        @endif
        <div wire:loading.delay role="status" aria-live="polite">Cargando documentos…</div>
        @if ($loadError)
            <x-ui.state variant="error" message="Intenta actualizar el registro."><x-slot:actions><x-ui.action wire:click="$refresh">Reintentar</x-ui.action></x-slot:actions></x-ui.state>
        @elseif ($errors->any())
            <x-ui.state variant="error" title="Revisa los filtros" :message="$errors->first()" />
        @elseif ($documents->isEmpty())
            <x-ui.state :variant="$totalDocuments ? 'filtered-empty' : 'empty'" :title="$totalDocuments ? 'Sin resultados para estos filtros' : 'Sin movimientos de inventario'" />
        @else
            <table class="md-table md-table--stack inventory-table inventory-registry">
                <caption class="visually-hidden">Documentos de inventario</caption>
                <thead>
                    <tr><th scope="col">Documento</th>
                    <th scope="col">Registro</th>
                    <th scope="col">Fecha efectiva</th>
                    <th scope="col">Origen</th>
                    <th scope="col">Canal</th>
                    <th scope="col" class="inventory-table__number">Productos</th>
                    <th scope="col" class="inventory-table__number">Líneas</th>
                    <th scope="col">Acciones</th></tr>
                </thead>
                <tbody>
                @foreach ($documents as $document)
                    @php
                        $detailUrl = route('meals.inventory.show', ['operation' => $document['id'], 'return' => ['screen' => 'documents', 'filters' => $this->state()]]);
                        $shareUrl = route('meals.inventory.show', ['operation' => $document['id']]);
                        $reference = \Illuminate\Support\Str::limit(trim((string) ($document['origin']['reference'] ?? '')), 48);
                        $shortCode = '#'.strtoupper(substr($document['id'], -8));
                        $documentLabel = $document['type_label'].' · '.($reference ?: $shortCode);
                    @endphp
                    <tr wire:key="inventory-document-{{ $document['id'] }}">
                        <td data-label="Documento">
                            <span class="inventory-table__label" aria-hidden="true">Documento</span>
                            <div class="md-table__title">
                                <a class="miso-entity-link" href="{{ $detailUrl }}" wire:navigate.hover>{{ $documentLabel }}</a>
                                @if ($document['reason'] !== 'Sin motivo registrado')
                                    <span class="md-table__meta">{{ $document['reason'] }}</span>
                                @endif
                            </div>
                        </td>
                        <td data-label="Registro"><span class="inventory-table__label" aria-hidden="true">Registro</span><div>{{ \Carbon\Carbon::parse($document['recorded_at'])->format('d/m/Y H:i:s') }}</div></td>
                        <td data-label="Fecha efectiva"><span class="inventory-table__label" aria-hidden="true">Fecha efectiva</span><div>{{ $document['effective_date'] ? \Carbon\Carbon::parse($document['effective_date'])->format('d/m/Y') : ($document['effective_at'] ? \Carbon\Carbon::parse($document['effective_at'])->format('d/m/Y H:i:s') : 'Sin registrar') }}</div></td>
                        <td data-label="Origen"><span class="inventory-table__label" aria-hidden="true">Origen</span><div>{{ $document['origin_label'] }}</div></td>
                        <td data-label="Canal"><span class="inventory-table__label" aria-hidden="true">Canal</span><div>{{ $document['channel_label'] }}</div></td>
                        <td data-label="Productos"><span class="inventory-table__label" aria-hidden="true">Productos</span><div><span class="inventory-table__quantity">{{ $document['product_count'] }}</span></div></td>
                        <td data-label="Líneas"><span class="inventory-table__label" aria-hidden="true">Líneas</span><div><span class="inventory-table__quantity">{{ $document['line_count'] }}</span></div></td>
                        <td data-label="Acciones" class="inventory-registry__row-actions">
                            <span class="inventory-table__label" aria-hidden="true">Acciones</span>
                            <div>
                                <x-ui.row-actions :label="'Más acciones de '.$documentLabel" floating>
                                    <x-slot:primary :href="$detailUrl" wire:navigate.hover>Abrir</x-slot:primary>
                                    @if ($document['origin_url'])
                                        <x-ui.menu-item icon="bi-box-arrow-up-right" :href="$document['origin_url']" wire:navigate.hover>Consultar origen</x-ui.menu-item>
                                    @endif
                                    <x-ui.menu-item icon="bi-link-45deg" :data-copy-url="$shareUrl" x-on:click="(async () => {
                                        try {
                                            await navigator.clipboard.writeText($el.dataset.copyUrl); copyMessage = 'Enlace copiado';
                                        } catch { copyMessage = 'No se pudo copiar el enlace'; }
                                        copyFeedback = true;
                                    })()">Copiar enlace</x-ui.menu-item>
                                </x-ui.row-actions>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
        <x-ui.snackbar state="copyFeedback"><span x-text="copyMessage"></span></x-ui.snackbar>
    </x-ui.management-card>
    <x-module-actions :primary="['label' => 'Registrar conteo', 'icon' => 'bi-clipboard-check', 'href' => $countUrl]"
        :secondary="[
            ['label' => 'Registrar ajuste', 'icon' => 'bi-arrow-down-up', 'href' => $adjustmentUrl, 'create' => true],
            $purchaseEnabled ? ['label' => 'Nueva compra', 'icon' => 'bi-receipt', 'href' => $purchaseUrl, 'create' => true] : null,
        ]"
        :split="true" />
</x-module-shell>
