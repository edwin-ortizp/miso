@php
    [$icon, $tone] = match ($key) {
        'frutas_verduras' => ['bi-flower1', 'leaf'],
        'lacteos', 'bebidas' => ['bi-cup-straw', 'sky'],
        'carnes' => ['bi-egg-fried', 'rose'],
        'panaderia', 'cereales' => ['bi-basket2', 'sun'],
        'condimentos', 'enlatados' => ['bi-box2', 'sun'],
        'higiene', 'limpieza' => ['bi-droplet', 'sky'],
        'congelados' => ['bi-snow', 'sky'],
        'snacks' => ['bi-cookie', 'rose'],
        'mascotas' => ['bi-heart', 'rose'],
        default => ['bi-bag', 'leaf'],
    };
    $illustration = match ($key) {
        'frutas_verduras' => 'frutas',
        'lacteos' => 'lacteos',
        'carnes' => 'carnes',
        'panaderia' => 'panaderia',
        'cereales', 'condimentos', 'enlatados', 'snacks', 'congelados' => 'despensa',
        'bebidas' => 'bebidas',
        'higiene', 'limpieza' => 'limpieza',
        default => 'otros',
    };
    if (($illustrate ?? false) && ! $image) {
        $image = asset('images/market/'.$illustration.'.svg');
    }
@endphp
<span class="market-image market-image--{{ $tone }}" aria-hidden="true">
    <i class="bi {{ $icon }}"></i>
    @if ($image)
        <img src="{{ $image }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" width="148" height="76" x-on:error="$el.hidden = true">
    @endif
</span>
