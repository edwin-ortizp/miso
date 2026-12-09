@props(['tabs' => [], 'preserve' => [], 'label' => 'Vistas del módulo', 'back' => null, 'routeName' => null, 'navigationQuery' => null, 'revealActive' => false])

@php
    $query = \Illuminate\Support\Arr::only($navigationQuery ?? request()->query(), $preserve);
@endphp

{{-- Con `back` es la navegación de un detalle: el regreso vive al inicio de la fila de pestañas, nunca en una fila propia. --}}
<nav @class(['md-module-tabs', 'md-module-tabs--detail' => $back]) aria-label="{{ $label }}">
    @if ($back)
        <a href="{{ $back['href'] }}" @if ($back['navigate'] ?? true) wire:navigate.hover @endif class="md-btn-icon md-module-tabs__back"
           aria-label="{{ $back['label'] }}" title="{{ $back['label'] }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
        </a>
        <span class="md-module-tabs__divider" aria-hidden="true"></span>
    @endif
    <div class="md-module-tabs__track"
         @if ($revealActive)
             x-data
             x-init="$nextTick(() => {
                 const rail = $el;
                 const reveal = () => {
                     const active = rail.querySelector('[aria-current=page]');
                     if (!rail.isConnected || !active || rail.scrollWidth <= rail.clientWidth) return;
                     const track = rail.getBoundingClientRect();
                     const tab = active.getBoundingClientRect();
                     if (tab.left < track.left || tab.right > track.right) {
                         rail.scrollLeft += (tab.left + tab.right - track.left - track.right) / 2;
                     }
                 };
                 requestAnimationFrame(reveal);
                 document.fonts?.ready.then(reveal);
             })"
         @endif>
        @foreach ($tabs as $tab)
            @php
                $active = \Illuminate\Support\Str::is($tab['active'] ?? [$tab['route']], $routeName ?? request()->route()?->getName() ?? '');
                // Contador opcional (`counter` => 'Clase@método'); sin la clave, la pestaña no cambia.
                $counter = \App\Support\Ui\NavCounter::resolve($tab['counter'] ?? null);
                $href = route($tab['route'], array_merge($tab['params'] ?? [], isset($tab['preserve']) ? \Illuminate\Support\Arr::only($navigationQuery ?? request()->query(), $tab['preserve']) : $query));
            @endphp
            <a href="{{ $href }}" @if ($tab['navigate'] ?? true) wire:navigate.hover @endif class="md-module-tab {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>
                <i class="bi {{ $tab['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                <span>{{ $tab['label'] }}</span>
                @if ($counter)
                    <x-ui.badge tone="primary" :label="$counter['label']">{{ $counter['text'] }}</x-ui.badge>
                @endif
            </a>
        @endforeach
    </div>
</nav>
