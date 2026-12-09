@if ($embedded)
    <div>
        @include('livewire.meal._ingredient-kardex')
    </div>
@else
<x-module-shell module="meals" title="Kardex del ingrediente" :back="['href' => $backUrl, 'label' => 'Volver']">
    @include('livewire.meal._ingredient-kardex')
</x-module-shell>
@endif
