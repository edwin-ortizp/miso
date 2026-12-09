@props(['title', 'headingId', 'trail' => [], 'status' => null, 'statusTone' => 'neutral'])

<header {{ $attributes->class(['md-document-header']) }}>
    <div class="md-document-header__identity">
        <nav aria-label="Ruta del documento">
            <ol class="md-document-header__trail">
                @foreach ($trail as $crumb)
                    <li><a class="miso-entity-link" href="{{ $crumb['href'] }}" wire:navigate.hover>{{ $crumb['label'] }}</a></li>
                @endforeach
                <li aria-current="page">Detalle</li>
            </ol>
        </nav>
        <h2 id="{{ $headingId }}" class="md-title-large">{{ $title }}</h2>
    </div>
    @if ($status || isset($actions))
        <div class="md-document-header__actions" role="group" aria-label="Estado y acciones del documento">
            @if ($status)<x-ui.chip variant="tonal" :tone="$statusTone" class="md-document-header__status">{{ $status }}</x-ui.chip>@endif
            @isset($actions){{ $actions }}@endisset
        </div>
    @endif
</header>
