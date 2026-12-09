<div x-data="marketBarcode" x-bind:class="{'w-100': open}" class="d-inline-block" wire:key="{{ $scannerContext }}-barcode">
    <x-ui.action variant="text" icon="bi-upc-scan" x-ref="toggle" x-bind:aria-expanded="open.toString()" @click="toggle">Escanear código</x-ui.action>
    @include('livewire.meal.market-barcode')
</div>
