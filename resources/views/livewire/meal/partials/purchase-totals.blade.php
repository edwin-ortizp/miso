{{--
    CHG-205: resumen económico común a la factura editable y al detalle de compra.
    Recibe $subtotal, $taxes ([['label', 'value']]), $taxTotal, $total, $complete y, opcional, $totalPaid.
--}}
@php($money = fn ($value) => '$ '.number_format((float) $value, 2, ',', '.'))
<dl class="purchase-totals" aria-label="Totales de la compra">
    <div><dt>Subtotal sin impuestos</dt><dd>{{ $money($subtotal) }}</dd></div>
    @foreach ($taxes as $tax)
        <div class="purchase-totals__tax"><dt>{{ $tax['label'] }}</dt><dd>{{ $money($tax['value']) }}</dd></div>
    @endforeach
    @if ($taxes !== [])
        <div><dt>Total impuestos</dt><dd>{{ $money($taxTotal) }}</dd></div>
    @endif
    <div class="purchase-totals__total"><dt>{{ $complete ? 'Total' : 'Suma de ítems (incompleta)' }}</dt><dd>{{ $money($total) }}</dd></div>
    @isset($totalPaid)
        @if ($totalPaid !== null)
            <div><dt>Total pagado</dt><dd>{{ $money($totalPaid) }}</dd></div>
        @endif
    @endisset
</dl>
